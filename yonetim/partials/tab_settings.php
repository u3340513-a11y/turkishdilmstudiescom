<div class="panel">
  <h2 class="panel-title">Şifre Değiştir</h2>
  <form class="content-form" id="passwordForm" style="max-width:420px" data-csrf="<?= h($token) ?>">
    <div class="field-group">
      <div class="field"><label>Mevcut Şifre</label><input type="password" name="current_password" required></div>
      <div class="field"><label>Yeni Şifre</label><input type="password" name="new_password" required minlength="8"></div>
      <div class="field"><label>Yeni Şifre (Tekrar)</label><input type="password" name="confirm_password" required></div>
    </div>
    <button type="submit" class="btn btn-primary">Şifre Değiştir</button>
  </form>
</div>
