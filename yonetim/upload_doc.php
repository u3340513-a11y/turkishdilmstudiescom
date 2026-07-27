<?php
require_once __DIR__ . '/config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

verifyCsrf();

define('DOC_UPLOAD_DIR', __DIR__ . '/../assets/docs/');
define('DOC_UPLOAD_URL', '../assets/docs/');
define('DOC_MAX_SIZE', 20 * 1024 * 1024);
define('DOC_ALLOWED_MIMES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
]);
define('DOC_ALLOWED_EXTS', ['pdf', 'doc', 'docx']);

if (!is_dir(DOC_UPLOAD_DIR)) {
    mkdir(DOC_UPLOAD_DIR, 0755, true);
}

$results = [];

foreach ($_FILES['files']['name'] ?? [] as $i => $name) {
    if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) {
        $results[] = ['error' => "Yükleme hatası: {$name}"];
        continue;
    }

    $size = $_FILES['files']['size'][$i];
    if ($size > DOC_MAX_SIZE) {
        $results[] = ['error' => "{$name}: Dosya çok büyük (max 20MB)"];
        continue;
    }

    $tmpPath  = $_FILES['files']['tmp_name'][$i];
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);

    if (!in_array($mimeType, DOC_ALLOWED_MIMES)) {
        $results[] = ['error' => "{$name}: Desteklenmeyen dosya türü. Sadece PDF, DOC, DOCX kabul edilir."];
        continue;
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, DOC_ALLOWED_EXTS)) {
        $results[] = ['error' => "{$name}: Geçersiz uzantı"];
        continue;
    }

    $safeName = preg_replace('/[^a-z0-9_\-]/i', '_', pathinfo($name, PATHINFO_FILENAME));
    $newName  = $safeName . '_' . substr(uniqid(), -6) . '.' . $ext;
    $destPath = DOC_UPLOAD_DIR . $newName;

    if (move_uploaded_file($tmpPath, $destPath)) {
        $results[] = [
            'ok'   => true,
            'name' => $newName,
            'path' => 'assets/docs/' . $newName,
            'url'  => DOC_UPLOAD_URL . $newName,
        ];
    } else {
        $results[] = ['error' => "{$name}: Dosya taşınamadı"];
    }
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE);
