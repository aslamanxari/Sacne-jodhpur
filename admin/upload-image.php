<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';

header('Content-Type: application/json; charset=utf-8');
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Session expired. Please log in again.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!hash_equals(Auth::csrfToken(), (string)$token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Session expired. Please refresh the page.']);
    exit;
}

if (empty($_FILES['image']['tmp_name'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please choose a file.']);
    exit;
}

$mediaType = ($_POST['media_type'] ?? 'image') === 'doc' ? 'doc' : 'image';
$maxMb = $mediaType === 'doc' ? 15 : 8;
$folder = trim((string)($_POST['folder'] ?? 'pages'));

try {
    if ($mediaType === 'image' && ($folder === 'blog' || str_starts_with($folder, 'blog/'))) {
        $path = Uploader::uploadWebp($_FILES['image'], $folder, 10, 90);
    } else {
        $path = Uploader::upload($_FILES['image'], 'pages', $mediaType, $maxMb);
    }
    if (!$path) {
        throw new RuntimeException('Upload failed.');
    }
    echo json_encode([
        'ok'   => true,
        'path' => $path,
        'url'  => upload_url($path),
    ]);
} catch (Throwable $ex) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $ex->getMessage()]);
}
