<?php
require_once __DIR__ . '/config.php';
requireLogin();

header('Content-Type: text/html; charset=UTF-8');
echo '<pre style="font-family:monospace;background:#0a1628;color:#e5e9f0;padding:2rem;font-size:.9rem">';
echo "=== Sayfa İçeriklerini Veritabanına Aktarma ===\n\n";

$pdo = db();
$rootDir = dirname(__DIR__);

$pages = [
    'amac-kapsam' => 'amac-kapsam.html',
    'basvuru-sartlari' => 'basvuru-sartlari.html',
    'onemli-tarihler' => 'onemli-tarihler.html',
    'kayit' => 'kayit.html',
    'degerlendirme-sureci' => 'degerlendirme-sureci.html',
    'hakem-kilavuzu' => 'hakem-kilavuzu.html',
    'sunum-metin-yayini' => 'sunum-metin-yayini.html',
    'gizlilik-bildirimi' => 'gizlilik-bildirimi.html',
    'iletisim' => 'iletisim.html',
];

function extractSections($html) {
    $sections = [];
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

    $prose = null;
    $divs = $dom->getElementsByTagName('div');
    foreach ($divs as $d) {
        if ($d->getAttribute('class') && strpos($d->getAttribute('class'), 'prose') !== false) {
            $prose = $d;
            break;
        }
    }
    if (!$prose) return $sections;

    $currentSection = null;
    $currentTitleTr = '';
    $currentTitleEn = '';
    $contentTr = '';
    $contentEn = '';

    foreach ($prose->childNodes as $node) {
        if ($node->nodeType !== XML_ELEMENT_NODE) continue;

        if ($node->nodeName === 'h2') {
            if ($currentSection !== null) {
                $sections[] = [
                    'key' => $currentSection,
                    'title_tr' => $currentTitleTr,
                    'title_en' => $currentTitleEn,
                    'content_tr' => trim($contentTr),
                    'content_en' => trim($contentEn),
                ];
            }

            $trSpan = $enSpan = '';
            foreach ($node->childNodes as $span) {
                if ($span->nodeType !== XML_ELEMENT_NODE) continue;
                $lang = $span->getAttribute('data-lang');
                if ($lang === 'tr') $trSpan = $span->textContent;
                elseif ($lang === 'en') $enSpan = $span->textContent;
            }
            if (!$trSpan && !$enSpan) $trSpan = $node->textContent;

            $currentTitleTr = trim($trSpan);
            $currentTitleEn = trim($enSpan);
            $raw = $currentTitleEn ?: $currentTitleTr;
            $raw = mb_strtolower($raw, 'UTF-8');
            $tr = ['ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u','â'=>'a','î'=>'i','û'=>'u'];
            $raw = strtr($raw, $tr);
            $currentSection = preg_replace('/[^a-z0-9]+/', '_', $raw);
            $currentSection = trim($currentSection, '_');
            $contentTr = '';
            $contentEn = '';
            continue;
        }

        $lang = $node->getAttribute('data-lang');
        $innerHtml = '';
        foreach ($node->childNodes as $child) {
            $innerHtml .= $dom->saveHTML($child);
        }
        $outerHtml = $dom->saveHTML($node);

        if ($lang === 'tr') {
            $contentTr .= $outerHtml;
        } elseif ($lang === 'en') {
            $contentEn .= $outerHtml;
        } else {
            $contentTr .= $outerHtml;
            $contentEn .= $outerHtml;
        }
    }

    if ($currentSection !== null) {
        $sections[] = [
            'key' => $currentSection,
            'title_tr' => $currentTitleTr,
            'title_en' => $currentTitleEn,
            'content_tr' => trim($contentTr),
            'content_en' => trim($contentEn),
        ];
    }

    if (empty($sections) && ($contentTr || $contentEn)) {
        $sections[] = [
            'key' => 'content',
            'title_tr' => '',
            'title_en' => '',
            'content_tr' => trim($contentTr),
            'content_en' => trim($contentEn),
        ];
    }

    return $sections;
}

$totalInserted = 0;
$totalSkipped = 0;

foreach ($pages as $pageKey => $filename) {
    $filepath = $rootDir . '/' . $filename;
    if (!file_exists($filepath)) {
        echo "⚠ $filename bulunamadı, atlanıyor.\n";
        continue;
    }

    $html = file_get_contents($filepath);
    echo "📄 $filename okunuyor...\n";

    $sections = extractSections($html);

    if (empty($sections)) {
        echo "  ⚠ Hiç section bulunamadı.\n\n";
        continue;
    }

    echo "  ✓ " . count($sections) . " section bulundu.\n";

    $checkStmt = $pdo->prepare("SELECT id FROM page_sections WHERE page=? AND section_key=?");
    $insertStmt = $pdo->prepare("INSERT INTO page_sections (page, section_key, title_tr, title_en, content_tr, content_en) VALUES (?,?,?,?,?,?)");
    $updateStmt = $pdo->prepare("UPDATE page_sections SET title_tr=?, title_en=?, content_tr=?, content_en=? WHERE page=? AND section_key=?");

    foreach ($sections as $sec) {
        $checkStmt->execute([$pageKey, $sec['key']]);
        $existing = $checkStmt->fetch();

        if ($existing) {
            $updateStmt->execute([
                $sec['title_tr'], $sec['title_en'],
                $sec['content_tr'], $sec['content_en'],
                $pageKey, $sec['key']
            ]);
            echo "  ↻ [{$sec['key']}] güncellendi: {$sec['title_tr']}\n";
            $totalSkipped++;
        } else {
            $insertStmt->execute([
                $pageKey, $sec['key'],
                $sec['title_tr'], $sec['title_en'],
                $sec['content_tr'], $sec['content_en']
            ]);
            echo "  + [{$sec['key']}] eklendi: {$sec['title_tr']}\n";
            $totalInserted++;
        }
    }
    echo "\n";
}

echo "=== Sonuç ===\n";
echo "Yeni eklenen: $totalInserted\n";
echo "Güncellenen: $totalSkipped\n";
echo "\nTamamlandı! Bu dosyayı silebilirsiniz.\n";
echo '</pre>';
