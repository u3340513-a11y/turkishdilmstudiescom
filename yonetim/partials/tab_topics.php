<div class="panel">
  <h2 class="panel-title">Konu Alanları <span class="badge">Chip Listesi</span></h2>
  <div class="topics-manager" id="topicsManager">
    <?php
    $tRows = $pdo->query("SELECT * FROM site_content WHERE page='index' AND section='topics' AND lang='tr' ORDER BY field_key")->fetchAll();
    if (!$tRows) {
      // Kayıt yokken sitedeki mevcut liste gelsin; ilk kaydetmede kaybolmasın
      preg_match_all('~topic-chip[^>]*><span data-lang="tr">(.*?)</span><span data-lang="en">(.*?)</span>~', (string)@file_get_contents(dirname(__DIR__, 2) . '/index.html'), $m, PREG_SET_ORDER);
      foreach ($m as $i => $t) $tRows[] = ['field_key' => 'topic_' . ($i + 1), 'value' => html_entity_decode($t[1]), 'en' => html_entity_decode($t[2])];
    }
    foreach ($tRows as $row):
      $enVal = $row['en'] ?? getContent($pdo, 'index', 'topics', $row['field_key'], 'en');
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
