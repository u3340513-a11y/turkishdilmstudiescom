<div class="panel">
  <h2 class="panel-title">İstatistik Kutuları</h2>
  <form class="content-form" data-save="content" data-csrf="<?= h($token) ?>">
    <?php foreach ([['stat1','1.'],['stat2','2.'],['stat3','3.'],['stat4','4.']] as [$k,$lbl]): ?>
    <div class="field-group">
      <h3 class="field-group-title"><?= $lbl ?> İstatistik</h3>
      <div class="field-row">
        <div class="field" style="max-width:130px"><label>Değer</label><input type="text" data-page="index" data-section="stats" data-key="<?= $k ?>_number" data-lang="both" value="<?= h(getContent($pdo,'index','stats',$k.'_number','both')) ?>"></div>
        <div class="field"><label>Etiket TR</label><input type="text" data-page="index" data-section="stats" data-key="<?= $k ?>_label" data-lang="tr" value="<?= h(getContent($pdo,'index','stats',$k.'_label','tr')) ?>"></div>
        <div class="field"><label>Etiket EN</label><input type="text" data-page="index" data-section="stats" data-key="<?= $k ?>_label" data-lang="en" value="<?= h(getContent($pdo,'index','stats',$k.'_label','en')) ?>"></div>
      </div>
    </div>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary">Kaydet</button>
  </form>
</div>
