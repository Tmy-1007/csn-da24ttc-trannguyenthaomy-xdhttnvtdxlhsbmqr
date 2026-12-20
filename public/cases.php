<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
require_once __DIR__ . '/../config/database.php';

requireRole(['admin', 'manager', 'intake_staff', 'processing_staff']);

$stmt = $conn->query("
    SELECT
        c.id,
        c.case_code,
        c.received_at,
        c.due_date,
        s.full_name AS student_name,
        a.full_name AS applicant_name,
        a.phone AS applicant_phone,
        ct.name AS case_type_name,
        cs.name AS status_name,
        d.name AS department_name
    FROM cases c
    INNER JOIN students s ON c.student_id = s.id
    INNER JOIN applicants a ON s.applicant_id = a.id
    INNER JOIN case_types ct ON c.case_type_id = ct.id
    INNER JOIN case_statuses cs ON c.status_id = cs.id
    INNER JOIN departments d ON c.current_department_id = d.id
    ORDER BY c.created_at DESC
");

$cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <title>Quản lý hồ sơ nhập học</title>
</head>
<body>
<div class="cases-page-container">
<div class="container">
    <h2>QUẢN LÝ HỒ SƠ NHẬP HỌC</h2>
    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Mã hồ sơ</th>
                <th>Họ tên trẻ</th>
                <th>Phụ huynh</th>
                <th>Số điện thoại</th>
                <th>Loại hồ sơ</th>
                <th>Ngày tiếp nhận</th>
                <th>Hạn xử lý</th>
                <th>Trạng thái</th>
                <th>Phòng ban hiện tại</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($cases) > 0): ?>
            <?php foreach ($cases as $index => $case): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= htmlspecialchars($case['case_code']) ?></td>
                    <td><?= htmlspecialchars($case['student_name']) ?></td>
                    <td><?= htmlspecialchars($case['applicant_name']) ?></td>
                    <td><?= htmlspecialchars($case['applicant_phone']) ?></td>
                    <td><?= htmlspecialchars($case['case_type_name']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($case['received_at'])) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($case['due_date'])) ?></td>
                    <td><?= htmlspecialchars($case['status_name']) ?></td>
                    <td><?= htmlspecialchars($case['department_name']) ?></td>
                    <td>
                        <a class="detail"
                           href="/case-detail.php?id=<?= (int)$case['id'] ?>">
                            Chi tiết
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="11" class="empty">Chưa có hồ sơ nào.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
        </div>
</body>
</html>
