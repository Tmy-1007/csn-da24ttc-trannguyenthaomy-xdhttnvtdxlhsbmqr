<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

// Chỉ cho phép xử lý bằng phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /departments.php');
    exit;
}

// Kiểm tra ID phòng ban
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    exit('ID phòng ban không hợp lệ.');
}

// Lấy trạng thái hiện tại
$stmt = $conn->prepare(
    "SELECT status FROM departments WHERE id = :id"
);
$stmt->execute([':id' => $id]);

$department = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$department) {
    exit('Không tìm thấy phòng ban.');
}

// Đảo trạng thái: 1 thành 0, 0 thành 1
$newStatus = (int)$department['status'] === 1 ? 0 : 1;

$stmt = $conn->prepare(
    "UPDATE departments SET status = :status WHERE id = :id"
);

$stmt->execute([
    ':status' => $newStatus,
    ':id' => $id
]);

header('Location: /departments.php');
exit;
