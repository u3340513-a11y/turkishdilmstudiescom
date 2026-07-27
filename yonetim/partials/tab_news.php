<div class="panel">
  <h2 class="panel-title">Haberler & Duyurular
    <button class="btn btn-primary btn-sm ml-auto" id="addNewsBtn">+ Yeni Haber</button>
  </h2>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Görsel</th><th>Başlık TR</th><th>Tarih</th><th>Kategori</th><th>Durum</th><th>İşlem</th></tr></thead>
      <tbody id="newsTable">
      <?php $news = $pdo->query("SELECT * FROM news_items ORDER BY sort_order DESC, news_date DESC, id DESC")->fetchAll();
      foreach ($news as $n): ?>
      <tr data-id="<?= $n['id'] ?>">
        <td><?php if($n['image_path']): ?><img src="../<?= h($n['image_path']) ?>" class="thumb"><?php else: ?><div class="no-img">—</div><?php endif; ?></td>
        <td><?= h(mb_substr($n['title_tr'],0,50)) ?></td>
        <td><?= h($n['news_date']??'—') ?></td>
        <td><small><?= h($n['category_tr']) ?></small></td>
        <td><span class="badge <?= $n['is_active']?'badge--active':'badge--inactive' ?>"><?= $n['is_active']?'Aktif':'Pasif' ?></span></td>
        <td class="actions">
          <button class="btn btn-sm btn-edit" data-type="news" data-id="<?= $n['id'] ?>">Düzenle</button>
          <button class="btn btn-sm btn-danger" data-type="news-delete" data-id="<?= $n['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
