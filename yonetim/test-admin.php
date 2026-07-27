<?php
require_once __DIR__ . '/config.php';

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_action'])) {
    try {
        $pdo = db();

        if ($_POST['test_action'] === 'save_section') {
            $id = (int)$_POST['section_id'];
            $pdo->prepare("UPDATE page_sections SET title_tr=?, title_en=?, content_tr=?, content_en=? WHERE id=?")
                ->execute([
                    $_POST['title_tr'] ?? '',
                    $_POST['title_en'] ?? '',
                    $_POST['content_tr'] ?? '',
                    $_POST['content_en'] ?? '',
                    $id
                ]);
            $msg = "Section #$id basariyla kaydedildi!";
            $msgType = 'ok';
        }

        if ($_POST['test_action'] === 'add_section') {
            $page = $_POST['new_page'] ?? '';
            $key = $_POST['new_key'] ?? '';
            if ($page && $key) {
                $pdo->prepare("INSERT INTO page_sections (page, section_key, title_tr, title_en, content_tr, content_en) VALUES (?,?,?,?,?,?)")
                    ->execute([$page, $key, 'Yeni', 'New', '', '']);
                $msg = "Yeni section '$key' eklendi (sayfa: $page)!";
                $msgType = 'ok';
            }
        }

        if ($_POST['test_action'] === 'delete_section') {
            $id = (int)$_POST['del_id'];
            $pdo->prepare("DELETE FROM page_sections WHERE id=?")->execute([$id]);
            $msg = "Section #$id silindi!";
            $msgType = 'ok';
        }

    } catch (Exception $e) {
        $msg = 'Hata: ' . $e->getMessage();
        $msgType = 'err';
    }
}

try {
    $pdo = db();
    $dbOk = true;
    $sections = $pdo->query("SELECT * FROM page_sections ORDER BY page, id")->fetchAll();
} catch (Exception $e) {
    $dbOk = false;
    $dbErr = $e->getMessage();
    $sections = [];
}

$pages = [
    'index' => 'Ana Sayfa', 'amac-kapsam' => 'Amac / Kapsam',
    'duzenleme-kurulu' => 'Duzenleme Kurulu', 'bilim-kurulu' => 'Bilim Kurulu',
    'basvuru-sartlari' => 'Basvuru Sartlari', 'onemli-tarihler' => 'Onemli Tarihler',
    'kayit' => 'Kayit', 'degerlendirme-sureci' => 'Degerlendirme Sureci',
    'hakem-kilavuzu' => 'Hakem Kilavuzu', 'sunum-metin-yayini' => 'Sunum ve Metin Yayini',
    'gizlilik-bildirimi' => 'Gizlilik Bildirimi', 'program' => 'Program',
    'arsiv' => 'Arsiv', 'iletisim' => 'Iletisim',
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Test</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:monospace;background:#0a1628;color:#c8a96e;padding:1.5rem;max-width:1100px;margin:0 auto}
h1{color:#fff;margin-bottom:1rem;font-size:1.4rem}
h2{color:#fff;margin:1.5rem 0 .75rem;font-size:1.1rem;border-bottom:1px solid #1e3a5f;padding-bottom:.5rem}
.msg{padding:.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-weight:bold}
.msg.ok{background:#064e3b;color:#34d399;border:1px solid #10b981}
.msg.err{background:#7f1d1d;color:#fca5a5;border:1px solid #ef4444}
table{border-collapse:collapse;width:100%;margin-bottom:1rem}
th,td{border:1px solid #1e3a5f;padding:.5rem;text-align:left;font-size:.8rem}
th{background:#1e3a5f;color:#fff}
input[type=text],textarea{width:100%;padding:.4rem;background:#0f1f38;border:1px solid #1e3a5f;color:#c8a96e;border-radius:4px;font-family:monospace}
textarea{min-height:60px}
select{padding:.4rem;background:#0f1f38;border:1px solid #1e3a5f;color:#c8a96e;border-radius:4px}
button,input[type=submit]{background:#c8a96e;color:#0a1628;border:none;padding:.5rem 1.2rem;border-radius:6px;cursor:pointer;font-weight:bold;font-family:monospace}
button:hover,input[type=submit]:hover{background:#d4b87a}
.btn-del{background:#ef4444;color:#fff;padding:.3rem .6rem;font-size:.75rem}
.section-card{background:#0f1f38;border:1px solid #1e3a5f;border-radius:8px;padding:1rem;margin-bottom:1rem}
.field-row{display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:.5rem}
label{display:block;font-size:.75rem;color:#8899aa;margin-bottom:.2rem}
.status{padding:.3rem .6rem;border-radius:4px;font-size:.8rem;display:inline-block}
.status.ok{background:#064e3b;color:#34d399}
.status.err{background:#7f1d1d;color:#fca5a5}
</style>
</head>
<body>

<h1>Admin Panel - Dogrudan Test</h1>
<p style="color:#8899aa;margin-bottom:1rem">Bu sayfa JavaScript KULLANMADAN dogrudan PHP form POST ile calisir.</p>

<?php if ($msg): ?>
<div class="msg <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<h2>Sistem Durumu</h2>
<table>
<tr><th>PHP</th><td><?= PHP_VERSION ?></td></tr>
<tr><th>DB</th><td><span class="status <?= $dbOk ? 'ok' : 'err' ?>"><?= $dbOk ? 'Baglanti basarili' : 'HATA: '.htmlspecialchars($dbErr) ?></span></td></tr>
<tr><th>Config</th><td><?= realpath(__DIR__.'/config.php') ?: 'BULUNAMADI' ?></td></tr>
<tr><th>Sections</th><td><?= count($sections) ?> kayit</td></tr>
</table>

<h2>Yeni Section Ekle</h2>
<form method="post" style="display:flex;gap:.5rem;align-items:end;margin-bottom:1rem">
<input type="hidden" name="test_action" value="add_section">
<div>
<label>Sayfa</label>
<select name="new_page">
<?php foreach ($pages as $k => $v): ?>
<option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($v) ?></option>
<?php endforeach; ?>
</select>
</div>
<div>
<label>Section Key</label>
<input type="text" name="new_key" placeholder="ornek: intro" required style="width:200px">
</div>
<input type="submit" value="Ekle">
</form>

<h2>Mevcut Sections (<?= count($sections) ?>)</h2>

<?php if (empty($sections)): ?>
<p style="color:#f59e0b">Hic section bulunamadi. Yukaridaki formla ekleyebilirsin.</p>
<?php endif; ?>

<?php foreach ($sections as $sec): ?>
<form method="post" class="section-card">
<input type="hidden" name="test_action" value="save_section">
<input type="hidden" name="section_id" value="<?= (int)$sec['id'] ?>">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem">
<strong style="color:#fff">ID:<?= (int)$sec['id'] ?> | Sayfa: <?= htmlspecialchars($sec['page']) ?> | Key: <?= htmlspecialchars($sec['section_key']) ?></strong>
<div style="display:flex;gap:.5rem">
<input type="submit" value="Kaydet">
</div>
</div>
<div class="field-row">
<div><label>Baslik TR</label><input type="text" name="title_tr" value="<?= htmlspecialchars($sec['title_tr'] ?? '') ?>"></div>
<div><label>Baslik EN</label><input type="text" name="title_en" value="<?= htmlspecialchars($sec['title_en'] ?? '') ?>"></div>
</div>
<div class="field-row">
<div><label>Icerik TR</label><textarea name="content_tr"><?= htmlspecialchars($sec['content_tr'] ?? '') ?></textarea></div>
<div><label>Icerik EN</label><textarea name="content_en"><?= htmlspecialchars($sec['content_en'] ?? '') ?></textarea></div>
</div>
</form>
<?php endforeach; ?>

<?php foreach ($sections as $sec): ?>
<form method="post" style="display:inline">
<input type="hidden" name="test_action" value="delete_section">
<input type="hidden" name="del_id" value="<?= (int)$sec['id'] ?>">
</form>
<?php endforeach; ?>

<p style="margin-top:2rem;color:#ef4444;font-size:.8rem"><strong>Bu dosyayi sunucudan sil: test-admin.php</strong></p>
</body>
</html>
