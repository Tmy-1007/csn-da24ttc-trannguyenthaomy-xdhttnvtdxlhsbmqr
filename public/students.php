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
    SELECT
        s.id,
        s.full_name,
        s.date_of_birth,
        s.gender,
        s.place_of_birth,
        s.nationality,
        s.health_status,
        s.hometown,
        s.permanent_address,
        s.current_address,
        a.full_name AS applicant_name,
        a.phone AS applicant_phone
    FROM students s
    INNER JOIN applicants a ON s.applicant_id = a.id
    ORDER BY s.id DESC
");

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-students.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Quản lý thông tin trẻ</title>
</head>
<body>
<div class="crud-admin-page students-page">
<div class="container">
    <h2>DANH SÁCH THÔNG TIN TRẺ</h2>

    <a href="/student-create.php" class="add-btn">+ Thêm trẻ</a>

    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Họ tên trẻ</th>
                <th>Ngày sinh</th>
                <th>Giới tính</th>
                <th>Nơi sinh</th>
                <th>Quốc tịch</th>
                <th>Tình trạng sức khỏe</th>
                <th>Quê quán</th>
                <th>Địa chỉ thường trú</th>
                <th>Nơi ở hiện tại</th>
                <th>Phụ huynh</th>
                <th>Số điện thoại</th>
                <th>Thao tác</th>
            </tr>
        </thead>

        <tbody>
        <?php if (count($students) > 0): ?>
            <?php foreach ($students as $index => $student): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= htmlspecialchars($student['full_name']) ?></td>
                    <td><?= date('d/m/Y', strtotime($student['date_of_birth'])) ?></td>
                    <td><?= htmlspecialchars($student['gender'] ?? '') ?></td>
                    <td><?= htmlspecialchars($student['place_of_birth'] ?? '') ?></td>
                    <td><?= htmlspecialchars($student['nationality'] ?? '') ?></td>
                    <td><?= nl2br(htmlspecialchars($student['health_status'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($student['hometown'] ?? '') ?></td>
                    <td><?= htmlspecialchars($student['permanent_address'] ?? '') ?></td>
                    <td><?= htmlspecialchars($student['current_address'] ?? '') ?></td>
                    <td><?= htmlspecialchars($student['applicant_name']) ?></td>
                    <td><?= htmlspecialchars($student['applicant_phone']) ?></td>
                    <td>
                        <a class="edit"
                           href="/student-edit.php?id=<?= (int)$student['id'] ?>">
                            Chỉnh sửa
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="13" class="empty">
                    Chưa có thông tin trẻ.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
        </div>
</body>
</html>
