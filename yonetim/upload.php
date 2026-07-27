<?php
require_once __DIR__ . '/config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

verifyCsrf();

$uploadDir = __DIR__ . '/../assets/img/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$results = [];

foreach ($_FILES['files']['name'] ?? [] as $i => $name) {
    if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) {
        $results[] = ['error' => "Yükleme hatası: {$name}"];
        continue;
    }

    $size = $_FILES['files']['size'][$i];
    if ($size > MAX_UPLOAD_SIZE) {
        $results[] = ['error' => "{$name}: Dosya çok büyük (max 5MB)"];
        continue;
    }

    $tmpPath  = $_FILES['files']['tmp_name'][$i];
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_TYPES)) {
        $results[] = ['error' => "{$name}: Desteklenmeyen dosya türü ({$mimeType})"];
        continue;
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTS)) {
        $results[] = ['error' => "{$name}: Desteklenmeyen uzantı"];
        continue;
    }

    $safeName = preg_replace('/[^a-z0-9_\-\.]/i', '_', pathinfo($name, PATHINFO_FILENAME));
    $newName  = $safeName . '_' . substr(uniqid(), -6) . '.' . $ext;
    $destPath = $uploadDir . $newName;

    if (move_uploaded_file($tmpPath, $destPath)) {
        $results[] = [
            'ok'   => true,
            'name' => $newName,
            'path' => 'assets/img/uploads/' . $newName,
            'url'  => '../assets/img/uploads/' . $newName,
        ];
    } else {
        $results[] = ['error' => "{$name}: Dosya taşınamadı"];
    }
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE);
