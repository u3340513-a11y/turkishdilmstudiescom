<div class="panel">
  <h2 class="panel-title">Hero Bölümü</h2>
  <form class="content-form" data-save="content" data-csrf="<?= h($token) ?>">
    <div class="field-group">
      <h3 class="field-group-title">Üst Etiket (Eyebrow)</h3>
      <div class="field-row">
        <div class="field"><label>TR</label><input type="text" data-page="index" data-section="hero" data-key="eyebrow" data-lang="tr" value="<?= h(getContent($pdo,'index','hero','eyebrow','tr')) ?>"></div>
        <div class="field"><label>EN</label><input type="text" data-page="index" data-section="hero" data-key="eyebrow" data-lang="en" value="<?= h(getContent($pdo,'index','hero','eyebrow','en')) ?>"></div>
      </div>
    </div>
    <div class="field-group">
      <h3 class="field-group-title">Ana Başlık</h3>
      <div class="field-row">
        <div class="field"><label>TR</label><input type="text" data-page="index" data-section="hero" data-key="title" data-lang="tr" value="<?= h(getContent($pdo,'index','hero','title','tr')) ?>"></div>
        <div class="field"><label>EN</label><input type="text" data-page="index" data-section="hero" data-key="title" data-lang="en" value="<?= h(getContent($pdo,'index','hero','title','en')) ?>"></div>
      </div>
    </div>
    <div class="field-group">
      <h3 class="field-group-title">Alt Başlık</h3>
      <div class="field-row">
        <div class="field"><label>TR</label><textarea data-page="index" data-section="hero" data-key="subtitle" data-lang="tr" rows="3"><?= h(getContent($pdo,'index','hero','subtitle','tr')) ?></textarea></div>
        <div class="field"><label>EN</label><textarea data-page="index" data-section="hero" data-key="subtitle" data-lang="en" rows="3"><?= h(getContent($pdo,'index','hero','subtitle','en')) ?></textarea></div>
      </div>
    </div>
    <div class="field-group">
      <h3 class="field-group-title">Tarih & Yer</h3>
      <div class="field-row">
        <div class="field"><label>Tarih TR</label><input type="text" data-page="index" data-section="hero" data-key="date" data-lang="tr" value="<?= h(getContent($pdo,'index','hero','date','tr')) ?>"></div>
        <div class="field"><label>Tarih EN</label><input type="text" data-page="index" data-section="hero" data-key="date" data-lang="en" value="<?= h(getContent($pdo,'index','hero','date','en')) ?>"></div>
        <div class="field"><label>Mekan TR</label><input type="text" data-page="index" data-section="hero" data-key="venue" data-lang="tr" value="<?= h(getContent($pdo,'index','hero','venue','tr')) ?>"></div>
        <div class="field"><label>Mekan EN</label><input type="text" data-page="index" data-section="hero" data-key="venue" data-lang="en" value="<?= h(getContent($pdo,'index','hero','venue','en')) ?>"></div>
      </div>
    </div>
    <div class="field-group">
      <h3 class="field-group-title">Hero Görseli (Banner)</h3>
      <div class="drop-zone mini-drop" id="heroBannerDrop" data-field="hero_banner">
        <span>📤 Sürükle-bırak veya tıkla</span>
        <input type="file" accept="image/*" style="display:none">
      </div>
      <input type="hidden" data-page="index" data-section="hero" data-key="banner_image" data-lang="both" value="<?= h(getContent($pdo,'index','hero','banner_image','both')) ?>">
      <small style="color:var(--text3);display:block;margin-top:.4rem">Mevcut: <span id="heroBannerPath"><?= h(getContent($pdo,'index','hero','banner_image','both') ?: 'Varsayılan (assets/img/hero-sypmm.jpg)') ?></span></small>
    </div>
    <button type="submit" class="btn btn-primary">Tümünü Kaydet</button>
  </form>
</div>
