<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/html; charset=UTF-8');

$host = 'localhost';
$db   = 'turk1965_admn';
$user = 'turk1965_admn';
$pass = 'Zindan.11';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $pdo->exec("SET NAMES 'utf8mb4'");
} catch (Exception $e) {
    die('<b>DB HATASI:</b> ' . htmlspecialchars($e->getMessage()));
}

$root = dirname(__DIR__);

// ?debug=1 → Sadece HTML yapısini goster, veritabanina dokunma
if (!empty($_GET['debug'])) {
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>';
    echo '<pre style="background:#0a1628;color:#e5e9f0;padding:2rem;font-size:.8rem">';
    echo "Root: $root\n\n";
    foreach (['amac-kapsam','basvuru-sartlari','kayit'] as $pg) {
        $f = $root . '/' . $pg . '.html';
        echo "[$pg] exists=" . (file_exists($f) ? 'YES' : 'NO') . " size=" . (file_exists($f) ? filesize($f) : 0) . "\n";
        if (file_exists($f)) {
            $r = file_get_contents($f);
            echo "  h2 count: " . preg_match_all('/<h2\b/i', $r) . "\n";
            echo "  prose match: " . (preg_match('/<div[^>]*class=["\'][^"\']*prose[^"\']*["\'][^>]*/i', $r) ? 'YES' : 'NO') . "\n";
            echo "  data-cms-prose: " . (strpos($r, 'data-cms-prose') !== false ? 'YES' : 'NO') . "\n";
            // Show first 200 chars of prose
            if (preg_match('/<div[^>]*class=["\'][^"\']*prose[^"\']*["\'][^>]*>([\s\S]{0,300})/i', $r, $dm)) {
                echo "  prose start: " . htmlspecialchars(substr($dm[1], 0, 200)) . "\n";
            }
        }
        echo "\n";
    }
    // DB current state
    $rows = $pdo->query("SELECT page, section_key FROM page_sections ORDER BY page, id")->fetchAll(PDO::FETCH_ASSOC);
    echo "DB sections (" . count($rows) . "):\n";
    foreach ($rows as $r) echo "  {$r['page']} → {$r['section_key']}\n";
    echo '</pre></body></html>';
    exit;
}


$pages = ['amac-kapsam','basvuru-sartlari','onemli-tarihler','kayit',
          'degerlendirme-sureci','hakem-kilavuzu','sunum-metin-yayini',
          'gizlilik-bildirimi','iletisim'];

function slugify(string $s): string {
    $m = ['ç'=>'c','Ç'=>'c','ğ'=>'g','Ğ'=>'g','ı'=>'i','İ'=>'i',
          'ö'=>'o','Ö'=>'o','ş'=>'s','Ş'=>'s','ü'=>'u','Ü'=>'u',
          'â'=>'a','Â'=>'a','î'=>'i','Î'=>'i','û'=>'u','Û'=>'u'];
    $s = mb_strtolower(strtr($s, $m), 'UTF-8');
    return trim(preg_replace('/[^a-z0-9]+/', '_', $s), '_');
}

function textOf(string $html): string {
    return trim(strip_tags($html));
}

function parsePage(string $page, string $root, &$log): array {
    $file = $root . '/' . $page . '.html';
    if (!file_exists($file)) {
        $log[] = "! $page.html bulunamadi";
        return [];
    }

    $raw = file_get_contents($file);

    // Find the prose container
    if (!preg_match('/<div[^>]*class=["\'][^"\']*prose[^"\']*["\'][^>]*>([\s\S]*?)<\/div>\s*<\/div>\s*<\/section>/i', $raw, $pm)) {
        $log[] = "! $page: prose div bulunamadi";
        return [];
    }

    $prose = $pm[1];
    $log[] = "  Prose: " . strlen($prose) . " bytes";

    // Split by h2 tags
    $parts = preg_split('/(<h2\b[^>]*>[\s\S]*?<\/h2>)/i', $prose, -1,
                        PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

    $sections  = [];
    $preContent = '';
    $i = 0;

    while ($i < count($parts)) {
        $part = trim($parts[$i]);

        if (preg_match('/<h2\b[^>]*>([\s\S]*?)<\/h2>/i', $part, $hm)) {
            $titleHtml = $hm[1];

            // Extract TR/EN from spans
            $ttr = ''; $ten = '';
            if (preg_match('/<span[^>]*data-lang=["\']tr["\'][^>]*>([\s\S]*?)<\/span>/i', $titleHtml, $tm))
                $ttr = textOf($tm[1]);
            if (preg_match('/<span[^>]*data-lang=["\']en["\'][^>]*>([\s\S]*?)<\/span>/i', $titleHtml, $em))
                $ten = textOf($em[1]);
            if (!$ttr && !$ten) $ttr = textOf($titleHtml);

            $key = slugify($ten ?: $ttr);

            // Next part is body content
            $body = '';
            if (isset($parts[$i + 1]) && !preg_match('/^<h2\b/i', trim($parts[$i + 1]))) {
                $body = $parts[$i + 1];
                $i += 2;
            } else {
                $i++;
            }

            // Extract TR and EN content
            $ctr = ''; $cen = '';

            // Paragraphs with data-lang
            preg_match_all('/<p[^>]*data-lang=["\']tr["\'][^>]*>([\s\S]*?)<\/p>/i', $body, $tp);
            foreach ($tp[0] as $p) $ctr .= $p;

            preg_match_all('/<p[^>]*data-lang=["\']en["\'][^>]*>([\s\S]*?)<\/p>/i', $body, $ep);
            foreach ($ep[0] as $p) $cen .= $p;

            // Paragraphs without data-lang → both
            if (!$ctr && !$cen) {
                preg_match_all('/<p(?![^>]*data-lang)[^>]*>([\s\S]*?)<\/p>/i', $body, $ap);
                foreach ($ap[0] as $p) { $ctr .= $p; $cen .= $p; }
            }

            // Lists: li with data-lang spans
            if (!$ctr && !$cen) {
                preg_match_all('/<(ol|ul)[^>]*>([\s\S]*?)<\/\1>/i', $body, $lists);
                foreach ($lists[0] as $list) {
                    $tag = preg_match('/<ol/i', $list) ? 'ol' : 'ul';
                    preg_match_all('/<li[^>]*>([\s\S]*?)<\/li>/i', $list, $lis);
                    $tri = ''; $eni = '';
                    foreach ($lis[1] as $liC) {
                        if (preg_match('/<span[^>]*data-lang=["\']tr["\'][^>]*>([\s\S]*?)<\/span>/i', $liC, $lt))
                            $tri .= '<li>' . textOf($lt[1]) . '</li>';
                        if (preg_match('/<span[^>]*data-lang=["\']en["\'][^>]*>([\s\S]*?)<\/span>/i', $liC, $le))
                            $eni .= '<li>' . textOf($le[1]) . '</li>';
                    }
                    if (!$tri && !$eni) {
                        // No lang spans, use entire list as-is for both
                        $ctr .= $list; $cen .= $list;
                    } else {
                        if ($tri) $ctr .= "<$tag>$tri</$tag>";
                        if ($eni) $cen .= "<$tag>$eni</$tag>";
                    }
                }
            }

            $sections[] = ['key'=>$key,'ttr'=>$ttr,'ten'=>$ten,'ctr'=>trim($ctr),'cen'=>trim($cen)];
            $log[] = "  + [$key] TR:" . mb_strlen(trim($ctr)) . " EN:" . mb_strlen(trim($cen));
        } else {
            $preContent .= $part;
            $i++;
        }
    }

    // No h2 → single section
    if (empty($sections)) {
        $ctr = ''; $cen = '';
        preg_match_all('/<(?:li|p|div)[^>]*data-lang=["\']tr["\'][^>]*>([\s\S]*?)<\/(?:li|p|div)>/i', $preContent, $tm2);
        preg_match_all('/<(?:li|p|div)[^>]*data-lang=["\']en["\'][^>]*>([\s\S]*?)<\/(?:li|p|div)>/i', $preContent, $em2);
        if ($tm2[0]) $ctr = implode('', $tm2[0]);
        if ($em2[0]) $cen = implode('', $em2[0]);
        if (!$ctr && !$cen) {
            preg_match_all('/<p[^>]*>([\s\S]*?)<\/p>/i', $preContent, $ap2);
            foreach ($ap2[0] as $p) { $ctr .= $p; $cen .= $p; }
        }
        if ($ctr || $cen) {
            $sections[] = ['key'=>'content','ttr'=>'','ten'=>'','ctr'=>trim($ctr),'cen'=>trim($cen)];
            $log[] = "  + [content] (no-h2 fallback)";
        }
    }

    return $sections;
}

echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Migration</title>';
echo '<style>body{background:#0a1628;color:#e5e9f0;font-family:monospace;padding:2rem;font-size:.85rem}';
echo '.ok{color:#4ade80}.err{color:#f87171}.info{color:#93c5fd}h2{color:#c9a961}a{color:#c9a961}</style></head><body>';
echo '<h2>TFS Migration</h2><pre>';

$pdo->exec("DELETE FROM page_sections");
echo '<span class="info">Mevcut veriler silindi.</span>' . "\n\n";

$ins = $pdo->prepare(
    "INSERT INTO page_sections (page,section_key,title_tr,title_en,content_tr,content_en) VALUES (?,?,?,?,?,?)"
);

$total = 0;
foreach ($pages as $page) {
    echo "[$page]\n";
    $log = [];
    $sections = parsePage($page, $root, $log);
    foreach ($log as $l) echo $l . "\n";
    if (empty($sections)) {
        echo '<span class="err">  → Section bulunamadi!</span>' . "\n\n";
        continue;
    }
    foreach ($sections as $sec) {
        try {
            $ins->execute([$page, $sec['key'], $sec['ttr'], $sec['ten'], $sec['ctr'], $sec['cen']]);
            echo '<span class="ok">  ✓ ' . htmlspecialchars($sec['key']) . ' — ' . htmlspecialchars($sec['ttr']) . '</span>' . "\n";
            $total++;
        } catch (Exception $e) {
            echo '<span class="err">  ✗ HATA: ' . htmlspecialchars($e->getMessage()) . '</span>' . "\n";
        }
    }
    echo "\n";
}

echo '<span class="ok">Tamamlandi! ' . $total . ' section eklendi.</span>' . "\n";
echo "\n<b>Bu dosyayi sunucudan SILIN.</b>";
echo '</pre>';
echo '<p><a href="/yonetim/dashboard2.php">→ Admin Paneline Git</a></p>';
echo '</body></html>';
