<?php
require_once __DIR__ . '/config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        try {
            $stmt = db()->prepare("SELECT id, password_hash FROM admin_users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user_id']   = $user['id'];
                $_SESSION['admin_username']  = $username;
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        } catch (PDOException $e) {
            $error = 'Veritabanı bağlantı hatası. Lütfen tekrar deneyin.';
        }
    } else {
        $error = 'Tüm alanları doldurun.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Girişi — Film Araştırmaları Sempozyumu</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:       #070d1a;
  --surface:  #0f1c35;
  --border:   #1e3a5f;
  --accent:   #4f8ef7;
  --accent2:  #7c3aed;
  --text:     #e8f0fe;
  --muted:    #6b88b5;
  --error:    #f87171;
  --radius:   14px;
}

body {
  font-family: 'Inter', system-ui, sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  position: relative;
  overflow: hidden;
}

.bg-orb {
  position: fixed;
  border-radius: 50%;
  filter: blur(80px);
  opacity: .18;
  pointer-events: none;
}
.bg-orb--1 { width: 520px; height: 520px; background: var(--accent); top: -160px; right: -160px; }
.bg-orb--2 { width: 400px; height: 400px; background: var(--accent2); bottom: -120px; left: -120px; }

.login-card {
  position: relative;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 24px;
  padding: 3rem 2.5rem;
  width: 100%;
  max-width: 420px;
  backdrop-filter: blur(16px);
  box-shadow: 0 32px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(79,142,247,.08) inset;
  animation: slideUp .4s cubic-bezier(.34,1.56,.64,1) both;
}

@keyframes slideUp {
  from { opacity: 0; transform: translateY(24px) scale(.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

.logo {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: .5rem;
  margin-bottom: 2rem;
}

.logo-icon {
  width: 56px; height: 56px;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.5rem;
  box-shadow: 0 8px 24px rgba(79,142,247,.35);
}

.logo-title { font-size: 1.1rem; font-weight: 700; color: var(--text); text-align: center; line-height: 1.3; }
.logo-sub   { font-size: .75rem; color: var(--muted); font-weight: 400; }

.form-group { margin-bottom: 1.25rem; }

label {
  display: block;
  font-size: .8rem;
  font-weight: 600;
  color: var(--muted);
  letter-spacing: .06em;
  text-transform: uppercase;
  margin-bottom: .5rem;
}

input[type="text"],
input[type="password"] {
  width: 100%;
  padding: .85rem 1.1rem;
  background: rgba(255,255,255,.04);
  border: 1.5px solid var(--border);
  border-radius: var(--radius);
  color: var(--text);
  font-size: .95rem;
  font-family: inherit;
  transition: border-color .2s, box-shadow .2s;
  outline: none;
}

input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(79,142,247,.18);
}

.btn-submit {
  width: 100%;
  padding: .95rem;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  border: none;
  border-radius: var(--radius);
  color: #fff;
  font-size: 1rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  margin-top: .5rem;
  transition: opacity .2s, transform .15s;
  box-shadow: 0 4px 20px rgba(79,142,247,.3);
}

.btn-submit:hover  { opacity: .9; }
.btn-submit:active { transform: scale(.98); }

.error-msg {
  background: rgba(248,113,113,.1);
  border: 1px solid rgba(248,113,113,.3);
  color: var(--error);
  padding: .75rem 1rem;
  border-radius: var(--radius);
  font-size: .875rem;
  margin-bottom: 1.25rem;
  text-align: center;
}

.footer-note {
  text-align: center;
  margin-top: 2rem;
  font-size: .75rem;
  color: var(--muted);
}
</style>
</head>
<body>
<div class="bg-orb bg-orb--1"></div>
<div class="bg-orb bg-orb--2"></div>

<div class="login-card">
  <div class="logo">
    <div class="logo-icon">🎬</div>
    <span class="logo-title">Film Araştırmaları Sempozyumu</span>
    <span class="logo-sub">Yönetim Paneli</span>
  </div>

  <?php if ($error): ?>
    <div class="error-msg"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="POST" autocomplete="on">
    <div class="form-group">
      <label for="username">Kullanıcı Adı</label>
      <input type="text" id="username" name="username" required autocomplete="username"
             value="<?= h($_POST['username'] ?? '') ?>" placeholder="admin">
    </div>
    <div class="form-group">
      <label for="password">Şifre</label>
      <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
    </div>
    <button type="submit" class="btn-submit">Giriş Yap →</button>
  </form>

  <p class="footer-note">turkishfilmstudies.com &copy; <?= date('Y') ?></p>
</div>
</body>
</html>
