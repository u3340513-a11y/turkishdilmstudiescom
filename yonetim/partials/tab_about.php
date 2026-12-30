<div class="panel">
  <h2 class="panel-title">Sempozyum Hakkında</h2>
  <p style="color:var(--text2);margin-bottom:1rem;font-size:.85rem">Boş bırakılan alanda sitedeki mevcut metin görünmeye devam eder.</p>
  <form class="content-form" data-save="content" data-csrf="<?= h($token) ?>">
    <div class="field-group">
      <h3 class="field-group-title">Bölüm Başlığı</h3>
      <div class="field-row">
        <div class="field"><label>TR</label><input type="text" data-page="index" data-section="about" data-key="title" data-lang="tr" value="<?= h(getContent($pdo,'index','about','title','tr')) ?>"></div>
        <div class="field"><label>EN</label><input type="text" data-page="index" data-section="about" data-key="title" data-lang="en" value="<?= h(getContent($pdo,'index','about','title','en')) ?>"></div>
      </div>
    </div>
    <?php for ($i=1;$i<=4;$i++): ?>
    <div class="field-group">
      <h3 class="field-group-title"><?= $i ?>. Paragraf</h3>
      <div class="field-row">
        <div class="field"><label>TR</label><textarea rows="4" data-page="index" data-section="about" data-key="para<?= $i ?>" data-lang="tr"><?= h(getContent($pdo,'index','about','para'.$i,'tr')) ?></textarea></div>
        <div class="field"><label>EN</label><textarea rows="4" data-page="index" data-section="about" data-key="para<?= $i ?>" data-lang="en"><?= h(getContent($pdo,'index','about','para'.$i,'en')) ?></textarea></div>
      </div>
    </div>
    <?php endfor; ?>
    <button type="submit" class="btn btn-primary">Kaydet</button>
  </form>
</div>
