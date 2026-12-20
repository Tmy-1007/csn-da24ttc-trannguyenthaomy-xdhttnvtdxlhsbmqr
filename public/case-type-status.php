<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /case-types.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    exit('ID loại hồ sơ không hợp lệ.');
}

$stmt = $conn->prepare("
    SELECT status
    FROM case_types
    WHERE id = :id
");
$stmt->execute([':id' => $id]);
$caseType = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$caseType) {
    exit('Không tìm thấy loại hồ sơ.');
}

$newStatus = (int)$caseType['status'] === 1 ? 0 : 1;

$stmt = $conn->prepare("
    UPDATE case_types
    SET status = :status
    WHERE id = :id
");

$stmt->execute([
    ':status' => $newStatus,
    ':id' => $id
]);

header('Location: /case-types.php');
exit;
