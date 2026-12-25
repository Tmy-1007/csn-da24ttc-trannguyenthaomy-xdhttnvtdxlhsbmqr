<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
requireLogin();
requireRole(['admin']);

require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

$stmt = $conn->prepare(
    "SELECT id, username, full_name
     FROM users
     WHERE id = :id
     LIMIT 1"
);
$stmt->execute(['id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    exit('Không tìm thấy tài khoản.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $update = $conn->prepare(
            "UPDATE users
             SET password_hash = :password_hash,
                 updated_at = NOW()
             WHERE id = :id"
        );

        $update->execute([
            'password_hash' => $passwordHash,
            'id' => $id
        ]);

        $success = 'Đổi mật khẩu thành công.';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-users.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <link rel="stylesheet" href="/assets/css/style-password.css">
    <title>Đổi mật khẩu</title>
</head>
<body>
<div class="edit-page-card">
<h2>ĐỔI MẬT KHẨU TÀI KHOẢN</h2>

<p><a href="/users.php">Quay lại danh sách tài khoản</a></p>

<p>
    Tài khoản:
    <?= htmlspecialchars($user['username']) ?>
</p>

<p>
    Họ và tên:
    <?= htmlspecialchars($user['full_name']) ?>
</p>

<?php if ($error !== ''): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <p style="color:green;">
        <?= htmlspecialchars($success) ?>
    </p>
<?php endif; ?>

<form method="POST">

    <p>
        Mật khẩu mới:<br>
        <input type="password" name="password"
               id="password" required>
        <button type="button"
        onclick="togglePassword('password', this)">◡</button>
    </p>

    <p>
        Xác nhận mật khẩu:<br>
        <input type="password" name="confirm_password"
               id="confirm_password" required>
        <button type="button"
        onclick="togglePassword('confirm_password', this)">◡</button>
    </p>

    <button type="submit">Cập nhật mật khẩu</button>

</form>
</div>
<script>
function togglePassword(id, button) {
    const password = document.getElementById(id);
    const isHidden = password.type === 'password';

    password.type = isHidden ? 'text' : 'password';
    button.textContent = isHidden ? '👁' : '◡';
}
</script>

</body>
</html>
