<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
requireLogin();
requireRole(['admin']);

require_once __DIR__ . '/../config/database.php';

$sql = "SELECT
            u.id,
            u.username,
            u.email,
            u.full_name,
            r.name AS role_name,
            u.status,
            u.created_at
        FROM users u
        JOIN roles r ON u.role_id = r.id
        ORDER BY u.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-users.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Quản lý tài khoản</title>
</head>
<body>
<div class="crud-admin-page users-page">
<h2>QUẢN LÝ TÀI KHOẢN</h2>
<div style="margin: 15px 0;">
    <a href="/user-create.php"
       style="
           display: inline-block;
           padding: 10px 16px;
           background: #2563eb;
           color: white;
           text-decoration: none;
           border-radius: 6px;
           font-weight: bold;
       ">
        + Thêm tài khoản
    </a>
</div>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>ID</th>
            <th>Tên đăng nhập</th>
            <th>Họ và tên</th>
            <th>Email</th>
            <th>Vai trò</th>
            <th>Trạng thái</th>
            <th>Ngày tạo</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><?= htmlspecialchars((string)$user['id']) ?></td>
            <td><?= htmlspecialchars($user['username']) ?></td>
            <td><?= htmlspecialchars($user['full_name']) ?></td>
            <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
            <td><?= htmlspecialchars($user['role_name']) ?></td>
            <td>
                <?= (int)$user['status'] === 1 ? 'Hoạt động' : 'Đã khóa' ?>
            </td>
            <td><?= htmlspecialchars($user['created_at']) ?></td>
            <td>
                <a href="/user-edit.php?id=<?= (int)$user['id'] ?>">Sửa</a>
                <a href="/user-password.php?id=<?= (int)$user['id'] ?>">Đặt lại mật khẩu</a>

                <?php if ((int)$user['id'] !== (int)$_SESSION['user_id']): ?>
                    <form method="POST" action="/user-status.php" style="display:inline;">
                        <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                        <input type="hidden" name="status" value="<?= (int)$user['status'] === 1 ? 0 : 1 ?>">
                        <button type="submit">
                            <?= (int)$user['status'] === 1 ? 'Khóa' : 'Mở khóa' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

</body>
</html>
