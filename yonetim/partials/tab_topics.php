<div class="panel">
  <h2 class="panel-title">Konu Alanları <span class="badge">Chip Listesi</span></h2>
  <div class="topics-manager" id="topicsManager">
    <?php
    $tRows = $pdo->query("SELECT * FROM site_content WHERE page='index' AND section='topics' AND lang='tr' ORDER BY field_key")->fetchAll();
    foreach ($tRows as $row):
      $enStmt = $pdo->prepare("SELECT value FROM site_content WHERE page='index' AND section='topics' AND field_key=? AND lang='en' LIMIT 1");
      $enStmt->execute([$row['field_key']]);
      $enVal = $enStmt->fetchColumn() ?: '';
    ?>
    <div class="topic-row" data-key="<?= h($row['field_key']) ?>">
      <input type="text" class="topic-tr" placeholder="TR" value="<?= h($row['value']) ?>">
      <input type="text" class="topic-en" placeholder="EN" value="<?= h($enVal) ?>">
      <button type="button" class="btn btn-danger btn-sm topic-delete">Sil</button>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="toolbar" style="margin-top:1rem;gap:.75rem;display:flex;flex-wrap:wrap">
    <button id="addTopicBtn" class="btn btn-secondary">+ Konu Ekle</button>
    <button id="saveTopicsBtn" class="btn btn-primary" data-csrf="<?= h($token) ?>">Kaydet</button>
  </div>
</div>
