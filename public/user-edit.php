<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
requireLogin();
requireRole(['admin']);

require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $conn->prepare(
    "SELECT * FROM users WHERE id = :id LIMIT 1"
);
$stmt->execute(['id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    exit('Không tìm thấy tài khoản.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $roleId = (int)($_POST['role_id'] ?? 0);
    $departmentId = ($_POST['department_id'] ?? '') !== ''
        ? (int)$_POST['department_id']
        : null;
    $status = (int)($_POST['status'] ?? 0);

    if ($fullName === '' || $roleId <= 0 || !in_array($status, [0, 1], true)) {
        $error = 'Vui lòng kiểm tra lại thông tin.';
    } else {
        $sql = "UPDATE users
                SET full_name = :full_name,
                    email = :email,
                    role_id = :role_id,
                    department_id = :department_id,
                    status = :status,
                    updated_at = NOW()
                WHERE id = :id";

        $update = $conn->prepare($sql);
        $update->execute([
            'full_name' => $fullName,
            'email' => $email !== '' ? $email : null,
            'role_id' => $roleId,
            'department_id' => $departmentId,
            'status' => $status,
            'id' => $id
        ]);

        header('Location: /users.php');
        exit;
    }

    $user['full_name'] = $fullName;
    $user['email'] = $email;
    $user['role_id'] = $roleId;
    $user['department_id'] = $departmentId;
    $user['status'] = $status;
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
    <link rel="stylesheet" href="/assets/css/style-password.css">
    <title>Sửa tài khoản</title>
</head>
<body>
<div class="edit-page-card">
<h2>CHỈNH SỬA THÔNG TIN TÀI KHOẢN</h2>

<p><a href="/users.php">Quay lại danh sách tài khoản</a></p>

<?php if ($error !== ''): ?>
    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST">

    <p>
        Tên đăng nhập:<br>
        <input type="text"
               value="<?= htmlspecialchars($user['username']) ?>"
               disabled>
    </p>

    <p>
        Họ và tên:<br>
        <input type="text" name="full_name"
               value="<?= htmlspecialchars($user['full_name']) ?>"
               required>
    </p>

    <p>
        Email:<br>
        <input type="email" name="email"
               value="<?= htmlspecialchars($user['email'] ?? '') ?>">
    </p>

    <p>
        Vai trò:<br>
        <select name="role_id" required>
            <?php foreach ($roles as $role): ?>
                <option value="<?= (int)$role['id'] ?>"
                    <?= (int)$user['role_id'] === (int)$role['id'] ? 'selected' : '' ?>>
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
                <option value="<?= (int)$department['id'] ?>"
                    <?= (int)$user['department_id'] === (int)$department['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($department['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        Trạng thái:<br>
        <select name="status">
            <option value="1" <?= (int)$user['status'] === 1 ? 'selected' : '' ?>>
                Hoạt động
            </option>
            <option value="0" <?= (int)$user['status'] === 0 ? 'selected' : '' ?>>
                Đã khóa
            </option>
        </select>
    </p>

    <button type="submit">Lưu thay đổi</button>

</form>
            </div>
</body>
</html>
