<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/services/mailer.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    // Thông báo chung, không tiết lộ email có tồn tại hay không
    $message = 'Nếu email tồn tại trong hệ thống, hướng dẫn đặt lại mật khẩu sẽ được gửi đến email đó.';

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $conn->prepare(
            "SELECT id, email
             FROM users
             WHERE email = :email
               AND status = 1
             LIMIT 1"
        );

        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            // Vô hiệu hóa các token cũ chưa sử dụng
            $stmt = $conn->prepare(
                "UPDATE password_resets
                 SET used_at = NOW()
                 WHERE user_id = :user_id
                   AND used_at IS NULL"
            );
            $stmt->execute(['user_id' => $user['id']]);

            // Tạo token ngẫu nhiên và chỉ lưu mã băm
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            $stmt = $conn->prepare(
                "INSERT INTO password_resets
                    (user_id, token_hash, expires_at)
                 VALUES
                    (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
            );

            $stmt->execute([
                'user_id' => $user['id'],
                'token_hash' => $tokenHash
            ]);

            $baseUrl = rtrim(getenv('APP_BASE_URL'), '/');
            $resetLink = $baseUrl . '/reset-password.php?token=' . urlencode($token);

            // Nếu gửi email thất bại, ghi nhận trong log máy chủ
            sendPasswordResetEmail($user['email'], $resetLink);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/style-auth.css">
    <title>Quên mật khẩu</title>
</head>
<body class="login-page">
    <div class="login-wrapper">
        <div class="login-card">
            <h2>QUÊN MẬT KHẨU</h2>

            <form method="POST">
                <p>Nhập email đã đăng ký trong hệ thống:</p>
                <input type="email" name="email" required>

                <button type="submit">Gửi yêu cầu</button>

                <p class="auth-back-link">
                    <a href="/login-form.php">Quay lại đăng nhập</a>
                </p>
            </form>
        </div>
    </div>
</body>
</html>

