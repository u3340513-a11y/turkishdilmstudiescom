<?php
$forms = [
    [
        'key_tr'    => 'form_ortak_yazar_tr',
        'key_en'    => 'form_ortak_yazar_en',
        'label_tr'  => 'Ortak Yazar Katkı Beyan Formu (TR)',
        'label_en'  => 'Co-Author Contribution Declaration Form (EN)',
    ],
    [
        'key_tr'    => 'form_etik_kurul_tr',
        'key_en'    => 'form_etik_kurul_en',
        'label_tr'  => 'Etik Kurul İzin Beyan Formu (TR)',
        'label_en'  => 'Ethics Committee Approval Declaration Form (EN)',
    ],
    [
        'key_tr'    => 'form_yapay_zeka_tr',
        'key_en'    => 'form_yapay_zeka_en',
        'label_tr'  => 'Yapay Zeka Kullanım Beyan Formu (TR)',
        'label_en'  => 'AI Use Declaration Form (EN)',
    ],
];

$existing = [];
try {
    $stmt = $pdo->prepare("SELECT field_key, value FROM site_content WHERE page='basvuru-sartlari' AND section='forms'");
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        $existing[$row['field_key']] = $row['value'];
    }
} catch (Throwable $e) {}

function docFilename(string $path): string {
    return $path ? basename($path) : '';
}

function docExt(string $path): string {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return $ext ?: '';
}
?>

<div class="panel">
  <h2 class="panel-title">📄 Döküman Yönetimi</h2>
  <p style="color:var(--text2);margin-bottom:1.5rem;font-size:.9rem;">
    Başvuru Şartları sayfasındaki form linklerine PDF veya Word dosyası atayın. Her form için TR ve EN versiyonu ayrı ayrı yüklenebilir.
  </p>

  <div id="doc-toast" style="display:none;padding:.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:.875rem;font-weight:500;"></div>

  <?php foreach ($forms as $fi => $form): ?>
  <div class="doc-form-row" style="background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:1.25rem;margin-bottom:1rem;">
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;">
      <span style="font-size:1.1rem;">📋</span>
      <strong style="font-size:.95rem;"><?= h(str_replace(['(TR)','(EN)'], '', $form['label_tr'])) ?></strong>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">

      <?php foreach (['tr', 'en'] as $lang):
        $fieldKey = $lang === 'tr' ? $form['key_tr'] : $form['key_en'];
        $label    = $lang === 'tr' ? $form['label_tr'] : $form['label_en'];
        $current  = $existing[$fieldKey] ?? '';
        $ext      = docExt($current);
        $extBadge = $ext === 'pdf' ? '🔴 PDF' : ($ext ? '🔵 ' . strtoupper($ext) : '');
      ?>
      <div>
        <label style="font-size:.8rem;color:var(--text2);display:block;margin-bottom:.4rem;font-weight:500;">
          <?= h($label) ?>
        </label>

        <?php if ($current): ?>
        <div class="doc-current" id="doc-current-<?= h($fieldKey) ?>" style="display:flex;align-items:center;gap:.5rem;background:var(--surface3,#1e2d47);border-radius:8px;padding:.5rem .75rem;margin-bottom:.5rem;font-size:.8rem;">
          <span style="font-weight:600;color:var(--accent,#e86c2c);"><?= $extBadge ?></span>
          <span style="color:var(--text1);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:160px;" title="<?= h($current) ?>"><?= h(docFilename($current)) ?></span>
          <a href="../<?= h($current) ?>" target="_blank" rel="noopener" style="margin-left:auto;color:var(--accent);font-size:.75rem;white-space:nowrap;">Görüntüle ↗</a>
        </div>
        <?php else: ?>
        <div class="doc-current" id="doc-current-<?= h($fieldKey) ?>" style="display:flex;align-items:center;gap:.5rem;background:var(--surface3,#1e2d47);border-radius:8px;padding:.5rem .75rem;margin-bottom:.5rem;font-size:.8rem;color:var(--text3);">
          <span>—</span> <span>Henüz dosya yüklenmedi</span>
        </div>
        <?php endif; ?>

        <label class="btn btn-secondary" style="cursor:pointer;font-size:.8rem;padding:.4rem .8rem;display:inline-flex;align-items:center;gap:.35rem;">
          <span>⬆ Dosya Seç</span>
          <input type="file"
                 accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                 style="display:none"
                 data-doc-upload
                 data-field-key="<?= h($fieldKey) ?>"
                 data-csrf="<?= h($token) ?>">
        </label>
        <span class="doc-upload-status" id="doc-status-<?= h($fieldKey) ?>" style="font-size:.75rem;color:var(--text3);margin-left:.5rem;"></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="panel" style="margin-top:1.5rem;">
  <h2 class="panel-title" style="font-size:1rem;">📁 Yüklenen Dökümanlar</h2>
  <div id="docs-list" style="display:grid;gap:.5rem;">
    <?php
    $docDir = __DIR__ . '/../../assets/docs/';
    if (is_dir($docDir)) {
        $docFiles = glob($docDir . '*.{pdf,doc,docx}', GLOB_BRACE) ?: [];
        usort($docFiles, fn($a,$b) => filemtime($b) - filemtime($a));
        if ($docFiles): foreach ($docFiles as $df):
            $dname = basename($df);
            $dsize = round(filesize($df)/1024, 1);
            $dext  = strtolower(pathinfo($df, PATHINFO_EXTENSION));
            $icon  = $dext === 'pdf' ? '🔴' : '🔵';
    ?>
    <div class="doc-file-item" style="display:flex;align-items:center;gap:.75rem;background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:.6rem 1rem;font-size:.82rem;">
      <span><?= $icon ?></span>
      <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= h($dname) ?>"><?= h($dname) ?></span>
      <span style="color:var(--text3);white-space:nowrap;"><?= $dsize ?> KB</span>
      <a href="../assets/docs/<?= h($dname) ?>" target="_blank" rel="noopener" style="color:var(--accent);white-space:nowrap;">Görüntüle ↗</a>
      <button class="btn btn-sm btn-danger doc-delete-btn"
              data-name="<?= h($dname) ?>"
              data-csrf="<?= h($token) ?>"
              style="padding:.25rem .6rem;font-size:.75rem;">Sil</button>
    </div>
    <?php endforeach; else: ?>
    <p style="color:var(--text3);font-size:.85rem;">Henüz döküman yüklenmedi.</p>
    <?php endif; } ?>
  </div>
</div>

<script>
(function() {
  const CSRF = <?= json_encode($token) ?>;

  document.querySelectorAll('[data-doc-upload]').forEach(function(input) {
    input.addEventListener('change', function() {
      const file    = this.files[0];
      if (!file) return;
      const key     = this.dataset.fieldKey;
      const statusEl = document.getElementById('doc-status-' + key);
      const currentEl = document.getElementById('doc-current-' + key);

      statusEl.textContent = 'Yükleniyor…';
      statusEl.style.color = 'var(--text2)';

      const fd = new FormData();
      fd.append('csrf_token', CSRF);
      fd.append('files[]', file);

      fetch('upload_doc.php', { method: 'POST', body: fd })
        .then(r => r.text())
        .then(text => {
          if (!text || !text.trim()) throw new Error('Sunucu boş yanıt döndürdü');
          let data;
          try { data = JSON.parse(text); } catch(e) { throw new Error('Sunucu yanıtı geçersiz: ' + text.substring(0, 80)); }

          if (data.error) throw new Error(data.error);

          const res = data.results?.[0];
          if (!res || res.error) {
            statusEl.textContent = '✗ ' + (res?.error || 'Bilinmeyen hata');
            statusEl.style.color = '#ef4444';
            return;
          }
          statusEl.textContent = '✓ Yüklendi';
          statusEl.style.color = '#22c55e';

          const ext   = res.name.split('.').pop().toUpperCase();
          const badge = ext === 'PDF' ? '🔴 PDF' : '🔵 ' + ext;
          currentEl.innerHTML =
            '<span style="font-weight:600;color:var(--accent);">' + badge + '</span>' +
            '<span style="color:var(--text1);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:160px;">' + res.name + '</span>' +
            '<a href="../' + res.path + '" target="_blank" rel="noopener" style="margin-left:auto;color:var(--accent);font-size:.75rem;">Görüntüle ↗</a>';

          const items = JSON.stringify([{
            page: 'basvuru-sartlari',
            section: 'forms',
            key: key,
            lang: 'both',
            value: res.path
          }]);

          const fd2 = new FormData();
          fd2.append('csrf_token', CSRF);
          fd2.append('action', 'save_content');
          fd2.append('items', items);

          return fetch('api2.php', { method: 'POST', body: fd2 })
            .then(r => r.json())
            .then(d => {
              if (d && d.ok) {
                showDocToast('Dosya yüklendi ve kaydedildi ✓', 'success');
              } else {
                showDocToast('Dosya yüklendi ancak kaydedilemedi: ' + (d?.error || 'Bilinmeyen hata'), 'error');
              }
            });
        })
        .catch(err => {
          statusEl.textContent = '✗ ' + err.message;
          statusEl.style.color = '#ef4444';
        });
    });
  });

  document.querySelectorAll('.doc-delete-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      if (!confirm('Bu dökümanı silmek istediğinizden emin misiniz?')) return;
      const name = this.dataset.name;
      const row  = this.closest('.doc-file-item');
      const fd   = new FormData();
      fd.append('csrf_token', CSRF);
      fd.append('action', 'delete_doc');
      fd.append('name', name);

      fetch('api2.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
          if (d.ok) {
            row.remove();
            showDocToast('Döküman silindi ✓', 'success');
          } else {
            showDocToast(d.error || 'Silinemedi', 'error');
          }
        });
    });
  });

  function showDocToast(msg, type) {
    const t = document.getElementById('doc-toast');
    if (!t) return;
    t.textContent = msg;
    t.style.display = 'block';
    t.style.background = type === 'success' ? 'rgba(34,197,94,.15)' : 'rgba(239,68,68,.15)';
    t.style.color      = type === 'success' ? '#22c55e' : '#ef4444';
    t.style.border     = '1px solid ' + (type === 'success' ? 'rgba(34,197,94,.3)' : 'rgba(239,68,68,.3)');
    setTimeout(function() { t.style.display = 'none'; }, 3500);
  }
})();
</script>
