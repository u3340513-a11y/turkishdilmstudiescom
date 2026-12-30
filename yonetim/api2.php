<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    http_response_code(401);
    die(json_encode(['error' => 'Oturum süresi dolmuş, lütfen tekrar giriş yapın.']));
}

verifyCsrf();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

function rejectIfInUse(PDO $pdo, string $path): void {
    $refs = [
        'Konuşmacılar'      => 'SELECT 1 FROM speakers WHERE INSTR(photo_path, ?)',
        'Kurul Üyeleri'     => 'SELECT 1 FROM committee_members WHERE INSTR(photo_path, ?)',
        'Haberler'          => 'SELECT 1 FROM news_items WHERE INSTR(image_path, ?)',
        'Destekçiler'       => 'SELECT 1 FROM partners WHERE INSTR(logo_path, ?)',
        'Arşiv'             => "SELECT 1 FROM archive_books WHERE INSTR(CONCAT_WS(' ', cover_image, download_url), ?)",
        'Sayfa İçerikleri'  => "SELECT 1 FROM page_sections WHERE INSTR(CONCAT_WS(' ', image_path, content_tr, content_en), ?)",
        'Hero / Dökümanlar' => 'SELECT 1 FROM site_content WHERE INSTR(value, ?)',
    ];
    foreach ($refs as $where => $sql) {
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute([$path]);
        if ($stmt->fetchColumn()) jsonResponse(['error' => "Bu dosya kullanımda ($where). Önce oradan kaldırın."], 409);
    }
}

try {
    $pdo = db();

    switch ($action) {

        case 'save_content':
            $items = json_decode($_POST['items'] ?? '[]', true);
            if (!is_array($items)) jsonResponse(['error'=>'Geçersiz veri'],400);
            $stmt = $pdo->prepare("INSERT INTO site_content (page,section,field_key,lang,value) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value),updated_at=NOW()");
            foreach ($items as $item) {
                $p=$item['page']??''; $s=$item['section']??''; $k=$item['key']??''; $l=$item['lang']??'tr'; $v=$item['value']??'';
                if(!$p||!$s||!$k) continue;
                if(!in_array($l,['tr','en','both'])) $l='tr';
                $stmt->execute([$p,$s,$k,$l,$v]);
            }
            jsonResponse(['ok'=>true,'message'=>'İçerik kaydedildi']);

        case 'save_topics':
            $topics = json_decode($_POST['topics']??'[]',true);
            if(!is_array($topics)) jsonResponse(['error'=>'Geçersiz veri'],400);
            $pdo->exec("DELETE FROM site_content WHERE page='index' AND section='topics'");
            $ins=$pdo->prepare("INSERT INTO site_content (page,section,field_key,lang,value) VALUES ('index','topics',?,?,?)");
            foreach ($topics as $i=>$t) {
                $key='topic_'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT);
                $ins->execute([$key,'tr',$t['tr']??'']);
                $ins->execute([$key,'en',$t['en']??'']);
            }
            jsonResponse(['ok'=>true,'message'=>'Konular kaydedildi']);

        case 'save_page_section':
            $id=(int)($_POST['id']??0);
            $data=['title_tr'=>trim($_POST['title_tr']??''),'title_en'=>trim($_POST['title_en']??''),'content_tr'=>trim($_POST['content_tr']??''),'content_en'=>trim($_POST['content_en']??''),'image_path'=>trim($_POST['image_path']??'')?:null];
            if($id>0){
                $sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));
                $pdo->prepare("UPDATE page_sections SET $sets WHERE id=?")->execute([...array_values($data),$id]);
            } else {
                jsonResponse(['error'=>'Geçerli bir section ID gerekli'],400);
            }
            jsonResponse(['ok'=>true,'message'=>'Section kaydedildi']);


        case 'add_page_section':
            $pageKey=trim($_POST['page']??''); $skey=trim($_POST['section_key']??'');
            if(!$pageKey||!$skey) jsonResponse(['error'=>'Page ve section_key zorunlu'],400);
            $pdo->prepare("INSERT IGNORE INTO page_sections (page,section_key,title_tr,title_en,content_tr,content_en) VALUES (?,?,?,?,?,?)")->execute([$pageKey,$skey,'Yeni Section','New Section','','']);
            $id=(int)$pdo->lastInsertId();
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Section eklendi']);

        case 'delete_page_section':
            $id=(int)($_POST['id']??0);
            $pdo->prepare("DELETE FROM page_sections WHERE id=?")->execute([$id]);
            jsonResponse(['ok'=>true,'message'=>'Section silindi']);

        case 'get_speaker':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM speakers WHERE id=?");$stmt->execute([$id]);
            $row=$stmt->fetch(); if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_speaker':
            $id=(int)($_POST['id']??0);
            $data=['name'=>trim($_POST['name']??''),'role_tr'=>trim($_POST['role_tr']??''),'role_en'=>trim($_POST['role_en']??''),'affiliation_tr'=>trim($_POST['affiliation_tr']??''),'affiliation_en'=>trim($_POST['affiliation_en']??''),'talk_title'=>trim($_POST['talk_title']??''),'badge_type'=>in_array($_POST['badge_type']??'',['keynote','invited','panelist'])?$_POST['badge_type']:'keynote','initials'=>strtoupper(mb_substr(trim($_POST['initials']??''),0,5)),'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0];
            if(!$data['name']) jsonResponse(['error'=>'Ad zorunludur'],400);
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE speakers SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO speakers ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Konuşmacı kaydedildi']);

        case 'delete_speaker':
            $pdo->prepare("DELETE FROM speakers WHERE id=?")->execute([(int)($_POST['id']??0)]);
            jsonResponse(['ok'=>true,'message'=>'Konuşmacı silindi']);

        case 'get_committee':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM committee_members WHERE id=?");$stmt->execute([$id]);
            $row=$stmt->fetch(); if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_committee':
            $id=(int)($_POST['id']??0);
            $data=['name'=>trim($_POST['name']??''),'committee_type'=>in_array($_POST['committee_type']??'',['duzenleme','bilim'])?$_POST['committee_type']:'duzenleme','is_chair'=>filter_var($_POST['is_chair']??0,FILTER_VALIDATE_BOOLEAN)?1:0,'role'=>trim($_POST['role']??''),'country'=>trim($_POST['country']??''),'email'=>trim($_POST['email']??''),'orcid_url'=>trim($_POST['orcid_url']??''),'ror_url'=>trim($_POST['ror_url']??''),'yok_url'=>trim($_POST['yok_url']??''),'initials'=>strtoupper(mb_substr(trim($_POST['initials']??''),0,5)),'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0];
            if(!$data['name']) jsonResponse(['error'=>'Ad zorunludur'],400);
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE committee_members SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO committee_members ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Üye kaydedildi']);

        case 'delete_committee':
            $pdo->prepare("DELETE FROM committee_members WHERE id=?")->execute([(int)($_POST['id']??0)]);
            jsonResponse(['ok'=>true,'message'=>'Üye silindi']);

        case 'get_news':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM news_items WHERE id=?");$stmt->execute([$id]);
            $row=$stmt->fetch(); if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_news':
            $id=(int)($_POST['id']??0);
            $data=['title_tr'=>trim($_POST['title_tr']??''),'title_en'=>trim($_POST['title_en']??''),'body_tr'=>trim($_POST['body_tr']??''),'body_en'=>trim($_POST['body_en']??''),'category_tr'=>trim($_POST['category_tr']??'Duyuru'),'category_en'=>trim($_POST['category_en']??'Announcement'),'news_date'=>trim($_POST['news_date']??'')?:null,'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0];
            if(!$data['title_tr']) jsonResponse(['error'=>'TR başlık zorunludur'],400);
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE news_items SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO news_items ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Haber kaydedildi']);

        case 'delete_news':
            $pdo->prepare("DELETE FROM news_items WHERE id=?")->execute([(int)($_POST['id']??0)]);
            jsonResponse(['ok'=>true,'message'=>'Haber silindi']);

        case 'get_date':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM important_dates WHERE id=?");$stmt->execute([$id]);
            $row=$stmt->fetch(); if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_date':
            $id=(int)($_POST['id']??0);
            $data=['date_tr'=>trim($_POST['date_tr']??''),'date_en'=>trim($_POST['date_en']??''),'title_tr'=>trim($_POST['title_tr']??''),'title_en'=>trim($_POST['title_en']??''),'desc_tr'=>trim($_POST['desc_tr']??''),'desc_en'=>trim($_POST['desc_en']??''),'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0];
            if(!$data['title_tr']) jsonResponse(['error'=>'TR başlık zorunludur'],400);
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE important_dates SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO important_dates ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Tarih kaydedildi']);

        case 'delete_date':
            $pdo->prepare("DELETE FROM important_dates WHERE id=?")->execute([(int)($_POST['id']??0)]);
            jsonResponse(['ok'=>true,'message'=>'Tarih silindi']);

        case 'reorder_dates':
            $ids=json_decode($_POST['ids']??'[]',true);
            if(!is_array($ids)||!$ids) jsonResponse(['error'=>'Geçersiz veri'],400);
            $ids=array_values(array_filter(array_map('intval',$ids),fn($v)=>$v>0));
            if(!$ids) jsonResponse(['error'=>'Geçersiz ID listesi'],400);
            $pdo->beginTransaction();
            try{
                $stmt=$pdo->prepare("UPDATE important_dates SET sort_order=? WHERE id=?");
                foreach($ids as $i=>$id){$stmt->execute([$i+1,$id]);}
                $pdo->commit();
            }catch(Throwable $e){$pdo->rollBack();throw $e;}
            jsonResponse(['ok'=>true,'message'=>'Sıralama güncellendi']);

        case 'get_day':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM program_days WHERE id=?");
            $stmt->execute([$id]);
            $row=$stmt->fetch();
            if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_day':
            $id=(int)($_POST['id']??0);
            $dayDate=trim($_POST['day_date']??'');
            if(!$dayDate) jsonResponse(['error'=>'Tarih zorunludur'],400);
            $data=[
                'day_date'=>$dayDate,
                'label_tr'=>trim($_POST['label_tr']??''),
                'label_en'=>trim($_POST['label_en']??''),
                'sort_order'=>(int)($_POST['sort_order']??0),
                'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0,
            ];
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE program_days SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO program_days ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Gün kaydedildi']);

        case 'delete_day':
            $id=(int)($_POST['id']??0);
            $pdo->prepare("DELETE FROM program_days WHERE id=?")->execute([$id]);
            jsonResponse(['ok'=>true,'message'=>'Gün silindi (oturumlarıyla birlikte)']);

        case 'reorder_days':
            $ids=json_decode($_POST['ids']??'[]',true);
            if(!is_array($ids)||!$ids) jsonResponse(['error'=>'Geçersiz veri'],400);
            $ids=array_values(array_filter(array_map('intval',$ids),fn($v)=>$v>0));
            if(!$ids) jsonResponse(['error'=>'Geçersiz ID listesi'],400);
            $pdo->beginTransaction();
            try{
                $stmt=$pdo->prepare("UPDATE program_days SET sort_order=? WHERE id=?");
                foreach($ids as $i=>$id){$stmt->execute([$i+1,$id]);}
                $pdo->commit();
            }catch(Throwable $e){$pdo->rollBack();throw $e;}
            jsonResponse(['ok'=>true,'message'=>'Gün sıralaması güncellendi']);

        case 'get_session':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM program_sessions WHERE id=?");
            $stmt->execute([$id]);
            $row=$stmt->fetch();
            if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_session':
            $id=(int)($_POST['id']??0);
            $dayId=(int)($_POST['day_id']??0);
            $titleTr=trim($_POST['title_tr']??'');
            if(!$dayId) jsonResponse(['error'=>'Gün seçilmedi'],400);
            if(!$titleTr) jsonResponse(['error'=>'TR başlık zorunludur'],400);
            $allowedTypes=['keynote','panel','break','lunch','registration','online','other'];
            $type=in_array($_POST['session_type']??'',$allowedTypes)?$_POST['session_type']:'other';
            $data=[
                'day_id'=>$dayId,
                'start_time'=>trim($_POST['start_time']??'')?:null,
                'end_time'=>trim($_POST['end_time']??'')?:null,
                'title_tr'=>$titleTr,
                'title_en'=>trim($_POST['title_en']??''),
                'session_type'=>$type,
                'room'=>trim($_POST['room']??'')?:null,
                'chair_tr'=>trim($_POST['chair_tr']??''),
                'chair_en'=>trim($_POST['chair_en']??''),
                'presenters_tr'=>trim($_POST['presenters_tr']??''),
                'presenters_en'=>trim($_POST['presenters_en']??''),
                'description_tr'=>trim($_POST['description_tr']??''),
                'description_en'=>trim($_POST['description_en']??''),
                'sort_order'=>(int)($_POST['sort_order']??0),
                'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0,
            ];
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE program_sessions SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO program_sessions ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Oturum kaydedildi']);

        case 'delete_session':
            $id=(int)($_POST['id']??0);
            $pdo->prepare("DELETE FROM program_sessions WHERE id=?")->execute([$id]);
            jsonResponse(['ok'=>true,'message'=>'Oturum silindi']);

        case 'reorder_sessions':
            $ids=json_decode($_POST['ids']??'[]',true);
            if(!is_array($ids)||!$ids) jsonResponse(['error'=>'Geçersiz veri'],400);
            $ids=array_values(array_filter(array_map('intval',$ids),fn($v)=>$v>0));
            if(!$ids) jsonResponse(['error'=>'Geçersiz ID listesi'],400);
            $pdo->beginTransaction();
            try{
                $stmt=$pdo->prepare("UPDATE program_sessions SET sort_order=? WHERE id=?");
                foreach($ids as $i=>$id){$stmt->execute([$i+1,$id]);}
                $pdo->commit();
            }catch(Throwable $e){$pdo->rollBack();throw $e;}
            jsonResponse(['ok'=>true,'message'=>'Oturum sıralaması güncellendi']);

        case 'get_partner':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM partners WHERE id=?");$stmt->execute([$id]);
            $row=$stmt->fetch(); if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_partner':
            $id=(int)($_POST['id']??0);
            $data=['name'=>trim($_POST['name']??''),'website_url'=>trim($_POST['website_url']??'')?:null,'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0];
            if(!$data['name']) jsonResponse(['error'=>'Ad zorunludur'],400);
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE partners SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO partners ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Destekçi kaydedildi']);

        case 'delete_partner':
            $pdo->prepare("DELETE FROM partners WHERE id=?")->execute([(int)($_POST['id']??0)]);
            jsonResponse(['ok'=>true,'message'=>'Destekçi silindi']);

        case 'get_program_img':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM program_images WHERE id=?");$stmt->execute([$id]);
            $row=$stmt->fetch(); if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_program_img':
            $id=(int)($_POST['id']??0);
            $data=['caption_tr'=>trim($_POST['caption_tr']??''),'caption_en'=>trim($_POST['caption_en']??''),'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0];
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE program_images SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            jsonResponse(['ok'=>true,'message'=>'Program görseli güncellendi']);

        case 'add_program_img':
            $path=trim($_POST['file_path']??'');
            if(!$path) jsonResponse(['error'=>'Dosya yolu gerekli'],400);
            $data=['file_path'=>$path,'caption_tr'=>trim($_POST['caption_tr']??''),'caption_en'=>trim($_POST['caption_en']??''),'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>1];
            $cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));
            $pdo->prepare("INSERT INTO program_images ($cols) VALUES ($vals)")->execute(array_values($data));
            jsonResponse(['ok'=>true,'id'=>(int)$pdo->lastInsertId(),'message'=>'Program görseli eklendi']);

        case 'delete_program_img':
            $pdo->prepare("DELETE FROM program_images WHERE id=?")->execute([(int)($_POST['id']??0)]);
            jsonResponse(['ok'=>true,'message'=>'Program görseli silindi']);

        case 'get_archive':
            $id=(int)($_GET['id']??0);
            $stmt=$pdo->prepare("SELECT * FROM archive_books WHERE id=?");$stmt->execute([$id]);
            $row=$stmt->fetch(); if(!$row) jsonResponse(['error'=>'Bulunamadı'],404);
            jsonResponse($row);

        case 'save_archive':
            $id=(int)($_POST['id']??0);
            $data=['year'=>(int)($_POST['year']??0),'title_tr'=>trim($_POST['title_tr']??''),'title_en'=>trim($_POST['title_en']??''),'description_tr'=>trim($_POST['description_tr']??''),'description_en'=>trim($_POST['description_en']??''),'download_url'=>trim($_POST['download_url']??'')?:null,'isbn'=>trim($_POST['isbn']??''),'sort_order'=>(int)($_POST['sort_order']??0),'is_active'=>filter_var($_POST['is_active']??0,FILTER_VALIDATE_BOOLEAN)?1:0];
            if(!$data['title_tr']) jsonResponse(['error'=>'TR başlık zorunludur'],400);
            if($id>0){$sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));$pdo->prepare("UPDATE archive_books SET $sets WHERE id=?")->execute([...array_values($data),$id]);}
            else{$cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));$vals=implode(',',array_fill(0,count($data),'?'));$pdo->prepare("INSERT INTO archive_books ($cols) VALUES ($vals)")->execute(array_values($data));$id=(int)$pdo->lastInsertId();}
            jsonResponse(['ok'=>true,'id'=>$id,'message'=>'Arşiv kaydedildi']);

        case 'delete_archive':
            $pdo->prepare("DELETE FROM archive_books WHERE id=?")->execute([(int)($_POST['id']??0)]);
            jsonResponse(['ok'=>true,'message'=>'Arşiv silindi']);

        case 'set_entity_image':
            $entity=trim($_POST['entity']??''); $id=(int)($_POST['id']??0); $path=trim($_POST['path']??'');
            $map=['speaker'=>['speakers','photo_path'],'news'=>['news_items','image_path'],'partner'=>['partners','logo_path'],'committee'=>['committee_members','photo_path'],'archive'=>['archive_books','cover_image']];
            if(!isset($map[$entity])||!$id) jsonResponse(['error'=>'Geçersiz istek'],400);
            [$tbl,$col]=$map[$entity];
            $pdo->prepare("UPDATE `$tbl` SET `$col`=? WHERE id=?")->execute([$path,$id]);
            jsonResponse(['ok'=>true]);

        case 'delete_image':
            $name=basename($_POST['name']??''); if(!$name) jsonResponse(['error'=>'Dosya adı gerekli'],400);
            rejectIfInUse($pdo,'assets/img/uploads/'.$name);
            $path=__DIR__.'/../assets/img/uploads/'.$name;
            if(file_exists($path)){unlink($path);jsonResponse(['ok'=>true,'message'=>'Görsel silindi']);}
            jsonResponse(['error'=>'Dosya bulunamadı'],404);

        case 'change_password':
            $cur=$_POST['current_password']??''; $new=$_POST['new_password']??''; $con=$_POST['confirm_password']??'';
            if(strlen($new)<8) jsonResponse(['error'=>'Yeni şifre en az 8 karakter olmalı'],400);
            if($new!==$con) jsonResponse(['error'=>'Şifreler eşleşmiyor'],400);
            $stmt=$pdo->prepare("SELECT password_hash FROM admin_users WHERE id=?");$stmt->execute([$_SESSION['admin_user_id']]);$user=$stmt->fetch();
            if(!$user||!password_verify($cur,$user['password_hash'])) jsonResponse(['error'=>'Mevcut şifre hatalı'],400);
            $pdo->prepare("UPDATE admin_users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_BCRYPT,['cost'=>12]),$_SESSION['admin_user_id']]);
            jsonResponse(['ok'=>true,'message'=>'Şifre değiştirildi']);

        case 'delete_doc':
            $name = basename($_POST['name'] ?? '');
            if (!$name) jsonResponse(['error' => 'Dosya adı gerekli'], 400);
            rejectIfInUse($pdo, 'assets/docs/' . $name);
            $path = __DIR__ . '/../assets/docs/' . $name;
            if (file_exists($path)) { unlink($path); jsonResponse(['ok' => true, 'message' => 'Döküman silindi']); }
            jsonResponse(['error' => 'Dosya bulunamadı'], 404);

        default:
            jsonResponse(['error'=>'Bilinmeyen işlem: '.h($action)],400);
    }

} catch (PDOException $e) {
    jsonResponse(['error'=>'DB Hatası: '.$e->getMessage()],500);
} catch (Throwable $e) {
    jsonResponse(['error'=>$e->getMessage()],500);
}
