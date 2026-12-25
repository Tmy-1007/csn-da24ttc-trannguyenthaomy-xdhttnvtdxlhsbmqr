<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
require_once __DIR__ . '/../config/database.php';

requireRole(['admin', 'manager', 'intake_staff', 'processing_staff']);

// Lấy danh sách yêu cầu bổ sung và thông tin hồ sơ
$stmt = $conn->query("
    SELECT
        csu.id AS supplement_id,
        csu.case_id,
        csu.request_note,
        csu.status AS supplement_status,
        csu.requested_at,
        c.case_code,
        s.full_name AS student_name,
        a.full_name AS applicant_name,
        a.phone AS applicant_phone,
        (
            SELECT COUNT(*)
            FROM case_supplement_submissions css
            WHERE css.supplement_id = csu.id
        ) AS submission_count,
        (
            SELECT COUNT(*)
            FROM case_supplement_submissions css
            INNER JOIN attachments att
                ON att.submission_id = css.id
            WHERE css.supplement_id = csu.id
        ) AS attachment_count,
        (
            SELECT MAX(css.submitted_at)
            FROM case_supplement_submissions css
            WHERE css.supplement_id = csu.id
        ) AS last_submitted_at
    FROM case_supplements csu
    INNER JOIN cases c ON c.id = csu.case_id
    INNER JOIN students s ON s.id = c.student_id
    INNER JOIN applicants a ON a.id = s.applicant_id
    ORDER BY csu.requested_at DESC
");

$supplements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/style-supplements.css">
<link rel="stylesheet" href="/assets/css/style-crud.css">
<title>Quản lý yêu cầu bổ sung</title>
</head>

<body>
<div class="crud-admin-page supplements-page">
<div class="container">

    <h2>YÊU CẦU BỔ SUNG HỒ SƠ</h2>

    <p>Tổng số yêu cầu: <strong><?= count($supplements) ?></strong></p>

    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Mã hồ sơ</th>
                <th>Họ tên trẻ</th>
                <th>Phụ huynh</th>
                <th>Số điện thoại</th>
                <th>Nội dung yêu cầu</th>
                <th>Ngày yêu cầu</th>
                <th>Trạng thái</th>
                <th>Lần gửi</th>
                <th>Số tập tin</th>
                <th>Thao tác</th>
            </tr>
        </thead>

        <tbody>
        <?php if (!empty($supplements)): ?>
            <?php foreach ($supplements as $index => $item): ?>

                <?php
                $status = $item['supplement_status'];

                if ($status === 'PENDING') {
                    $statusText = 'Chờ phụ huynh bổ sung';
                    $statusClass = 'pending';
                } elseif ($status === 'SUBMITTED') {
                    $statusText = 'Đã gửi tài liệu';
                    $statusClass = 'submitted';
                } else {
                    $statusText = $status;
                    $statusClass = 'other';
                }
                ?>

                <tr>
                    <td><?= $index + 1 ?></td>

                    <td>
                        <?= htmlspecialchars($item['case_code']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($item['student_name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($item['applicant_name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($item['applicant_phone']) ?>
                    </td>

                    <td class="note">
                        <?= htmlspecialchars($item['request_note']) ?>
                    </td>

                    <td>
                        <?= date('d/m/Y H:i', strtotime($item['requested_at'])) ?>
                    </td>

                    <td>
                        <span class="status <?= $statusClass ?>">
                            <?= htmlspecialchars($statusText) ?>
                        </span>
                    </td>

                    <td><?= (int)$item['submission_count'] ?></td>

                    <td><?= (int)$item['attachment_count'] ?></td>

                    <td>
                        <a class="detail"
                           href="/case-detail.php?id=<?= (int)$item['case_id'] ?>"
                           target="_blank">
                            Chi tiết hồ sơ
                        </a>
                    </td>
                </tr>

            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="11" class="empty">
                    Chưa có yêu cầu bổ sung nào.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
        </div>
</div>
</body>
</html>
