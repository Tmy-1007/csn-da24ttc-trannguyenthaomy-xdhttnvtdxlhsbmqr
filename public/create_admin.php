<?php
require_once __DIR__ . '/../config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $fullName === '' || strlen($password) < 8) {
        $message = 'Vui lòng nhập đầy đủ thông tin. Mật khẩu phải có ít nhất 8 ký tự.';
    } else {
        try {
            $check = $conn->prepare(
                "SELECT id FROM users WHERE username = :username"
            );
            $check->execute(['username' => $username]);

            if ($check->fetch()) {
                $message = 'Tên đăng nhập đã tồn tại.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO users
                    (username, email, password_hash, full_name, role_id, department_id, status)
                    VALUES
                    (:username, :email, :password_hash, :full_name, 1, NULL, 1)";

                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    'username' => $username,
                    'email' => $email !== '' ? $email : null,
                    'password_hash' => $hash,
                    'full_name' => $fullName
                ]);

                $message = 'Tạo tài khoản Admin thành công!';
            }
        } catch (PDOException $e) {
            $message = 'Không thể tạo tài khoản. Vui lòng kiểm tra dữ liệu.';
        }
    }
}
?>
<h2>Tạo tài khoản quản trị viên</h2>

<p><?= htmlspecialchars($message) ?></p>

<form method="POST">
    <p>Tên đăng nhập:</p>
    <input type="text" name="username" required>

    <p>Họ và tên:</p>
    <input type="text" name="full_name" required>

    <p>Email (không bắt buộc):</p>
    <input type="email" name="email">

    <p>Mật khẩu (ít nhất 8 ký tự):</p>
    <input type="password" name="password" required minlength="8">

    <br><br>
    <button type="submit">Tạo tài khoản Admin</button>
</form>
