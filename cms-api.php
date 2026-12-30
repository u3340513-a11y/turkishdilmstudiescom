<?php
require_once __DIR__ . '/yonetim/config.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$action = $_GET['action'] ?? 'all';
$page   = $_GET['page'] ?? 'index';

try {
    $pdo = db();

    if ($action === 'list_images') {
        $uploadDir = __DIR__ . '/assets/img/uploads/';
        $images = [];
        if (is_dir($uploadDir)) {
            $files = glob($uploadDir . '*.{jpg,jpeg,png,svg,webp,gif}', GLOB_BRACE) ?: [];
            foreach ($files as $f) {
                $name = basename($f);
                $images[] = [
                    'name' => $name,
                    'path' => 'assets/img/uploads/' . $name,
                    'size' => filesize($f),
                ];
            }
        }
        echo json_encode(['images' => $images], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'get_news') {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(['error' => 'ID gerekli']); exit; }
        $stmt = $pdo->prepare("SELECT * FROM news_items WHERE id=? AND is_active=1 LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) { http_response_code(404); echo json_encode(['error' => 'Haber bulunamadı']); exit; }
        echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $data = [];

    $content = $pdo->prepare("SELECT section, field_key, lang, value FROM site_content WHERE page IN (?,  'global')");
    $content->execute([$page]);
    $rows = $content->fetchAll();
    foreach ($rows as $row) {
        $data['content'][$row['section']][$row['field_key']][$row['lang']] = $row['value'];
    }

    $speakers = $pdo->query("SELECT * FROM speakers WHERE is_active=1 ORDER BY sort_order, id")->fetchAll();
    $data['speakers'] = $speakers;

    $news = $pdo->query("SELECT * FROM news_items WHERE is_active=1 ORDER BY sort_order DESC, news_date DESC, id DESC")->fetchAll();
    $data['news'] = $news;

    $dates = $pdo->query("SELECT * FROM important_dates WHERE is_active=1 ORDER BY sort_order, id")->fetchAll();
    $data['important_dates'] = $dates;

    $partners = $pdo->query("SELECT * FROM partners WHERE is_active=1 ORDER BY sort_order, id")->fetchAll();
    $data['partners'] = $partners;

    $committee = $pdo->query("SELECT * FROM committee_members WHERE is_active=1 ORDER BY sort_order, id")->fetchAll();
    $data['committee'] = $committee;

    $archive = $pdo->query("SELECT * FROM archive_books WHERE is_active=1 ORDER BY sort_order DESC, year DESC, id DESC")->fetchAll();
    $data['archive'] = $archive;

    $programDays = $pdo->query("SELECT * FROM program_days WHERE is_active=1 ORDER BY sort_order, day_date, id")->fetchAll();
    $data['program_days'] = $programDays;

    $programSessions = $pdo->query("SELECT * FROM program_sessions WHERE is_active=1 ORDER BY day_id, sort_order, start_time, id")->fetchAll();
    $data['program_sessions'] = $programSessions;

    $sectionsStmt = $pdo->prepare("SELECT * FROM page_sections WHERE page=? ORDER BY id");
    $sectionsStmt->execute([$page]);
    $data['page_sections'] = $sectionsStmt->fetchAll();

    $data['footer_about'] = $pdo->query("SELECT content_tr, content_en FROM page_sections WHERE page='index' AND section_key='footer_about' LIMIT 1")->fetch() ?: null;

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Sunucu hatası']);
}
