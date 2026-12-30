<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pdo = db();

$tab  = $_GET['tab']  ?? 'dashboard';
$page = $_GET['page'] ?? '';

$token = csrfToken();

function getContent(PDO $pdo, string $page, string $section, string $key, string $lang): string {
    $stmt = $pdo->prepare("SELECT value FROM site_content WHERE page=? AND section=? AND field_key=? AND lang=? LIMIT 1");
    $stmt->execute([$page, $section, $key, $lang]);
    return (string)$stmt->fetchColumn();
}

function getSection(PDO $pdo, string $page, string $key): array {
    $stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page=? AND section_key=? LIMIT 1");
    $stmt->execute([$page, $key]);
    return $stmt->fetch() ?: [];
}

$stats = [
    'speakers'  => $pdo->query("SELECT COUNT(*) FROM speakers WHERE is_active=1")->fetchColumn(),
    'news'      => $pdo->query("SELECT COUNT(*) FROM news_items WHERE is_active=1")->fetchColumn(),
    'dates'     => $pdo->query("SELECT COUNT(*) FROM important_dates WHERE is_active=1")->fetchColumn(),
    'partners'  => $pdo->query("SELECT COUNT(*) FROM partners WHERE is_active=1")->fetchColumn(),
    'committee' => $pdo->query("SELECT COUNT(*) FROM committee_members WHERE is_active=1")->fetchColumn(),
    'program'   => $pdo->query("SELECT COUNT(*) FROM program_images WHERE is_active=1")->fetchColumn(),
];

$pages = [
    'index'              => 'Ana Sayfa',
    'amac-kapsam'        => 'Amaç / Kapsam',
    'duzenleme-kurulu'   => 'Düzenleme Kurulu',
    'bilim-kurulu'       => 'Bilim Kurulu',
    'basvuru-sartlari'   => 'Başvuru Şartları',
    'onemli-tarihler'    => 'Önemli Tarihler',
    'kayit'              => 'Kayıt',
    'degerlendirme-sureci' => 'Değerlendirme Süreci',
    'hakem-kilavuzu'     => 'Hakem Kılavuzu',
    'sunum-metin-yayini' => 'Sunum ve Metin Yayını',
    'gizlilik-bildirimi' => 'Gizlilik Bildirimi',
    'program'            => 'Program',
    'arsiv'              => 'Arşiv',
    'iletisim'           => 'İletişim',
];

$tabLabels = [
    'dashboard'    => 'Dashboard',
    'hero'         => 'Hero Bölümü',
    'stats'        => 'İstatistikler',
    'about'        => 'Sempozyum Hakkında',
    'topics'       => 'Konu Alanları',
    'page-content' => 'Sayfa İçerikleri',
    'speakers'     => 'Konuşmacılar',
    'committee'    => 'Kurul Üyeleri',
    'news'         => 'Haberler',
    'dates'        => 'Önemli Tarihler',
    'partners'     => 'Destekçiler',
    'program-img'  => 'Program Görselleri',
    'program'      => 'Program Akışı',
    'archive'      => 'Arşiv',
    'images'       => 'Görsel Yönetimi',
    'docs'         => 'Döküman Yönetimi',
    'settings'     => 'Ayarlar',
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($tabLabels[$tab] ?? 'Admin') ?> — TFS Admin Paneli</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>

<div class="admin-layout">

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="sidebar-logo-icon">🎬</div>
      <div>
        <div class="sidebar-logo-title">TFS Admin</div>
        <div class="sidebar-logo-sub">Film Araştırmaları Sempozyumu</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <a href="dashboard2.php?tab=dashboard" class="nav-item <?= $tab==='dashboard'?'active':'' ?>">
        <span class="nav-icon">⊞</span> Dashboard
      </a>

      <div class="nav-group-label">ANASAYFA</div>
      <a href="dashboard2.php?tab=hero" class="nav-item <?= $tab==='hero'?'active':'' ?>">
        <span class="nav-icon">◈</span> Hero Bölümü
      </a>
      <a href="dashboard2.php?tab=stats" class="nav-item <?= $tab==='stats'?'active':'' ?>">
        <span class="nav-icon">◎</span> İstatistikler
      </a>
      <a href="dashboard2.php?tab=about" class="nav-item <?= $tab==='about'?'active':'' ?>">
        <span class="nav-icon">◷</span> Sempozyum Hakkında
      </a>
      <a href="dashboard2.php?tab=topics" class="nav-item <?= $tab==='topics'?'active':'' ?>">
        <span class="nav-icon">◆</span> Konu Alanları
      </a>

      <div class="nav-group-label">TÜM SAYFALAR</div>
      <?php foreach ($pages as $pg => $pgLabel): ?>
      <a href="dashboard2.php?tab=page-content&page=<?= urlencode($pg) ?>"
         class="nav-item nav-item--sub <?= ($tab==='page-content'&&$page===$pg)?'active':'' ?>">
        <span class="nav-icon">◦</span> <?= htmlspecialchars($pgLabel) ?>
      </a>
      <?php endforeach; ?>

      <div class="nav-group-label">VERİ</div>
      <a href="dashboard2.php?tab=speakers" class="nav-item <?= $tab==='speakers'?'active':'' ?>">
        <span class="nav-icon">◉</span> Konuşmacılar
      </a>
      <a href="dashboard2.php?tab=committee" class="nav-item <?= $tab==='committee'?'active':'' ?>">
        <span class="nav-icon">◎</span> Kurul Üyeleri
      </a>
      <a href="dashboard2.php?tab=news" class="nav-item <?= $tab==='news'?'active':'' ?>">
        <span class="nav-icon">◇</span> Haberler
      </a>
      <a href="dashboard2.php?tab=dates" class="nav-item <?= $tab==='dates'?'active':'' ?>">
        <span class="nav-icon">◷</span> Önemli Tarihler
      </a>
      <a href="dashboard2.php?tab=partners" class="nav-item <?= $tab==='partners'?'active':'' ?>">
        <span class="nav-icon">◈</span> Destekçiler
      </a>
      <a href="dashboard2.php?tab=program" class="nav-item <?= $tab==='program'?'active':'' ?>">
        <span class="nav-icon">◼</span> Program Akışı
      </a>
      <a href="dashboard2.php?tab=archive" class="nav-item <?= $tab==='archive'?'active':'' ?>">
        <span class="nav-icon">◧</span> Arşiv
      </a>

      <div class="nav-group-label">SİSTEM</div>
      <a href="dashboard2.php?tab=images" class="nav-item <?= $tab==='images'?'active':'' ?>">
        <span class="nav-icon">🖼</span> Görsel Yönetimi
      </a>
      <a href="dashboard2.php?tab=docs" class="nav-item <?= $tab==='docs'?'active':'' ?>">
        <span class="nav-icon">📄</span> Döküman Yönetimi
      </a>
      <a href="dashboard2.php?tab=settings" class="nav-item <?= $tab==='settings'?'active':'' ?>">
        <span class="nav-icon">◧</span> Ayarlar
      </a>
    </nav>

    <div class="sidebar-footer">
      <span>👤 <?= h($_SESSION['admin_username']) ?></span>
      <a href="logout.php" class="logout-btn">Çıkış</a>
    </div>
  </aside>

  <main class="main-content">
    <div class="topbar">
      <button class="sidebar-toggle" id="sidebarToggle" aria-label="Menüyü aç/kapat">☰</button>
      <h1 class="topbar-title"><?= h($tabLabels[$tab] ?? ($pages[$page] ?? 'Admin')) ?></h1>
      <div style="display:flex;gap:.75rem;align-items:center">
        <?php if ($tab === 'page-content' && $page): ?>
        <a href="../<?= h($page) ?>.html" target="_blank" class="view-site-btn">Sayfayı Gör ↗</a>
        <?php else: ?>
        <a href="../index.html" target="_blank" class="view-site-btn">Siteyi Gör ↗</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="content-area">
    <div id="toast" class="toast"></div>

    <?php if ($tab === 'dashboard'): ?>
<?php include __DIR__ . '/partials/tab_dashboard.php'; ?>

    <?php elseif ($tab === 'hero'): ?>
<?php include __DIR__ . '/partials/tab_hero.php'; ?>

    <?php elseif ($tab === 'stats'): ?>
<?php include __DIR__ . '/partials/tab_stats.php'; ?>

    <?php elseif ($tab === 'about'): ?>
<?php include __DIR__ . '/partials/tab_about.php'; ?>

    <?php elseif ($tab === 'topics'): ?>
<?php include __DIR__ . '/partials/tab_topics.php'; ?>

    <?php elseif ($tab === 'page-content'): ?>
<?php include __DIR__ . '/partials/tab_page_content.php'; ?>

    <?php elseif ($tab === 'speakers'): ?>
<?php include __DIR__ . '/partials/tab_speakers.php'; ?>

    <?php elseif ($tab === 'committee'): ?>
<?php include __DIR__ . '/partials/tab_committee.php'; ?>

    <?php elseif ($tab === 'news'): ?>
<?php include __DIR__ . '/partials/tab_news.php'; ?>

    <?php elseif ($tab === 'dates'): ?>
<?php include __DIR__ . '/partials/tab_dates.php'; ?>

    <?php elseif ($tab === 'partners'): ?>
<?php include __DIR__ . '/partials/tab_partners.php'; ?>

    <?php elseif ($tab === 'program'): ?>
<?php include __DIR__ . '/partials/tab_program.php'; ?>

    <?php elseif ($tab === 'archive'): ?>
<?php include __DIR__ . '/partials/tab_archive.php'; ?>

    <?php elseif ($tab === 'images'): ?>
<?php include __DIR__ . '/partials/tab_images.php'; ?>

    <?php elseif ($tab === 'docs'): ?>
<?php include __DIR__ . '/partials/tab_docs.php'; ?>

    <?php elseif ($tab === 'settings'): ?>
<?php include __DIR__ . '/partials/tab_settings.php'; ?>

    <?php endif; ?>
    </div>
  </main>
</div>

<div id="modal" class="modal" style="display:none" role="dialog" aria-modal="true">
  <div class="modal-backdrop"></div>
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="modal-title">Modal</h3>
      <button id="modal-close" class="modal-close" type="button" aria-label="Kapat">×</button>
    </div>
    <div class="modal-body" id="modal-body"></div>
    <div class="modal-footer">
      <button id="modal-cancel" class="btn btn-secondary" type="button">İptal</button>
      <button id="modal-save" class="btn btn-primary" type="button">Kaydet</button>
    </div>
  </div>
</div>

<script>const CSRF = <?= json_encode($token) ?>; const TAB = <?= json_encode($tab) ?>; const PAGE = <?= json_encode($page) ?>;</script>
<script src="assets/admin2.js?v=<?= time() ?>"></script>
</body>
</html>
