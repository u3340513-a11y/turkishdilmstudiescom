<div class="panel">
  <h2 class="panel-title">Arşiv — Bildiri Kitapları
    <button class="btn btn-primary btn-sm ml-auto" id="addArchiveBtn">+ Yeni Kitap</button>
  </h2>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Kapak</th><th>Yıl</th><th>Başlık TR</th><th>ISBN</th><th>İndir</th><th>Durum</th><th>İşlem</th></tr>
      </thead>
      <tbody id="archiveTable">
      <?php
      $books = $pdo->query("SELECT * FROM archive_books ORDER BY year DESC, id DESC")->fetchAll();
      foreach ($books as $b):
      ?>
      <tr data-id="<?= $b['id'] ?>">
        <td>
          <?php if ($b['cover_image']): ?>
            <img src="../<?= h($b['cover_image']) ?>" class="thumb">
          <?php else: ?>
            <div class="no-img">📚</div>
          <?php endif; ?>
        </td>
        <td><strong><?= (int)$b['year'] ?></strong></td>
        <td><?= h(mb_substr($b['title_tr'],0,50)) ?></td>
        <td><?= h($b['isbn']) ?></td>
        <td><?= $b['download_url'] ? '<a href="'.h($b['download_url']).'" target="_blank" class="btn btn-sm btn-secondary">İndir</a>' : '—' ?></td>
        <td><span class="badge <?= $b['is_active']?'badge--active':'badge--inactive' ?>"><?= $b['is_active']?'Aktif':'Pasif' ?></span></td>
        <td class="actions">
          <button class="btn btn-sm btn-edit" data-type="archive" data-id="<?= $b['id'] ?>">Düzenle</button>
          <button class="btn btn-sm btn-danger" data-type="archive-delete" data-id="<?= $b['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
