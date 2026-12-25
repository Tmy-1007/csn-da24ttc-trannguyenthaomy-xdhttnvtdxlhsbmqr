<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    exit('ID phòng ban không hợp lệ.');
}

$stmt = $conn->prepare("SELECT * FROM departments WHERE id = :id");
$stmt->execute([':id' => $id]);
$department = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$department) {
    exit('Không tìm thấy phòng ban.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $error = 'Vui lòng nhập tên phòng ban.';
    } else {
        $stmt = $conn->prepare("
            UPDATE departments
            SET name = :name, description = :description
            WHERE id = :id
        ");

        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':id' => $id
        ]);

        header('Location: /departments.php');
        exit;
    }

    $department['name'] = $name;
    $department['description'] = $description;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-department.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Chỉnh sửa phòng ban</title>
</head>
<body>
<div class="crud-admin-page departments-page">
<div class="container">
    <h2>CHỈNH SỬA PHÒNG BAN</h2>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Mã phòng ban</label>
        <input type="text"
               value="<?= htmlspecialchars($department['code']) ?>"
               disabled>

        <label>Tên phòng ban *</label>
        <input type="text" name="name" maxlength="100"
               value="<?= htmlspecialchars($department['name']) ?>"
               required>

        <label>Mô tả</label>
        <textarea name="description" maxlength="255"
                  rows="4"><?= htmlspecialchars($department['description'] ?? '') ?></textarea>

        <button type="submit">Lưu thay đổi</button>
        <a href="/departments.php" class="back">Quay lại</a>
    </form>
</div>
    </div>
</body>
</html>
