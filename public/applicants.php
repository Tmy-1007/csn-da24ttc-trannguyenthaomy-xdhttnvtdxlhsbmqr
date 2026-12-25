<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole([
    'admin',
    'manager',
    'intake_staff',
    'processing_staff'
]);

$stmt = $conn->query("
    SELECT id, applicant_code, full_name, phone, email,
           address, status, created_at
    FROM applicants
    ORDER BY id DESC
");

$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-applicants.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Quản lý phụ huynh</title>
</head>
<body>
<div class="crud-admin-page applicants-page">
<div class="container">
    <h2>DANH SÁCH THÔNG TIN PHỤ HUYNH / NGƯỜI GIÁM HỘ</h2>

    <div class="page-actions">

    <a class="add-button" href="/applicant-create.php">
        + Thêm phụ huynh
    </a>
    </div>

    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Mã phụ huynh</th>
                <th>Họ và tên</th>
                <th>Số điện thoại</th>
                <th>Email</th>
                <th>Địa chỉ</th>
                <th>Trạng thái</th>
                <th>Ngày tạo</th>
                <th>Thao tác</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($applicants) > 0): ?>
                <?php foreach ($applicants as $index => $applicant): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($applicant['applicant_code']) ?></td>
                        <td><?= htmlspecialchars($applicant['full_name']) ?></td>
                        <td><?= htmlspecialchars($applicant['phone']) ?></td>
                        <td><?= htmlspecialchars($applicant['email'] ?? '') ?></td>
                        <td><?= htmlspecialchars($applicant['address'] ?? '') ?></td>
                        <td>
                            <?php if ((int)$applicant['status'] === 1): ?>
                                <span class="active">Đang hoạt động</span>
                            <?php else: ?>
                                <span class="inactive">Ngừng hoạt động</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($applicant['created_at'] ?? '') ?></td>
                        <td>
                            <a href="/applicant-edit.php?id=<?= (int)$applicant['id'] ?>">
                                Chỉnh sửa
                            </a>

                            <form method="POST"
                                  action="/applicant-status.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Bạn có chắc muốn thay đổi trạng thái phụ huynh này?');">

                                <input type="hidden" name="id"
                                       value="<?= (int)$applicant['id'] ?>">

                                <?php if ((int)$applicant['status'] === 1): ?>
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
                    <td colspan="9">Chưa có phụ huynh nào.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
            </div>
</body>
</html>
