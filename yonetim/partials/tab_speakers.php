<div class="panel">
  <h2 class="panel-title">Konuşmacılar
    <button class="btn btn-primary btn-sm ml-auto" id="addSpeakerBtn">+ Yeni Konuşmacı</button>
  </h2>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Foto</th><th>Ad</th><th>Rol TR</th><th>Kurum TR</th><th>Rozet</th><th>Sıra</th><th>İşlem</th></tr></thead>
      <tbody id="speakersTable">
      <?php
      $speakers = $pdo->query("SELECT * FROM speakers ORDER BY sort_order, id")->fetchAll();
      foreach ($speakers as $sp): ?>
      <tr data-id="<?= $sp['id'] ?>">
        <td><?php if($sp['photo_path']): ?><img src="../<?= h($sp['photo_path']) ?>" class="thumb"><?php else: ?><div class="initials-thumb"><?= h($sp['initials']??'?') ?></div><?php endif; ?></td>
        <td><strong><?= h($sp['name']) ?></strong></td>
        <td><small><?= h($sp['role_tr']) ?></small></td>
        <td><small><?= h(mb_substr($sp['affiliation_tr'],0,40)) ?></small></td>
        <td><span class="badge badge--<?= h($sp['badge_type']) ?>"><?= h($sp['badge_type']) ?></span></td>
        <td><?= (int)$sp['sort_order'] ?></td>
        <td class="actions">
          <button class="btn btn-sm btn-edit" data-type="speaker" data-id="<?= $sp['id'] ?>">Düzenle</button>
          <button class="btn btn-sm btn-danger" data-type="speaker-delete" data-id="<?= $sp['id'] ?>" data-csrf="<?= h($token) ?>">Sil</button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
