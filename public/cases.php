<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
require_once __DIR__ . '/../config/database.php';

requireRole(['admin', 'manager', 'intake_staff', 'processing_staff']);

// Kiểm tra người dùng có đang xem danh sách hồ sơ quá hạn không
$showOverdue = isset($_GET['overdue']) && $_GET['overdue'] === '1';

// Xác định trang chủ theo vai trò đăng nhập
$roleCode = $_SESSION['role_code'] ?? '';

$dashboardUrl = in_array($roleCode, ['admin', 'manager'], true)
    ? '/admin-dashboard.php'
    : '/staff-dashboard.php';

// Truy vấn danh sách hồ sơ
$sql = "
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
        cs.is_final,
        d.name AS department_name,
        (c.due_date < NOW() AND cs.is_final = 0) AS is_overdue
    FROM cases c
    INNER JOIN students s ON c.student_id = s.id
    INNER JOIN applicants a ON s.applicant_id = a.id
    INNER JOIN case_types ct ON c.case_type_id = ct.id
    INNER JOIN case_statuses cs ON c.status_id = cs.id
    INNER JOIN departments d ON c.current_department_id = d.id
";

if ($showOverdue) {
    $sql .= "
        WHERE c.due_date < NOW()
          AND cs.is_final = 0
    ";
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $conn->query($sql);
$cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-cases.css">
    <title>Quản lý hồ sơ nhập học</title>
</head>
<body>
<div class="cases-page-container">
<div class="container">
    <?php if ($showOverdue): ?>
    <h2>DANH SÁCH HỒ SƠ QUÁ HẠN</h2>

    <p class="overdue-notice">
        Danh sách các hồ sơ đã quá hạn xử lý và chưa ở trạng thái kết thúc.
    </p>

    <div class="overdue-actions">
    <a href="/cases.php" class="back-to-all">
        Xem tất cả hồ sơ
    </a>

    <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="back-to-all">
        Quay lại trang chủ
    </a>
    </div>
    <?php else: ?>
    <h2>QUẢN LÝ HỒ SƠ NHẬP HỌC</h2>
    <?php endif; ?>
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
                <tr class="<?= (int)$case['is_overdue'] === 1 ? 'case-overdue' : '' ?>">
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
                <td colspan="11" class="empty">
                    <?= $showOverdue
                    ? 'Hiện không có hồ sơ quá hạn.'
                    : 'Chưa có hồ sơ nào.' ?>
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
        </div>
</body>
</html>
