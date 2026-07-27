<?php
require_once __DIR__ . '/config.php';
requireLogin();
header('Location: dashboard2.php');
exit;

$pdo = db();

$stats = [
    'speakers' => $pdo->query("SELECT COUNT(*) FROM speakers WHERE is_active=1")->fetchColumn(),
    'news'     => $pdo->query("SELECT COUNT(*) FROM news_items WHERE is_active=1")->fetchColumn(),
    'dates'    => $pdo->query("SELECT COUNT(*) FROM important_dates WHERE is_active=1")->fetchColumn(),
    'partners' => $pdo->query("SELECT COUNT(*) FROM partners WHERE is_active=1")->fetchColumn(),
];

$tab = $_GET['tab'] ?? 'dashboard';
$token = csrfToken();

function getContent(PDO $pdo, string $page, string $section, string $key, string $lang): string {
    $stmt = $pdo->prepare("SELECT value FROM site_content WHERE page=? AND section=? AND field_key=? AND lang=? LIMIT 1");
    $stmt->execute([$page, $section, $key, $lang]);
    return $stmt->fetchColumn() ?: '';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel — Film Araştırmaları Sempozyumu</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>

<div class="admin-layout">

  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="sidebar-logo-icon">🎬</div>
      <div>
        <div class="sidebar-logo-title">TFS Admin</div>
        <div class="sidebar-logo-sub">v1.0</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <a href="?tab=dashboard" class="nav-item <?= $tab==='dashboard'?'active':'' ?>">
        <span class="nav-icon">⊞</span> Dashboard
      </a>
      <div class="nav-group-label">İÇERİK</div>
      <a href="?tab=hero" class="nav-item <?= $tab==='hero'?'active':'' ?>">
        <span class="nav-icon">◈</span> Hero Bölümü
      </a>
      <a href="?tab=stats" class="nav-item <?= $tab==='stats'?'active':'' ?>">
        <span class="nav-icon">◎</span> İstatistikler
      </a>
      <a href="?tab=about" class="nav-item <?= $tab==='about'?'active':'' ?>">
        <span class="nav-icon">◷</span> Sempozyum Hakkında
      </a>
      <a href="?tab=topics" class="nav-item <?= $tab==='topics'?'active':'' ?>">
        <span class="nav-icon">◈</span> Konu Alanları
      </a>
      <div class="nav-group-label">VERİ</div>
      <a href="?tab=speakers" class="nav-item <?= $tab==='speakers'?'active':'' ?>">
        <span class="nav-icon">◉</span> Konuşmacılar
      </a>
      <a href="?tab=news" class="nav-item <?= $tab==='news'?'active':'' ?>">
        <span class="nav-icon">◎</span> Haberler
      </a>
      <a href="?tab=dates" class="nav-item <?= $tab==='dates'?'active':'' ?>">
        <span class="nav-icon">◷</span> Önemli Tarihler
      </a>
      <a href="?tab=partners" class="nav-item <?= $tab==='partners'?'active':'' ?>">
        <span class="nav-icon">◈</span> Destekçiler
      </a>
      <div class="nav-group-label">SİSTEM</div>
      <a href="?tab=images" class="nav-item <?= $tab==='images'?'active':'' ?>">
        <span class="nav-icon">◼</span> Görsel Yönetimi
      </a>
      <a href="?tab=settings" class="nav-item <?= $tab==='settings'?'active':'' ?>">
        <span class="nav-icon">◧</span> Ayarlar
      </a>
    </nav>

    <div class="sidebar-footer">
      <span><?= h($_SESSION['admin_username']) ?></span>
      <a href="logout.php" class="logout-btn">Çıkış</a>
    </div>
  </aside>

  <main class="main-content">
    <div class="topbar">
      <h1 class="topbar-title" id="page-title">
        <?php
        $titles = [
          'dashboard'=>'Dashboard','hero'=>'Hero Bölümü','stats'=>'İstatistikler',
          'about'=>'Sempozyum Hakkında','topics'=>'Konu Alanları','speakers'=>'Konuşmacılar',
          'news'=>'Haberler','dates'=>'Önemli Tarihler','partners'=>'Destekçiler',
          'images'=>'Görsel Yönetimi','settings'=>'Ayarlar'
        ];
        echo h($titles[$tab] ?? 'Admin Panel');
        ?>
      </h1>
      <a href="../index.html" target="_blank" class="view-site-btn">Siteyi Gör ↗</a>
    </div>

    <div id="toast" class="toast"></div>

    <?php if ($tab === 'dashboard'): ?>
    <div class="stats-row">
      <div class="stat-card"><div class="stat-val"><?= $stats['speakers'] ?></div><div class="stat-lbl">Konuşmacı</div></div>
      <div class="stat-card"><div class="stat-val"><?= $stats['news'] ?></div><div class="stat-lbl">Haber</div></div>
      <div class="stat-card"><div class="stat-val"><?= $stats['dates'] ?></div><div class="stat-lbl">Önemli Tarih</div></div>
      <div class="stat-card"><div class="stat-val"><?= $stats['partners'] ?></div><div class="stat-lbl">Destekçi</div></div>
    </div>
    <div class="panel">
      <h2 class="panel-title">Hızlı Erişim</h2>
      <div class="quick-links">
        <a href="?tab=speakers" class="quick-link">🎤 Konuşmacı Ekle</a>
        <a href="?tab=news" class="quick-link">📰 Haber Ekle</a>
        <a href="?tab=dates" class="quick-link">📅 Tarih Güncelle</a>
        <a href="?tab=partners" class="quick-link">🤝 Destekçi Ekle</a>
        <a href="?tab=images" class="quick-link">🖼️ Görsel Yükle</a>
      </div>
    </div>

    <?php elseif ($tab === 'hero'): ?>
    <div class="panel">
      <h2 class="panel-title">Hero Bölümü İçerikleri</h2>
      <form class="content-form" data-save="content" data-csrf="<?= h($token) ?>">
        <div class="field-group">
          <h3 class="field-group-title">Üst Etiket (Eyebrow)</h3>
          <div class="field-row">
            <div class="field">
              <label>TR</label>
              <input type="text" name="hero_eyebrow_tr" data-page="index" data-section="hero" data-key="eyebrow" data-lang="tr"
                     value="<?= h(getContent($pdo,'index','hero','eyebrow','tr')) ?>">
            </div>
            <div class="field">
              <label>EN</label>
              <input type="text" name="hero_eyebrow_en" data-page="index" data-section="hero" data-key="eyebrow" data-lang="en"
                     value="<?= h(getContent($pdo,'index','hero','eyebrow','en')) ?>">
            </div>
          </div>
        </div>
        <div class="field-group">
          <h3 class="field-group-title">Ana Başlık</h3>
          <div class="field-row">
            <div class="field">
              <label>TR</label>
              <input type="text" name="hero_title_tr" data-page="index" data-section="hero" data-key="title" data-lang="tr"
                     value="<?= h(getContent($pdo,'index','hero','title','tr')) ?>">
            </div>
            <div class="field">
              <label>EN</label>
              <input type="text" name="hero_title_en" data-page="index" data-section="hero" data-key="title" data-lang="en"
                     value="<?= h(getContent($pdo,'index','hero','title','en')) ?>">
            </div>
          </div>
        </div>
        <div class="field-group">
          <h3 class="field-group-title">Alt Başlık (Subtitle)</h3>
          <div class="field-row">
            <div class="field">
              <label>TR</label>
              <textarea name="hero_subtitle_tr" rows="3" data-page="index" data-section="hero" data-key="subtitle" data-lang="tr"><?= h(getContent($pdo,'index','hero','subtitle','tr')) ?></textarea>
            </div>
            <div class="field">
              <label>EN</label>
              <textarea name="hero_subtitle_en" rows="3" data-page="index" data-section="hero" data-key="subtitle" data-lang="en"><?= h(getContent($pdo,'index','hero','subtitle','en')) ?></textarea>
            </div>
          </div>
        </div>
        <div class="field-group">
          <h3 class="field-group-title">Tarih & Yer Bilgileri</h3>
          <div class="field-row">
            <div class="field">
              <label>Tarih TR</label>
              <input type="text" name="hero_date_tr" data-page="index" data-section="hero" data-key="date" data-lang="tr"
                     value="<?= h(getContent($pdo,'index','hero','date','tr')) ?>">
            </div>
            <div class="field">
              <label>Tarih EN</label>
              <input type="text" name="hero_date_en" data-page="index" data-section="hero" data-key="date" data-lang="en"
                     value="<?= h(getContent($pdo,'index','hero','date','en')) ?>">
            </div>
          </div>
          <div class="field-row">
            <div class="field">
              <label>Mekan TR</label>
              <input type="text" name="hero_venue_tr" data-page="index" data-section="hero" data-key="venue" data-lang="tr"
                     value="<?= h(getContent($pdo,'index','hero','venue','tr')) ?>">
            </div>
            <div class="field">
              <label>Mekan EN</label>
              <input type="text" name="hero_venue_en" data-page="index" data-section="hero" data-key="venue" data-lang="en"
                     value="<?= h(getContent($pdo,'index','hero','venue','en')) ?>">
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
      </form>
    </div>

    <?php elseif ($tab === 'stats'): ?>
    <div class="panel">
      <h2 class="panel-title">İstatistik Kutuları</h2>
      <form class="content-form" data-save="content" data-csrf="<?= h($token) ?>">
        <?php
        $statFields = [
          ['stat1','1. İstatistik'],['stat2','2. İstatistik'],
          ['stat3','3. İstatistik'],['stat4','4. İstatistik'],
        ];
        foreach ($statFields as [$key, $label]):
        ?>
        <div class="field-group">
          <h3 class="field-group-title"><?= $label ?></h3>
          <div class="field-row">
            <div class="field" style="max-width:140px">
              <label>Değer</label>
              <input type="text" data-page="index" data-section="stats" data-key="<?= $key ?>_number" data-lang="both"
                     value="<?= h(getContent($pdo,'index','stats',$key.'_number','both')) ?>">
            </div>
            <div class="field">
              <label>Etiket TR</label>
              <input type="text" data-page="index" data-section="stats" data-key="<?= $key ?>_label" data-lang="tr"
                     value="<?= h(getContent($pdo,'index','stats',$key.'_label','tr')) ?>">
            </div>
            <div class="field">
              <label>Etiket EN</label>
              <input type="text" data-page="index" data-section="stats" data-key="<?= $key ?>_label" data-lang="en"
                     value="<?= h(getContent($pdo,'index','stats',$key.'_label','en')) ?>">
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary">Kaydet</button>
      </form>
    </div>

    <?php elseif ($tab === 'about'): ?>
    <div class="panel">
      <h2 class="panel-title">Sempozyum Hakkında</h2>
      <form class="content-form" data-save="content" data-csrf="<?= h($token) ?>">
        <div class="field-group">
          <h3 class="field-group-title">Bölüm Başlığı</h3>
          <div class="field-row">
            <div class="field">
              <label>TR</label>
              <input type="text" data-page="index" data-section="about" data-key="title" data-lang="tr"
                     value="<?= h(getContent($pdo,'index','about','title','tr')) ?>">
            </div>
            <div class="field">
              <label>EN</label>
              <input type="text" data-page="index" data-section="about" data-key="title" data-lang="en"
                     value="<?= h(getContent($pdo,'index','about','title','en')) ?>">
            </div>
          </div>
        </div>
        <?php for ($i = 1; $i <= 4; $i++): ?>
        <div class="field-group">
          <h3 class="field-group-title"><?= $i ?>. Paragraf</h3>
          <div class="field-row">
            <div class="field">
              <label>TR</label>
              <textarea rows="4" data-page="index" data-section="about" data-key="para<?= $i ?>" data-lang="tr"><?= h(getContent($pdo,'index','about','para'.$i,'tr')) ?></textarea>
            </div>
            <div class="field">
              <label>EN</label>
              <textarea rows="4" data-page="index" data-section="about" data-key="para<?= $i ?>" data-lang="en"><?= h(getContent($pdo,'index','about','para'.$i,'en')) ?></textarea>
            </div>
          </div>
        </div>
        <?php endfor; ?>
        <button type="submit" class="btn btn-primary">Kaydet</button>
      </form>
    </div>

    <?php elseif ($tab === 'topics'): ?>
    <div class="panel">
      <h2 class="panel-title">Konu Alanları <span class="badge">Chip Listesi</span></h2>
      <div class="topics-manager" id="topicsManager">
        <?php
        $tRows = $pdo->query("SELECT * FROM site_content WHERE page='index' AND section='topics' AND lang='tr' ORDER BY field_key")->fetchAll();
        foreach ($tRows as $row):
          $enRow = $pdo->prepare("SELECT value FROM site_content WHERE page='index' AND section='topics' AND field_key=? AND lang='en' LIMIT 1");
          $enRow->execute([$row['field_key']]);
          $enVal = $enRow->fetchColumn() ?: '';
        ?>
        <div class="topic-row" data-key="<?= h($row['field_key']) ?>">
          <input type="text" class="topic-tr" placeholder="TR" value="<?= h($row['value']) ?>">
          <input type="text" class="topic-en" placeholder="EN" value="<?= h($enVal) ?>">
          <button type="button" class="btn btn-danger btn-sm topic-delete">Sil</button>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="toolbar" style="margin-top:1rem;gap:.75rem;display:flex;flex-wrap:wrap;">
        <button id="addTopicBtn" class="btn btn-secondary">+ Konu Ekle</button>
        <button id="saveTopicsBtn" class="btn btn-primary" data-csrf="<?= h($token) ?>">Kaydet</button>
      </div>
    </div>

    <?php elseif ($tab === 'speakers'): ?>
    <div class="panel">
      <h2 class="panel-title">Konuşmacılar
        <button class="btn btn-primary btn-sm ml-auto" id="addSpeakerBtn">+ Yeni Konuşmacı</button>
      </h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Fotoğraf</th><th>Ad</th><th>Ünvan/Rol</th><th>Kurum</th><th>Rozet</th><th>Sıra</th><th>İşlem</th></tr>
          </thead>
          <tbody id="speakersTable">
          <?php
          $speakers = $pdo->query("SELECT * FROM speakers ORDER BY sort_order, id")->fetchAll();
          foreach ($speakers as $sp):
          ?>
          <tr data-id="<?= $sp['id'] ?>">
            <td>
              <?php if ($sp['photo_path']): ?>
                <img src="../<?= h($sp['photo_path']) ?>" class="thumb">
              <?php else: ?>
                <div class="initials-thumb"><?= h($sp['initials'] ?: '?') ?></div>
              <?php endif; ?>
            </td>
            <td><strong><?= h($sp['name']) ?></strong></td>
            <td><small><?= h($sp['role_tr']) ?></small></td>
            <td><small><?= h($sp['affiliation_tr']) ?></small></td>
            <td><span class="badge badge--<?= h($sp['badge_type']) ?>"><?= h($sp['badge_type']) ?></span></td>
            <td><?= (int)$sp['sort_order'] ?></td>
            <td class="actions">
              <button class="btn btn-sm btn-edit" data-type="speaker" data-id="<?= $sp['id'] ?>">Düzenle</button>
              <button class="btn btn-sm btn-danger" data-type="speaker-delete" data-id="<?= $sp['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php elseif ($tab === 'news'): ?>
    <div class="panel">
      <h2 class="panel-title">Haberler & Duyurular
        <button class="btn btn-primary btn-sm ml-auto" id="addNewsBtn">+ Yeni Haber</button>
      </h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Görsel</th><th>Başlık (TR)</th><th>Tarih</th><th>Durum</th><th>İşlem</th></tr>
          </thead>
          <tbody id="newsTable">
          <?php
          $news = $pdo->query("SELECT * FROM news_items ORDER BY sort_order DESC, news_date DESC, id DESC")->fetchAll();
          foreach ($news as $n):
          ?>
          <tr data-id="<?= $n['id'] ?>">
            <td>
              <?php if ($n['image_path']): ?>
                <img src="../<?= h($n['image_path']) ?>" class="thumb">
              <?php else: ?>
                <div class="no-img">—</div>
              <?php endif; ?>
            </td>
            <td><?= h(mb_substr($n['title_tr'],0,60)) ?>…</td>
            <td><?= h($n['news_date'] ?? '—') ?></td>
            <td><span class="badge <?= $n['is_active']?'badge--active':'badge--inactive' ?>"><?= $n['is_active']?'Aktif':'Pasif' ?></span></td>
            <td class="actions">
              <button class="btn btn-sm btn-edit" data-type="news" data-id="<?= $n['id'] ?>">Düzenle</button>
              <button class="btn btn-sm btn-danger" data-type="news-delete" data-id="<?= $n['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php elseif ($tab === 'dates'): ?>
    <div class="panel">
      <h2 class="panel-title">Önemli Tarihler
        <button class="btn btn-primary btn-sm ml-auto" id="addDateBtn">+ Yeni Tarih</button>
      </h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Tarih TR</th><th>Başlık TR</th><th>Açıklama TR</th><th>Sıra</th><th>İşlem</th></tr>
          </thead>
          <tbody id="datesTable">
          <?php
          $dates = $pdo->query("SELECT * FROM important_dates ORDER BY sort_order, id")->fetchAll();
          foreach ($dates as $d):
          ?>
          <tr data-id="<?= $d['id'] ?>">
            <td><strong><?= h($d['date_tr']) ?></strong></td>
            <td><?= h($d['title_tr']) ?></td>
            <td><small><?= h(mb_substr($d['desc_tr'],0,60)) ?>…</small></td>
            <td><?= (int)$d['sort_order'] ?></td>
            <td class="actions">
              <button class="btn btn-sm btn-edit" data-type="date" data-id="<?= $d['id'] ?>">Düzenle</button>
              <button class="btn btn-sm btn-danger" data-type="date-delete" data-id="<?= $d['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php elseif ($tab === 'partners'): ?>
    <div class="panel">
      <h2 class="panel-title">Destekçiler & İş Birlikleri
        <button class="btn btn-primary btn-sm ml-auto" id="addPartnerBtn">+ Yeni Destekçi</button>
      </h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Logo</th><th>Ad</th><th>Website</th><th>Sıra</th><th>Durum</th><th>İşlem</th></tr>
          </thead>
          <tbody id="partnersTable">
          <?php
          $partners = $pdo->query("SELECT * FROM partners ORDER BY sort_order, id")->fetchAll();
          foreach ($partners as $p):
          ?>
          <tr data-id="<?= $p['id'] ?>">
            <td>
              <?php if ($p['logo_path']): ?>
                <img src="../<?= h($p['logo_path']) ?>" class="thumb thumb--logo">
              <?php else: ?>
                <div class="no-img">—</div>
              <?php endif; ?>
            </td>
            <td><strong><?= h($p['name']) ?></strong></td>
            <td><small><?= h($p['website_url'] ?? '—') ?></small></td>
            <td><?= (int)$p['sort_order'] ?></td>
            <td><span class="badge <?= $p['is_active']?'badge--active':'badge--inactive' ?>"><?= $p['is_active']?'Aktif':'Pasif' ?></span></td>
            <td class="actions">
              <button class="btn btn-sm btn-edit" data-type="partner" data-id="<?= $p['id'] ?>">Düzenle</button>
              <button class="btn btn-sm btn-danger" data-type="partner-delete" data-id="<?= $p['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php elseif ($tab === 'images'): ?>
    <div class="panel">
      <h2 class="panel-title">Görsel Yönetimi</h2>
      <div class="upload-zone" id="uploadZone">
        <div class="upload-icon">📤</div>
        <p>Görsel yüklemek için tıklayın veya sürükleyin</p>
        <small>JPG, PNG, SVG, WebP — max 5MB</small>
        <input type="file" id="fileInput" accept="image/*" multiple style="display:none">
      </div>
      <div id="uploadPreview" class="upload-preview"></div>
    </div>
    <div class="panel">
      <h2 class="panel-title">Yüklenen Görseller</h2>
      <div class="images-grid" id="imagesGrid">
        <?php
        $uploadDir = __DIR__ . '/../assets/img/uploads/';
        if (is_dir($uploadDir)) {
            $files = glob($uploadDir . '*.{jpg,jpeg,png,svg,webp,gif}', GLOB_BRACE);
            foreach ($files as $file):
              $name = basename($file);
              $url  = '../assets/img/uploads/' . $name;
        ?>
        <div class="image-item">
          <img src="../assets/img/uploads/<?= h($name) ?>" alt="<?= h($name) ?>">
          <div class="image-item-info">
            <span><?= h($name) ?></span>
            <button class="btn btn-sm btn-danger" data-img-delete="<?= h($name) ?>" data-csrf="<?= h($token) ?>">Sil</button>
          </div>
        </div>
        <?php endforeach; } ?>
      </div>
    </div>

    <?php elseif ($tab === 'settings'): ?>
    <div class="panel">
      <h2 class="panel-title">Şifre Değiştir</h2>
      <form class="content-form" id="passwordForm" data-csrf="<?= h($token) ?>">
        <div class="field-group">
          <div class="field">
            <label>Mevcut Şifre</label>
            <input type="password" name="current_password" required>
          </div>
          <div class="field">
            <label>Yeni Şifre</label>
            <input type="password" name="new_password" required minlength="8">
          </div>
          <div class="field">
            <label>Yeni Şifre (Tekrar)</label>
            <input type="password" name="confirm_password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Şifre Değiştir</button>
      </form>
    </div>

    <?php endif; ?>

  </main>
</div>

<div id="modal" class="modal" style="display:none" role="dialog" aria-modal="true">
  <div class="modal-backdrop"></div>
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="modal-title">Modal</h3>
      <button id="modal-close" class="modal-close" type="button">×</button>
    </div>
    <div class="modal-body" id="modal-body"></div>
    <div class="modal-footer">
      <button id="modal-cancel" class="btn btn-secondary" type="button">İptal</button>
      <button id="modal-save" class="btn btn-primary" type="button">Kaydet</button>
    </div>
  </div>
</div>

<script>
const CSRF = <?= json_encode($token) ?>;
const TAB  = <?= json_encode($tab) ?>;
</script>
<script src="assets/admin.js"></script>
</body>
</html>
