<?php
require_once __DIR__ . '/config.php';
requireLogin();

header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="tr">
<head><meta charset="UTF-8"><title>İçerik Migration</title>
<style>body{font-family:monospace;background:#0a1628;color:#e5e9f0;padding:2rem;font-size:.9rem}
.ok{color:#4ade80}.err{color:#f87171}.warn{color:#fbbf24}
h2{color:#c9a961}a{color:#c9a961}</style>
</head><body>
<h2>Sayfa İçerikleri — Veritabanı Eşitleme</h2>
<pre>
<?php
$pdo = db();

$sqlFile = __DIR__ . '/import_sections.sql';
if (!file_exists($sqlFile)) {
    echo '<span class="err">HATA: import_sections.sql bulunamadı!</span>';
    exit;
}

$sql = file_get_contents($sqlFile);
$statements = array_filter(array_map('trim', explode(";\n", $sql)));

$success = 0;
$errors = 0;

foreach ($statements as $stmt) {
    if (!$stmt || str_starts_with($stmt, '--') || str_starts_with($stmt, 'SET')) continue;
    try {
        $pdo->exec($stmt);
        if (str_starts_with($stmt, 'INSERT')) {
            preg_match("/VALUES\s*\('([^']+)',\s*'([^']+)'/", $stmt, $m);
            echo '<span class="ok">✓</span> ' . ($m[1] ?? '?') . ' → ' . ($m[2] ?? '?') . "\n";
            $success++;
        } elseif (str_starts_with($stmt, 'DELETE')) {
            echo '<span class="warn">⚡ Mevcut tüm section\'lar temizlendi</span>' . "\n\n";
        }
    } catch (Exception $e) {
        echo '<span class="err">✗ HATA: ' . htmlspecialchars($e->getMessage()) . '</span>' . "\n";
        $errors++;
    }
}

echo "\n<span class=\"ok\">Tamamlandı! $success section eklendi.</span>";
if ($errors) echo "\n<span class=\"err\">$errors hata oluştu.</span>";
echo "\n\n<strong>Bu dosyayı ve import_sections.sql dosyasını sunucudan silin!</strong>";
?>
</pre>
<p><a href="dashboard2.php?tab=page-content&page=amac-kapsam">→ Admin Paneli</a></p>
</body></html>
