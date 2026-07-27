<div class="panel">
  <h2 class="panel-title">Kurul Üyeleri
    <button class="btn btn-primary btn-sm ml-auto" id="addCommitteeBtn">+ Yeni Üye</button>
  </h2>

  <div class="tab-switcher" style="margin-bottom:1.25rem">
    <button class="tab-switch-btn active" data-filter="duzenleme">Düzenleme Kurulu</button>
    <button class="tab-switch-btn" data-filter="bilim">Bilim Kurulu</button>
    <button class="tab-switch-btn" data-filter="all">Tümü</button>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Foto</th><th>Ad</th><th>Kurul</th><th>Rol/Kurum</th><th>Başkan?</th><th>Sıra</th><th>İşlem</th></tr>
      </thead>
      <tbody id="committeeTable">
      <?php
      $members = $pdo->query("SELECT * FROM committee_members ORDER BY committee_type, is_chair DESC, sort_order, id")->fetchAll();
      foreach ($members as $m):
      ?>
      <tr data-id="<?= $m['id'] ?>" data-committee="<?= h($m['committee_type']) ?>">
        <td>
          <?php if ($m['photo_path']): ?>
            <img src="../<?= h($m['photo_path']) ?>" class="thumb">
          <?php else: ?>
            <div class="initials-thumb"><?= h($m['initials'] ?: '?') ?></div>
          <?php endif; ?>
        </td>
        <td><strong><?= h($m['name']) ?></strong></td>
        <td><span class="badge badge--<?= $m['committee_type']==='duzenleme'?'keynote':'invited' ?>"><?= $m['committee_type']==='duzenleme'?'Düzenleme':'Bilim' ?></span></td>
        <td><small><?= h(mb_substr($m['role'],0,60)) ?></small></td>
        <td><?= $m['is_chair'] ? '<span class="badge badge--active">Başkan</span>' : '—' ?></td>
        <td><?= (int)$m['sort_order'] ?></td>
        <td class="actions">
          <button class="btn btn-sm btn-edit" data-type="committee" data-id="<?= $m['id'] ?>">Düzenle</button>
          <button class="btn btn-sm btn-danger" data-type="committee-delete" data-id="<?= $m['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
