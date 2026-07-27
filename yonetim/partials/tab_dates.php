<div class="panel">
  <div class="dates-toolbar">
    <div class="hint">
      <span class="ic">⋮⋮</span>
      <span>Sıralamayı değiştirmek için kartı tutup sürükleyin. Sıra otomatik kaydedilir.</span>
    </div>
    <button class="btn btn-primary btn-sm" id="addDateBtn">+ Yeni Tarih</button>
  </div>

  <?php
  $dates = $pdo->query("SELECT * FROM important_dates ORDER BY sort_order, id")->fetchAll();
  ?>

  <?php if (!$dates): ?>
    <div class="dates-empty">
      <div class="icon">📅</div>
      <p>Henüz önemli tarih eklenmemiş.</p>
      <p style="font-size:.78rem;margin-top:.35rem">"Yeni Tarih" butonu ile ekleyebilirsiniz.</p>
    </div>
  <?php else: ?>
    <div class="dates-list" id="datesList">
      <?php foreach ($dates as $d): ?>
        <div class="date-card" data-id="<?= (int)$d['id'] ?>" draggable="true">
          <div class="date-drag" aria-label="Sürükleyerek sırala" title="Sürükleyerek sırala">⋮⋮</div>
          <div class="date-body">
            <div class="date-pill"><?= h($d['date_tr'] ?: '—') ?></div>
            <div class="date-text">
              <div class="date-title">
                <span><?= h($d['title_tr']) ?></span>
                <?php if (!empty($d['title_en'])): ?>
                  <span class="date-title-en">/ <?= h($d['title_en']) ?></span>
                <?php endif; ?>
              </div>
              <?php if (!empty($d['desc_tr']) || !empty($d['desc_en'])): ?>
                <div class="date-desc"><?= h(mb_substr($d['desc_tr'] ?? ($d['desc_en'] ?? ''), 0, 180)) ?><?= mb_strlen($d['desc_tr'] ?? ($d['desc_en'] ?? '')) > 180 ? '…' : '' ?></div>
              <?php endif; ?>
              <div class="date-status <?= !$d['is_active'] ? 'is-inactive' : '' ?>">
                <span class="dot"></span>
                <span><?= $d['is_active'] ? 'Aktif' : 'Pasif' ?></span>
                <span>·</span>
                <span>Sıra: <?= (int)$d['sort_order'] ?></span>
              </div>
            </div>
            <div class="date-actions">
              <button class="btn btn-sm btn-edit" data-type="date" data-id="<?= (int)$d['id'] ?>">Düzenle</button>
              <button class="btn btn-sm btn-danger" data-type="date-delete" data-id="<?= (int)$d['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
