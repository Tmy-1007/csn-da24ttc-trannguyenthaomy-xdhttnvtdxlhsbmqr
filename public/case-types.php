<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_case_type'])) {
    $code = trim($_POST['code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $expectedDays = (int)($_POST['expected_days'] ?? 0);

    if ($code === '' || $name === '' || $expectedDays < 1) {
        $message = 'Vui lòng nhập đầy đủ thông tin hợp lệ.';
    } else {
        $check = $conn->prepare("SELECT id FROM case_types WHERE code = ? LIMIT 1");
        $check->execute([$code]);

        if ($check->fetch()) {
            $message = 'Mã loại hồ sơ đã tồn tại.';
        } else {
            $insert = $conn->prepare("
                INSERT INTO case_types
                    (code, name, description, expected_days, status)
                VALUES (?, ?, ?, ?, 1)
            ");

            $insert->execute([
                $code,
                $name,
                $description,
                $expectedDays
            ]);

            header('Location: /case-types.php?added=1');
            exit;
        }
    }
}

if (isset($_GET['added'])) {
    $message = 'Thêm loại hồ sơ thành công.';
}

$stmt = $conn->query("
    SELECT id, code, name, description, expected_days, status
    FROM case_types
    ORDER BY id DESC
");

$caseTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-case-types.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Quản lý loại hồ sơ</title>
</head>
<body>
<div class="crud-admin-page case-types-page">
<div class="container">
    <h2>QUẢN LÝ LOẠI HỒ SƠ</h2>

    <p>Danh sách các loại hồ sơ tuyển sinh trong hệ thống.</p>

    <?php if ($message !== ''): ?>
    <p style="color: #166534; font-weight: bold;">
        <?= htmlspecialchars($message) ?>
    </p>
<?php endif; ?>

<button type="button"
    onclick="document.getElementById('addCaseTypeForm').style.display =
    document.getElementById('addCaseTypeForm').style.display === 'none' ? 'block' : 'none';">
    + Thêm loại hồ sơ
</button>

<div id="addCaseTypeForm"
     style="display:none; margin-top:15px; padding:15px; border:1px solid #ddd;">

    <h3>Thêm loại hồ sơ mới</h3>

    <form method="POST">
        <input type="hidden" name="add_case_type" value="1">

        <p>
            <label>Mã loại hồ sơ:</label><br>
            <input type="text" name="code" required>
        </p>

        <p>
            <label>Tên loại hồ sơ:</label><br>
            <input type="text" name="name" required>
        </p>

        <p>
            <label>Mô tả:</label><br>
            <textarea name="description" rows="3"></textarea>
        </p>

        <p>
            <label>Thời hạn xử lý (ngày):</label><br>
            <input type="number" name="expected_days" min="1" required>
        </p>

        <button type="submit">Lưu loại hồ sơ</button>
    </form>
</div>

    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Mã loại hồ sơ</th>
                <th>Tên loại hồ sơ</th>
                <th>Mô tả</th>
                <th>Thời hạn xử lý (ngày)</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($caseTypes) > 0): ?>
                <?php foreach ($caseTypes as $index => $type): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($type['code']) ?></td>
                        <td><?= htmlspecialchars($type['name']) ?></td>
                        <td><?= htmlspecialchars($type['description'] ?? '') ?></td>
                        <td><?= (int)$type['expected_days'] ?></td>
                        <td>
    <?php if ((int)$type['status'] === 1): ?>
        <span class="active">Đang hoạt động</span>
    <?php else: ?>
        <span class="inactive">Ngừng hoạt động</span>
    <?php endif; ?>
</td>

<td>
    <a href="/case-type-edit.php?id=<?= (int)$type['id'] ?>">
        Chỉnh sửa
    </a>

    <form method="POST" action="/case-type-status.php"
          style="display:inline;"
          onsubmit="return confirm('Bạn có chắc chắn muốn thay đổi trạng thái loại hồ sơ này?');">

        <input type="hidden" name="id"
               value="<?= (int)$type['id'] ?>">

        <?php if ((int)$type['status'] === 1): ?>
            <button type="submit">Ngừng hoạt động</button>
        <?php else: ?>
            <button type="submit">Kích hoạt lại</button>
        <?php endif; ?>
    </form>
</td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <td colspan="7">Chưa có loại hồ sơ nào.</td>
            <?php endif; ?>
        </tbody>
    </table>
</div>
            </div>
</body>
</html>
