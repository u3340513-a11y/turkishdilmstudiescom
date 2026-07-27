<div class="panel">
  <h2 class="panel-title">Görsel Yönetimi</h2>

  <div class="drop-zone large-drop" id="globalDropZone">
    <div class="drop-zone-inner">
      <div class="drop-icon">📤</div>
      <p><strong>Görselleri buraya sürükleyip bırakın</strong></p>
      <p style="margin:.25rem 0">veya</p>
      <label class="btn btn-secondary" style="cursor:pointer">
        Dosya Seç
        <input type="file" id="globalFileInput" accept="image/*" multiple style="display:none">
      </label>
      <small style="display:block;margin-top:.75rem;color:var(--text3)">JPG, PNG, SVG, WebP, GIF · max 5MB/dosya · Çoklu seçim desteklenir</small>
    </div>
  </div>

  <div id="globalUploadProgress" style="display:none;margin-top:1rem">
    <div class="progress-bar-wrap">
      <div class="progress-bar-fill" id="progressFill"></div>
    </div>
    <p id="progressText" style="font-size:.8rem;color:var(--text2);margin-top:.4rem;text-align:center"></p>
  </div>

  <div id="globalUploadPreview" class="upload-preview" style="margin-top:1rem"></div>
</div>

<div class="panel">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem">
    <h2 class="panel-title" style="margin:0">Yüklenen Görseller</h2>
    <input type="search" id="imageSearch" placeholder="Görsel ara…" style="max-width:220px">
  </div>
  <div class="images-grid" id="imagesGrid">
    <?php
    $uploadDir = __DIR__ . '/../../assets/img/uploads/';
    if (is_dir($uploadDir)) {
        $files = glob($uploadDir . '*.{jpg,jpeg,png,svg,webp,gif}', GLOB_BRACE) ?: [];
        usort($files, fn($a,$b) => filemtime($b) - filemtime($a));
        foreach ($files as $file):
          $name = basename($file);
          $size = round(filesize($file)/1024, 1);
    ?>
    <div class="image-item" data-name="<?= h(strtolower($name)) ?>">
      <div class="image-item-preview">
        <img src="../assets/img/uploads/<?= h($name) ?>" alt="<?= h($name) ?>" loading="lazy">
        <div class="image-item-overlay">
          <button class="img-copy-btn" data-path="assets/img/uploads/<?= h($name) ?>" title="Yolu kopyala">📋</button>
          <button class="img-preview-btn" data-url="../assets/img/uploads/<?= h($name) ?>" title="Büyüt">🔍</button>
        </div>
      </div>
      <div class="image-item-info">
        <span class="image-item-name" title="<?= h($name) ?>"><?= h($name) ?></span>
        <span class="image-item-size"><?= $size ?> KB</span>
        <button class="btn btn-sm btn-danger img-delete-btn" data-name="<?= h($name) ?>" data-csrf="<?= h($token) ?>">Sil</button>
      </div>
    </div>
    <?php endforeach; } ?>
  </div>
</div>

<div id="imagePreviewModal" class="image-preview-modal" style="display:none">
  <div class="image-preview-backdrop" id="closeImgPreview"></div>
  <div class="image-preview-box">
    <button class="modal-close" id="closeImgPreview2">×</button>
    <img id="previewModalImg" src="" alt="">
    <p id="previewModalName" style="color:var(--text2);font-size:.8rem;margin-top:.5rem;text-align:center"></p>
  </div>
</div>
