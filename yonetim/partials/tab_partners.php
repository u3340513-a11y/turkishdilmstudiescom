<div class="panel">
  <h2 class="panel-title">Destekçiler
    <button class="btn btn-primary btn-sm ml-auto" id="addPartnerBtn">+ Yeni Destekçi</button>
  </h2>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Logo</th><th>Ad</th><th>Website</th><th>Sıra</th><th>Durum</th><th>İşlem</th></tr></thead>
      <tbody id="partnersTable">
      <?php $partners = $pdo->query("SELECT * FROM partners ORDER BY sort_order, id")->fetchAll();
      foreach ($partners as $p): ?>
      <tr data-id="<?= $p['id'] ?>">
        <td><?php if($p['logo_path']): ?><img src="../<?= h($p['logo_path']) ?>" class="thumb thumb--logo"><?php else: ?><div class="no-img">—</div><?php endif; ?></td>
        <td><strong><?= h($p['name']) ?></strong></td>
        <td><small><?= h($p['website_url']??'—') ?></small></td>
        <td><?= (int)$p['sort_order'] ?></td>
        <td><span class="badge <?= $p['is_active']?'badge--active':'badge--inactive' ?>"><?= $p['is_active']?'Aktif':'Pasif' ?></span></td>
        <td class="actions">
          <button class="btn btn-sm btn-edit" data-type="partner" data-id="<?= $p['id'] ?>">Düzenle</button>
          <button class="btn btn-sm btn-danger" data-type="partner-delete" data-id="<?= $p['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
