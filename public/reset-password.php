<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$message = '';
$success = false;

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $message = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';
} else {
    $tokenHash = hash('sha256', $token);

    $stmt = $conn->prepare(
        "SELECT id, user_id
         FROM password_resets
         WHERE token_hash = :token_hash
           AND used_at IS NULL
           AND expires_at > NOW()
         LIMIT 1"
    );

    $stmt->execute(['token_hash' => $tokenHash]);
    $reset = $stmt->fetch();

    if (!$reset) {
        $message = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {
            $message = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } elseif ($password !== $confirmPassword) {
            $message = 'Mật khẩu xác nhận không khớp.';
        } else {
            try {
                $conn->beginTransaction();

                // Khóa token để tránh hai yêu cầu sử dụng cùng lúc
                $stmt = $conn->prepare(
                    "SELECT id, user_id
                     FROM password_resets
                     WHERE id = :id
                       AND used_at IS NULL
                       AND expires_at > NOW()
                     FOR UPDATE"
                );
                $stmt->execute(['id' => $reset['id']]);
                $validReset = $stmt->fetch();

                if (!$validReset) {
                    throw new RuntimeException('Token không còn hợp lệ.');
                }

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET password_hash = :password_hash,
                         updated_at = NOW()
                     WHERE id = :user_id"
                );
                $stmt->execute([
                    'password_hash' => $passwordHash,
                    'user_id' => $validReset['user_id']
                ]);

                $stmt = $conn->prepare(
                    "UPDATE password_resets
                     SET used_at = NOW()
                     WHERE user_id = :user_id
                       AND used_at IS NULL"
                );
                $stmt->execute(['user_id' => $validReset['user_id']]);

                $conn->commit();

                $success = true;
                $message = 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.';
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                error_log('Password reset error: ' . $e->getMessage());
                $message = 'Không thể đặt lại mật khẩu. Vui lòng thử lại.';
            }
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
    <title>Đặt lại mật khẩu</title>
</head>
<body class="login-page">
    <div class="login-wrapper">
        <div class="login-card">
            <h2>ĐẶT LẠI MẬT KHẨU</h2>

            <form method="POST">
                <p>Mật khẩu mới:</p>
                <div class="password-field">
                    <input type="password" name="password" id="new_password" required>
                    <button type="button" onclick="togglePass('new_password', this)" aria-label="Hiện hoặc ẩn mật khẩu">◡</button>
                </div>

                <p style="margin-top: 1rem;">Xác nhận mật khẩu mới:</p>
                <div class="password-field">
                    <input type="password" name="confirm_password" id="confirm_password" required>
                    <button type="button" onclick="togglePass('confirm_password', this)" aria-label="Hiện hoặc ẩn mật khẩu">◡</button>
                </div>

                <button type="submit" style="margin-top: 1.25rem;">Đổi mật khẩu</button>

                <p class="auth-back-link">
                    <a href="/login-form.php">Quay lại đăng nhập</a>
                </p>
            </form>
        </div>
    </div>

    <script>
    function togglePass(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.textContent = isHidden ? '👁' : '◡';
    }
    </script>
</body>
</html>
