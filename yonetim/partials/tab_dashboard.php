<div class="stats-row">
  <div class="stat-card"><div class="stat-val"><?= $stats['speakers'] ?></div><div class="stat-lbl">Konuşmacı</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['committee'] ?></div><div class="stat-lbl">Kurul Üyesi</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['news'] ?></div><div class="stat-lbl">Haber</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['dates'] ?></div><div class="stat-lbl">Önemli Tarih</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['partners'] ?></div><div class="stat-lbl">Destekçi</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['program'] ?></div><div class="stat-lbl">Program Görseli</div></div>
</div>

<div class="panel">
  <h2 class="panel-title">Tüm Sayfa İçerikleri</h2>
  <div class="pages-grid">
    <?php foreach ($pages as $pg => $pgLabel): ?>
    <a href="dashboard2.php?tab=page-content&page=<?= urlencode($pg) ?>" class="page-card">
      <div class="page-card-icon">📄</div>
      <div class="page-card-name"><?= h($pgLabel) ?></div>
      <div class="page-card-file"><?= h($pg) ?>.html</div>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <h2 class="panel-title">Hızlı Erişim</h2>
  <div class="quick-links">
    <a href="dashboard2.php?tab=speakers" class="quick-link">🎤 Konuşmacı Yönet</a>
    <a href="dashboard2.php?tab=committee" class="quick-link">👥 Kurul Üyeleri</a>
    <a href="dashboard2.php?tab=news" class="quick-link">📰 Haber Ekle</a>
    <a href="dashboard2.php?tab=dates" class="quick-link">📅 Tarihleri Güncelle</a>
    <a href="dashboard2.php?tab=partners" class="quick-link">🤝 Destekçiler</a>
    <a href="dashboard2.php?tab=program-img" class="quick-link">📋 Program Görseli</a>
    <a href="dashboard2.php?tab=archive" class="quick-link">📚 Arşiv</a>
    <a href="dashboard2.php?tab=images" class="quick-link">🖼️ Görsel Yükle</a>
  </div>
</div>
