<?php
ob_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isLoggedIn()) {
    ob_end_clean();
    echo json_encode(['error' => 'Oturum açmanız gerekiyor'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['error' => 'Yalnızca POST isteği kabul edilir'], JSON_UNESCAPED_UNICODE);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    ob_end_clean();
    echo json_encode(['error' => 'CSRF token geçersiz'], JSON_UNESCAPED_UNICODE);
    exit;
}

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

try {
    $files = $_FILES['files'] ?? null;

    if (!$files || empty($files['name'])) {
        ob_end_clean();
        echo json_encode(['results' => [], 'error' => 'Dosya gönderilmedi'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    foreach ($files['name'] as $i => $name) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            $errMap = [
                UPLOAD_ERR_INI_SIZE   => 'Dosya sunucu limitini aşıyor',
                UPLOAD_ERR_FORM_SIZE  => 'Dosya form limitini aşıyor',
                UPLOAD_ERR_PARTIAL    => 'Dosya kısmen yüklendi',
                UPLOAD_ERR_NO_FILE    => 'Dosya seçilmedi',
                UPLOAD_ERR_NO_TMP_DIR => 'Geçici dizin bulunamadı',
                UPLOAD_ERR_CANT_WRITE => 'Diske yazılamadı',
                UPLOAD_ERR_EXTENSION  => 'Uzantı yüklemeyi engelledi',
            ];
            $results[] = ['error' => $errMap[$files['error'][$i]] ?? "Yükleme hatası: {$name}"];
            continue;
        }

        $size = $files['size'][$i];
        if ($size > DOC_MAX_SIZE) {
            $results[] = ['error' => "{$name}: Dosya çok büyük (max 20MB)"];
            continue;
        }

        $tmpPath  = $files['tmp_name'][$i];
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
            $results[] = ['error' => "{$name}: Dosya taşınamadı (dizin yazma izni kontrol edin)"];
        }
    }
} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode(['error' => 'Sunucu hatası: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

ob_end_clean();
echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE);
