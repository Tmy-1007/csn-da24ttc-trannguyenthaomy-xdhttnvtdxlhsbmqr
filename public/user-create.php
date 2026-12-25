<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
requireLogin();
requireRole(['admin']);

require_once __DIR__ . '/../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $roleId = (int)($_POST['role_id'] ?? 0);
    $departmentId = ($_POST['department_id'] ?? '') !== ''
        ? (int)$_POST['department_id']
        : null;

    if ($username === '' || $password === '' || $fullName === '' || $roleId <= 0) {
        $error = 'Vui lòng nhập đầy đủ các thông tin bắt buộc.';
    } else {
        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = :username LIMIT 1"
        );
        $check->execute(['username' => $username]);

        if ($check->fetch()) {
            $error = 'Tên đăng nhập đã tồn tại.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users
                    (username, email, password_hash, full_name,
                     role_id, department_id, status, created_at, updated_at)
                    VALUES
                    (:username, :email, :password_hash, :full_name,
                     :role_id, :department_id, 1, NOW(), NOW())";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'username' => $username,
                'email' => $email !== '' ? $email : null,
                'password_hash' => $passwordHash,
                'full_name' => $fullName,
                'role_id' => $roleId,
                'department_id' => $departmentId
            ]);

            header('Location: /users.php');
            exit;
        }
    }
}

$roles = $conn->query(
    "SELECT id, name FROM roles WHERE status = 1 ORDER BY id"
)->fetchAll();

$departments = $conn->query(
    "SELECT id, name FROM departments WHERE status = 1 ORDER BY id"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-users.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Thêm tài khoản</title>
</head>
<body>
<div class="crud-admin-page users-page">
<h2>THÊM TÀI KHOẢN NGƯỜI DÙNG</h2>

<p><a href="/users.php">Quay lại danh sách tài khoản</a></p>

<?php if ($error !== ''): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST">

    <p>
        Tên đăng nhập:<br>
        <input type="text" name="username" required>
    </p>

    <p>
    Mật khẩu:<br>
    <input type="password" name="password" id="password" required>
    <button type="button" onclick="togglePassword()">
       ◡ 
    </button>
</p>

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

    <p>
        Họ và tên:<br>
        <input type="text" name="full_name" required>
    </p>

    <p>
        Email:<br>
        <input type="email" name="email">
    </p>

    <p>
        Vai trò:<br>
        <select name="role_id" required>
            <option value="">-- Chọn vai trò --</option>
            <?php foreach ($roles as $role): ?>
                <option value="<?= (int)$role['id'] ?>">
                    <?= htmlspecialchars($role['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        Phòng ban:<br>
        <select name="department_id">
            <option value="">-- Chưa phân phòng ban --</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= (int)$department['id'] ?>">
                    <?= htmlspecialchars($department['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <button type="submit">Tạo tài khoản</button>

</form>
            </div>
</body>
</html>
