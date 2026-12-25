<?php
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/style-auth.css">
    <title>Đăng nhập hệ thống</title>
</head>
<body class="login-page">
    <div class="login-wrapper">
        <div class="login-card">
            <h2>ĐĂNG NHẬP HỆ THỐNG</h2>

            <?php if ($error): ?>
                <p style="color: #b91c1c; background: #fee2e2; padding: 8px 12px; border-radius: 8px; font-size: 0.9rem;">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form action="/login.php" method="POST">
                <p>Tên đăng nhập</p>
                <input type="text" name="username" required>

                <p>Mật khẩu</p>
                <div class="password-field">
                    <input type="password" name="password" id="password" required>
                    <button type="button" onclick="togglePassword()" aria-label="Hiện hoặc ẩn mật khẩu">◡</button>
                </div>

                <p style="text-align: left; margin: 8px 0 14px;">
                    <a href="/forgot-password.php">Quên mật khẩu?</a>
                </p>

                <button type="submit">Đăng nhập</button>
            </form>
        </div>
    </div>

    <script>
    function togglePassword() {
        const password = document.getElementById('password');
        const button = document.querySelector(
            'button[onclick="togglePassword()"]'
        );

        const isHidden = password.type === 'password';

        password.type = isHidden ? 'text' : 'password';
        button.textContent = isHidden ? '👁' : '◡';
    }
    </script>
</body>
</html>
