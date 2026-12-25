<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    exit('ID loại hồ sơ không hợp lệ.');
}

$stmt = $conn->prepare("
    SELECT *
    FROM case_types
    WHERE id = :id
");
$stmt->execute([':id' => $id]);
$caseType = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$caseType) {
    exit('Không tìm thấy loại hồ sơ.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $expectedDays = filter_input(
        INPUT_POST,
        'expected_days',
        FILTER_VALIDATE_INT
    );
    $status = filter_input(
        INPUT_POST,
        'status',
        FILTER_VALIDATE_INT
    );

    if (
        $name === '' ||
        strlen($name) > 100 ||
        $expectedDays === false ||
        $expectedDays === null ||
        $expectedDays < 1 ||
        !in_array($status, [0, 1], true)
    ) {
        $error = 'Vui lòng nhập thông tin hợp lệ.';
    } else {
        $stmt = $conn->prepare("
            UPDATE case_types
            SET name = :name,
                description = :description,
                expected_days = :expected_days,
                status = :status
            WHERE id = :id
        ");

        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':expected_days' => $expectedDays,
            ':status' => $status,
            ':id' => $id
        ]);

        header('Location: /case-types.php');
        exit;
    }

    $caseType['name'] = $name;
    $caseType['description'] = $description;
    $caseType['expected_days'] = $expectedDays;
    $caseType['status'] = $status;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-case-types.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Chỉnh sửa loại hồ sơ</title>
</head>

<body>
<div class="crud-admin-page case-types-page">
<div class="container">
    <h2>CHỈNH SỬA LOẠI HỒ SƠ</h2>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Mã loại hồ sơ</label>
        <input type="text"
               value="<?= htmlspecialchars($caseType['code']) ?>"
               disabled>

        <label>Tên loại hồ sơ *</label>
        <input type="text" name="name" maxlength="100"
               value="<?= htmlspecialchars($caseType['name']) ?>"
               required>

        <label>Mô tả</label>
        <textarea name="description" maxlength="255"
                  rows="3"><?= htmlspecialchars($caseType['description'] ?? '') ?></textarea>

        <label>Thời hạn xử lý dự kiến (ngày) *</label>
        <input type="number" name="expected_days" min="1"
               value="<?= (int)$caseType['expected_days'] ?>"
               required>

        <label>Trạng thái</label>
        <select name="status">
            <option value="1"
                <?= (int)$caseType['status'] === 1 ? 'selected' : '' ?>>
                Đang hoạt động
            </option>
            <option value="0"
                <?= (int)$caseType['status'] === 0 ? 'selected' : '' ?>>
                Ngừng hoạt động
            </option>
        </select>

        <button type="submit">Lưu thay đổi</button>
        <a href="/case-types.php" class="back">Quay lại</a>
    </form>
</div>
    </div>
</body>
</html>
