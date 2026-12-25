<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_department'])) {
    $code = trim($_POST['code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($code === '' || $name === '') {
        $message = 'Vui lòng nhập mã và tên phòng ban.';
    } else {
        $check = $conn->prepare("SELECT id FROM departments WHERE code = ? LIMIT 1");
        $check->execute([$code]);

        if ($check->fetch()) {
            $message = 'Mã phòng ban đã tồn tại.';
        } else {
            $insert = $conn->prepare("
                INSERT INTO departments (code, name, description, status)
                VALUES (?, ?, ?, 1)
            ");
            $insert->execute([$code, $name, $description]);

            header('Location: /departments.php?added=1');
            exit;
        }
    }
}

if (isset($_GET['added'])) {
    $message = 'Thêm phòng ban thành công.';
}

$stmt = $conn->query("
    SELECT id, name, code, description, status, created_at
    FROM departments
    ORDER BY id ASC
");

$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-department.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Quản lý phòng ban</title>
</head>
<body>
<div class="crud-admin-page departments-page">
<div class="container">
    <h2>CÁC PHÒNG BAN TRONG HỆ THỐNG</h2>
    <?php if ($message !== ''): ?>
    <p style="color: #166534; font-weight: bold;">
        <?= htmlspecialchars($message) ?>
    </p>
<?php endif; ?>

<button type="button"
    onclick="document.getElementById('addDepartmentForm').style.display =
    document.getElementById('addDepartmentForm').style.display === 'none' ? 'block' : 'none';">
    + Thêm phòng ban
</button>

<div id="addDepartmentForm"
     style="display:none; margin-top:15px; padding:15px; border:1px solid #ddd;">

    <h3>Thêm phòng ban mới</h3>

    <form method="POST">
        <input type="hidden" name="add_department" value="1">

        <p>
            <label>Mã phòng ban:</label><br>
            <input type="text" name="code" required>
        </p>

        <p>
            <label>Tên phòng ban:</label><br>
            <input type="text" name="name" required>
        </p>

        <p>
            <label>Mô tả:</label><br>
            <textarea name="description" rows="3"></textarea>
        </p>

        <button type="submit">Lưu phòng ban</button>
    </form>
</div>

    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Mã phòng ban</th>
                <th>Tên phòng ban</th>
                <th>Mô tả</th>
                <th>Trạng thái</th>
                <th>Ngày tạo</th>
                <th>Thao tác</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($departments) > 0): ?>
                <?php foreach ($departments as $index => $department): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($department['code']) ?></td>
                        <td><?= htmlspecialchars($department['name']) ?></td>
                        <td><?= htmlspecialchars($department['description'] ?? '') ?></td>
                        <td>
                            <?php if ((int)$department['status'] === 1): ?>
                                <span class="active">Đang hoạt động</span>
                            <?php else: ?>
                                <span class="inactive">Ngừng hoạt động</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($department['created_at'] ?? '') ?></td>
                        <td>
    <a href="/department-edit.php?id=<?= (int)$department['id'] ?>">
        Chỉnh sửa
    </a>

    <form method="POST" action="/department-status.php"
          style="display:inline;"
          onsubmit="return confirm('Bạn có chắc muốn thay đổi trạng thái phòng ban này?');">

        <input type="hidden" name="id"
               value="<?= (int)$department['id'] ?>">

        <?php if ((int)$department['status'] === 1): ?>
            <button type="submit">Ngừng hoạt động</button>
        <?php else: ?>
            <button type="submit">Kích hoạt</button>
        <?php endif; ?>
    </form>
    
</td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">Chưa có phòng ban nào.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
            </div>
</body>
</html>
