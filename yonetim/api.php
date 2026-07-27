<?php
require_once __DIR__ . '/config.php';
requireLogin();
verifyCsrf();

header('Content-Type: application/json; charset=UTF-8');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    $pdo = db();

    switch ($action) {

        case 'save_content':
            $items = json_decode($_POST['items'] ?? '[]', true);
            if (!is_array($items)) jsonResponse(['error' => 'Geçersiz veri'], 400);

            $stmt = $pdo->prepare("
                INSERT INTO site_content (page, section, field_key, lang, value)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = NOW()
            ");

            foreach ($items as $item) {
                $page    = trim($item['page']    ?? '');
                $section = trim($item['section'] ?? '');
                $key     = trim($item['key']     ?? '');
                $lang    = trim($item['lang']    ?? 'tr');
                $value   = $item['value'] ?? '';

                if (!$page || !$section || !$key) continue;
                if (!in_array($lang, ['tr','en','both'])) $lang = 'tr';

                $stmt->execute([$page, $section, $key, $lang, $value]);
            }
            jsonResponse(['ok' => true, 'message' => 'İçerik kaydedildi']);

        case 'save_topics':
            $topics = json_decode($_POST['topics'] ?? '[]', true);
            if (!is_array($topics)) jsonResponse(['error' => 'Geçersiz veri'], 400);

            $pdo->exec("DELETE FROM site_content WHERE page='index' AND section='topics'");

            $ins = $pdo->prepare("INSERT INTO site_content (page, section, field_key, lang, value) VALUES ('index','topics',?,?,?)");
            foreach ($topics as $i => $t) {
                $key = 'topic_' . str_pad((string)($i+1), 2, '0', STR_PAD_LEFT);
                $ins->execute([$key, 'tr', $t['tr'] ?? '']);
                $ins->execute([$key, 'en', $t['en'] ?? '']);
            }
            jsonResponse(['ok' => true, 'message' => 'Konular kaydedildi']);

        case 'get_speaker':
            $id = (int)($_GET['id'] ?? 0);
            $sp = $pdo->prepare("SELECT * FROM speakers WHERE id = ?");
            $sp->execute([$id]);
            $row = $sp->fetch();
            if (!$row) jsonResponse(['error' => 'Bulunamadı'], 404);
            jsonResponse($row);

        case 'save_speaker':
            $id    = (int)($_POST['id'] ?? 0);
            $data  = [
                'name'           => trim($_POST['name'] ?? ''),
                'role_tr'        => trim($_POST['role_tr'] ?? ''),
                'role_en'        => trim($_POST['role_en'] ?? ''),
                'affiliation_tr' => trim($_POST['affiliation_tr'] ?? ''),
                'affiliation_en' => trim($_POST['affiliation_en'] ?? ''),
                'talk_title'     => trim($_POST['talk_title'] ?? ''),
                'badge_type'     => in_array($_POST['badge_type'] ?? '', ['keynote','invited','panelist']) ? $_POST['badge_type'] : 'keynote',
                'initials'       => strtoupper(trim(mb_substr($_POST['initials'] ?? '', 0, 5))),
                'sort_order'     => (int)($_POST['sort_order'] ?? 0),
                'is_active'      => isset($_POST['is_active']) ? 1 : 0,
            ];

            if (!$data['name']) jsonResponse(['error' => 'Ad zorunludur'], 400);

            if ($id > 0) {
                $sets = implode(', ', array_map(fn($k) => "`$k`=?", array_keys($data)));
                $stmt = $pdo->prepare("UPDATE speakers SET $sets WHERE id=?");
                $stmt->execute([...array_values($data), $id]);
            } else {
                $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $pdo->prepare("INSERT INTO speakers ($cols) VALUES ($vals)")->execute(array_values($data));
                $id = (int)$pdo->lastInsertId();
            }
            jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Konuşmacı kaydedildi']);

        case 'delete_speaker':
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM speakers WHERE id=?")->execute([$id]);
            jsonResponse(['ok' => true, 'message' => 'Konuşmacı silindi']);

        case 'get_news':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM news_items WHERE id=?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) jsonResponse(['error' => 'Bulunamadı'], 404);
            jsonResponse($row);

        case 'save_news':
            $id   = (int)($_POST['id'] ?? 0);
            $data = [
                'title_tr'    => trim($_POST['title_tr'] ?? ''),
                'title_en'    => trim($_POST['title_en'] ?? ''),
                'body_tr'     => trim($_POST['body_tr'] ?? ''),
                'body_en'     => trim($_POST['body_en'] ?? ''),
                'category_tr' => trim($_POST['category_tr'] ?? 'Duyuru'),
                'category_en' => trim($_POST['category_en'] ?? 'Announcement'),
                'news_date'   => trim($_POST['news_date'] ?? '') ?: null,
                'sort_order'  => (int)($_POST['sort_order'] ?? 0),
                'is_active'   => isset($_POST['is_active']) ? 1 : 0,
            ];

            if (!$data['title_tr']) jsonResponse(['error' => 'TR başlık zorunludur'], 400);

            if ($id > 0) {
                $sets = implode(', ', array_map(fn($k) => "`$k`=?", array_keys($data)));
                $pdo->prepare("UPDATE news_items SET $sets WHERE id=?")->execute([...array_values($data), $id]);
            } else {
                $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $pdo->prepare("INSERT INTO news_items ($cols) VALUES ($vals)")->execute(array_values($data));
                $id = (int)$pdo->lastInsertId();
            }
            jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Haber kaydedildi']);

        case 'delete_news':
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM news_items WHERE id=?")->execute([$id]);
            jsonResponse(['ok' => true, 'message' => 'Haber silindi']);

        case 'get_date':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM important_dates WHERE id=?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) jsonResponse(['error' => 'Bulunamadı'], 404);
            jsonResponse($row);

        case 'save_date':
            $id   = (int)($_POST['id'] ?? 0);
            $data = [
                'date_tr'    => trim($_POST['date_tr'] ?? ''),
                'date_en'    => trim($_POST['date_en'] ?? ''),
                'title_tr'   => trim($_POST['title_tr'] ?? ''),
                'title_en'   => trim($_POST['title_en'] ?? ''),
                'desc_tr'    => trim($_POST['desc_tr'] ?? ''),
                'desc_en'    => trim($_POST['desc_en'] ?? ''),
                'sort_order' => (int)($_POST['sort_order'] ?? 0),
                'is_active'  => isset($_POST['is_active']) ? 1 : 0,
            ];

            if (!$data['title_tr']) jsonResponse(['error' => 'TR başlık zorunludur'], 400);

            if ($id > 0) {
                $sets = implode(', ', array_map(fn($k) => "`$k`=?", array_keys($data)));
                $pdo->prepare("UPDATE important_dates SET $sets WHERE id=?")->execute([...array_values($data), $id]);
            } else {
                $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $pdo->prepare("INSERT INTO important_dates ($cols) VALUES ($vals)")->execute(array_values($data));
                $id = (int)$pdo->lastInsertId();
            }
            jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Tarih kaydedildi']);

        case 'delete_date':
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM important_dates WHERE id=?")->execute([$id]);
            jsonResponse(['ok' => true, 'message' => 'Tarih silindi']);

        case 'reorder_dates':
            $ids = json_decode($_POST['ids'] ?? '[]', true);
            if (!is_array($ids) || !$ids) jsonResponse(['error' => 'Geçersiz veri'], 400);

            $ids = array_values(array_filter(array_map('intval', $ids), fn($v) => $v > 0));
            if (!$ids) jsonResponse(['error' => 'Geçersiz ID listesi'], 400);

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE important_dates SET sort_order = ? WHERE id = ?");
                foreach ($ids as $i => $id) {
                    $stmt->execute([$i + 1, $id]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            jsonResponse(['ok' => true, 'message' => 'Sıralama güncellendi']);

        case 'get_partner':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM partners WHERE id=?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) jsonResponse(['error' => 'Bulunamadı'], 404);
            jsonResponse($row);

        case 'save_partner':
            $id   = (int)($_POST['id'] ?? 0);
            $data = [
                'name'        => trim($_POST['name'] ?? ''),
                'website_url' => trim($_POST['website_url'] ?? '') ?: null,
                'sort_order'  => (int)($_POST['sort_order'] ?? 0),
                'is_active'   => isset($_POST['is_active']) ? 1 : 0,
            ];

            if (!$data['name']) jsonResponse(['error' => 'Ad zorunludur'], 400);

            if ($id > 0) {
                $sets = implode(', ', array_map(fn($k) => "`$k`=?", array_keys($data)));
                $pdo->prepare("UPDATE partners SET $sets WHERE id=?")->execute([...array_values($data), $id]);
            } else {
                $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $pdo->prepare("INSERT INTO partners ($cols) VALUES ($vals)")->execute(array_values($data));
                $id = (int)$pdo->lastInsertId();
            }
            jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Destekçi kaydedildi']);

        case 'delete_partner':
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM partners WHERE id=?")->execute([$id]);
            jsonResponse(['ok' => true, 'message' => 'Destekçi silindi']);

        case 'delete_image':
            $name = basename($_POST['name'] ?? '');
            if (!$name) jsonResponse(['error' => 'Dosya adı gerekli'], 400);
            $path = __DIR__ . '/../assets/img/uploads/' . $name;
            if (file_exists($path)) {
                unlink($path);
                jsonResponse(['ok' => true, 'message' => 'Görsel silindi']);
            }
            jsonResponse(['error' => 'Dosya bulunamadı'], 404);

        case 'change_password':
            $current = $_POST['current_password'] ?? '';
            $new     = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (strlen($new) < 8) jsonResponse(['error' => 'Yeni şifre en az 8 karakter olmalı'], 400);
            if ($new !== $confirm) jsonResponse(['error' => 'Şifreler eşleşmiyor'], 400);

            $stmt = $pdo->prepare("SELECT password_hash FROM admin_users WHERE id=?");
            $stmt->execute([$_SESSION['admin_user_id']]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($current, $user['password_hash'])) {
                jsonResponse(['error' => 'Mevcut şifre hatalı'], 400);
            }

            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare("UPDATE admin_users SET password_hash=? WHERE id=?")->execute([$hash, $_SESSION['admin_user_id']]);
            jsonResponse(['ok' => true, 'message' => 'Şifre değiştirildi']);

        case 'set_entity_image':
            $entity = $_POST['entity'] ?? '';
            $id     = (int)($_POST['id'] ?? 0);
            $path   = trim($_POST['path'] ?? '');

            if ($entity === 'speaker' && $id) {
                $pdo->prepare("UPDATE speakers SET photo_path=? WHERE id=?")->execute([$path, $id]);
                jsonResponse(['ok' => true]);
            }
            if ($entity === 'news' && $id) {
                $pdo->prepare("UPDATE news_items SET image_path=? WHERE id=?")->execute([$path, $id]);
                jsonResponse(['ok' => true]);
            }
            if ($entity === 'partner' && $id) {
                $pdo->prepare("UPDATE partners SET logo_path=? WHERE id=?")->execute([$path, $id]);
                jsonResponse(['ok' => true]);
            }
            jsonResponse(['error' => 'Geçersiz istek'], 400);

        default:
            jsonResponse(['error' => 'Bilinmeyen işlem: ' . $action], 400);
    }

} catch (PDOException $e) {
    jsonResponse(['error' => 'DB Hatası: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
