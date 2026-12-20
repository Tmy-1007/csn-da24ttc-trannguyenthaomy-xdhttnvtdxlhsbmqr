<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
requireLogin();
requireRole(['admin']);

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /users.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = (int)($_POST['status'] ?? -1);

if ($id <= 0 || !in_array($status, [0, 1], true)) {
    exit('Thông tin không hợp lệ.');
}

// Không cho Admin tự khóa tài khoản đang đăng nhập.
if ($id === (int)$_SESSION['user_id']) {
    exit('Bạn không thể tự khóa tài khoản đang sử dụng.');
}

$stmt = $conn->prepare(
    "UPDATE users SET status = :status, updated_at = NOW()
     WHERE id = :id"
);

$stmt->execute([
    'status' => $status,
    'id' => $id
]);

header('Location: /users.php');
exit;
