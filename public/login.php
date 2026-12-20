<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$sql = "SELECT
            u.id,
            u.username,
            u.password_hash,
            u.full_name,
            u.role_id,
            u.status,
            r.code AS role_code,
            r.name AS role_name
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.username = :username
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->execute(['username' => $username]);

$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['login_error'] = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
    header('Location: /login-form.php');
    exit;
}

if ((int)$user['status'] !== 1) {
    $_SESSION['login_error'] = 'Tài khoản hiện không hoạt động.';
    header('Location: /login-form.php');
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role_id'] = $user['role_id'];
$_SESSION['role_code'] = $user['role_code'];
$_SESSION['role_name'] = $user['role_name'];

header('Location: /index.php');
exit;
