<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
requireLogin();

require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($oldPassword, $user['password_hash'])) {
            $error = 'Mật khẩu hiện tại không chính xác.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "UPDATE users SET password_hash = :password_hash, updated_at = NOW() WHERE id = :id"
            );
            $stmt->execute(['password_hash' => $newHash, 'id' => $userId]);
            $message = 'Đổi mật khẩu thành công.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-password.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Đổi mật khẩu cá nhân</title>
</head>
<body>
<div class="change-pass-card">
    <h2>Đổi mật khẩu cá nhân</h2>
    <p class="account-info">Tài khoản: <b><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></b></p>

    <?php if ($message !== ''): ?>
        <p class="success-message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="error-message"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label for="current_password">Mật khẩu hiện tại</label>
        <div class="password-field">
            <input type="password" name="old_password" id="current_password" autocomplete="current-password" required>
            <button class="toggle-password-btn" type="button" data-password-target="current_password" aria-label="Hiện mật khẩu" aria-pressed="false">◡</button>
        </div>

        <label for="new_password">Mật khẩu mới</label>
        <div class="password-field">
            <input type="password" name="new_password" id="new_password" autocomplete="new-password" required>
            <button class="toggle-password-btn" type="button" data-password-target="new_password" aria-label="Hiện mật khẩu" aria-pressed="false">◡</button>
        </div>

        <label for="confirm_password">Xác nhận mật khẩu mới</label>
        <div class="password-field">
            <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password" required>
            <button class="toggle-password-btn" type="button" data-password-target="confirm_password" aria-label="Hiện mật khẩu" aria-pressed="false">◡</button>
        </div>

        <button type="submit">Đổi mật khẩu</button>
    </form>
</div>

<script>
// Dùng tên hàm riêng và gắn sự kiện trực tiếp, không phụ thuộc onclick inline.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-password-btn[data-password-target]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            const targetId = button.getAttribute('data-password-target');
            const passwordInput = document.getElementById(targetId);
            if (!passwordInput) return;

            const willShow = passwordInput.type === 'password';
            passwordInput.type = willShow ? 'text' : 'password';
            button.textContent = willShow ? '👁' : '◡';
            button.setAttribute('aria-label', willShow ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            button.setAttribute('aria-pressed', willShow ? 'true' : 'false');
        });
    });
});
</script>
</body>
</html>
