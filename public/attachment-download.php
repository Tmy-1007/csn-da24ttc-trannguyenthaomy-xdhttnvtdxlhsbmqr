<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
require_once __DIR__ . '/../config/database.php';

requireRole(['admin', 'manager', 'intake_staff', 'processing_staff']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit('Yêu cầu không hợp lệ.');
}

$stmt = $conn->prepare("
    SELECT
        a.original_name,
        a.stored_name,
        a.mime_type,
        a.attachment_type
    FROM attachments a
    INNER JOIN cases c ON c.id = a.case_id
    WHERE a.id = ?
      AND a.attachment_type = 'SUPPLEMENT'
    LIMIT 1
");

$stmt->execute([$id]);
$file = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$file) {
    http_response_code(404);
    exit('Không tìm thấy tập tin.');
}

$storedName = basename($file['stored_name']);

if ($storedName !== $file['stored_name']) {
    http_response_code(400);
    exit('Tên tập tin không hợp lệ.');
}

$filePath = dirname(__DIR__) . '/upload/supplements/' . $storedName;

if (!is_file($filePath)) {
    http_response_code(404);
    exit('Tập tin không tồn tại trên máy chủ.');
}

$originalName = basename($file['original_name']);

header('Content-Type: ' . $file['mime_type']);
header('Content-Length: ' . filesize($filePath));
header(
    "Content-Disposition: attachment; filename*=UTF-8''"
    . rawurlencode($originalName)
);
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;