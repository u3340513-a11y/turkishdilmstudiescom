<?php
$days = $pdo->query("SELECT * FROM program_days ORDER BY sort_order, day_date, id")->fetchAll();
$sessionMap = [];
if ($days) {
    $ids = array_column($days, 'id');
    $place = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM program_sessions WHERE day_id IN ($place) ORDER BY day_id, sort_order, start_time, id");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $s) {
        $sessionMap[(int)$s['day_id']][] = $s;
    }
}
?>
<div class="panel">
  <div class="dates-toolbar">
    <div class="hint">
      <span class="ic">⋮⋮</span>
      <span>Günleri sürükleyerek sıralayın. Her günün altında o güne ait oturumları yönetin.</span>
    </div>
    <button class="btn btn-primary btn-sm" id="addDayBtn">+ Yeni Gün</button>
  </div>

  <?php if (!$days): ?>
    <div class="dates-empty">
      <div class="icon">📅</div>
      <p>Henüz program günü eklenmemiş.</p>
      <p style="font-size:.78rem;margin-top:.35rem">"Yeni Gün" butonu ile başlayın (örn: 4 Kasım 2026).</p>
    </div>
  <?php else: ?>
    <div class="program-days" id="daysList">
      <?php foreach ($days as $d):
        $dSessions = $sessionMap[(int)$d['id']] ?? [];
        $trLabel = $d['label_tr'] ?: '1. Gün';
        $enLabel = $d['label_en'] ?: 'Day 1';
        $tsDate = strtotime($d['day_date']);
        $formatted = $tsDate ? date('d M Y', $tsDate) : $d['day_date'];
      ?>
        <div class="day-card" data-id="<?= (int)$d['id'] ?>" draggable="true">
          <div class="date-drag" aria-label="Sürükleyerek sırala" title="Sürükleyerek sırala">⋮⋮</div>
          <div class="day-body">
            <div class="day-head">
              <div class="day-pill"><?= h($formatted) ?></div>
              <div class="day-info">
                <div class="day-title">
                  <span><?= h($trLabel) ?></span>
                  <span class="day-title-en">/ <?= h($enLabel) ?></span>
                </div>
                <div class="day-meta">
                  <span><?= count($dSessions) ?> oturum</span>
                  <span>·</span>
                  <span>Sıra: <?= (int)$d['sort_order'] ?></span>
                  <span>·</span>
                  <span class="<?= !$d['is_active'] ? 'day-inactive' : '' ?>"><?= $d['is_active'] ? 'Aktif' : 'Pasif' ?></span>
                </div>
              </div>
              <div class="day-actions">
                <button class="btn btn-sm btn-secondary" data-action="toggle-day" data-id="<?= (int)$d['id'] ?>">
                  <?= $d['is_active'] ? 'Oturumları Gizle' : 'Oturumları Göster' ?>
                </button>
                <button class="btn btn-sm btn-edit" data-type="day" data-id="<?= (int)$d['id'] ?>">Günü Düzenle</button>
                <button class="btn btn-sm btn-danger" data-type="day-delete" data-id="<?= (int)$d['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
              </div>
            </div>

            <div class="sessions-wrap" data-day-id="<?= (int)$d['id'] ?>" <?= !$d['is_active'] ? 'hidden' : '' ?>>
              <div class="sessions-toolbar">
                <span class="hint">⋮⋮ Oturumları sürükleyerek sıralayın</span>
                <button class="btn btn-sm btn-secondary" data-action="add-session" data-day-id="<?= (int)$d['id'] ?>">+ Oturum Ekle</button>
              </div>

              <?php if (!$dSessions): ?>
                <div class="sessions-empty">Bu güne ait oturum yok. "+ Oturum Ekle" ile başlayın.</div>
              <?php else: ?>
                <div class="sessions-list" data-day-id="<?= (int)$d['id'] ?>">
                  <?php foreach ($dSessions as $s):
                    $timeRange = trim(($s['start_time'] ?? '') . (($s['start_time'] && $s['end_time']) ? ' – ' : '') . ($s['end_time'] ?? ''));
                  ?>
                    <div class="session-card" data-id="<?= (int)$s['id'] ?>" draggable="true">
                      <div class="session-drag" title="Sürükleyerek sırala">⋮⋮</div>
                      <div class="session-body">
                        <div class="session-time-col">
                          <?php if ($timeRange): ?>
                            <div class="session-time"><?= h($timeRange) ?></div>
                          <?php else: ?>
                            <div class="session-time muted">—</div>
                          <?php endif; ?>
                          <?php if (!empty($s['room'])): ?>
                            <div class="session-room"><?= h($s['room']) ?></div>
                          <?php endif; ?>
                        </div>
                        <div class="session-content">
                          <div class="session-head">
                            <span class="session-type-badge session-type--<?= h($s['session_type']) ?>"><?= h($s['session_type']) ?></span>
                            <span class="session-title-text"><?= h($s['title_tr']) ?></span>
                            <?php if (!empty($s['title_en'])): ?>
                              <span class="session-title-en">/ <?= h($s['title_en']) ?></span>
                            <?php endif; ?>
                          </div>
                          <?php if (!empty($s['chair_tr']) || !empty($s['chair_en'])): ?>
                            <div class="session-meta"><strong>Oturum Başkanı:</strong> <?= h($s['chair_tr']) ?><?= !empty($s['chair_en']) ? ' / ' . h($s['chair_en']) : '' ?></div>
                          <?php endif; ?>
                          <?php if (!empty($s['presenters_tr']) || !empty($s['presenters_en'])): ?>
                            <div class="session-meta"><strong>Konuşmacılar:</strong> <?= h($s['presenters_tr']) ?><?= !empty($s['presenters_en']) ? ' / ' . h($s['presenters_en']) : '' ?></div>
                          <?php endif; ?>
                          <?php if (!empty($s['description_tr']) || !empty($s['description_en'])): ?>
                            <div class="session-desc"><?= h(mb_substr($s['description_tr'] ?? ($s['description_en'] ?? ''), 0, 160)) ?><?= mb_strlen($s['description_tr'] ?? ($s['description_en'] ?? '')) > 160 ? '…' : '' ?></div>
                          <?php endif; ?>
                        </div>
                        <div class="session-actions">
                          <button class="btn btn-sm btn-edit" data-type="session" data-id="<?= (int)$s['id'] ?>" data-day-id="<?= (int)$d['id'] ?>">Düzenle</button>
                          <button class="btn btn-sm btn-danger" data-type="session-delete" data-id="<?= (int)$s['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
