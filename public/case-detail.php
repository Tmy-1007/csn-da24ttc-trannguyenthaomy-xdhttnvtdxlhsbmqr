<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
require_once __DIR__ . '/../config/database.php';

requireRole(['admin', 'manager', 'intake_staff', 'processing_staff']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /cases.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT
        c.*,
        s.full_name AS student_name,
        s.date_of_birth,
        s.gender,
        s.place_of_birth,
        s.nationality,
        s.health_status,
        s.hometown,
        s.permanent_address,
        s.current_address,
        a.full_name AS applicant_name,
        a.phone AS applicant_phone,
        a.email AS applicant_email,
        a.address AS applicant_address,
        ct.name AS case_type_name,
        cs.name AS status_name,
        cs.code AS status_code,
        d.name AS department_name,
        u.full_name AS assignee_name
    FROM cases c
    INNER JOIN students s ON c.student_id = s.id
    INNER JOIN applicants a ON s.applicant_id = a.id
    INNER JOIN case_types ct ON c.case_type_id = ct.id
    INNER JOIN case_statuses cs ON c.status_id = cs.id
    INNER JOIN departments d ON c.current_department_id = d.id
    LEFT JOIN users u ON c.current_assignee_id = u.id
    WHERE c.id = ?
");

$stmt->execute([$id]);
$case = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$case) {
    header('Location: /cases.php');
    exit;
}

$historyStmt = $conn->prepare("
    SELECT
        h.*,
        fs.name AS from_status_name,
        ts.name AS to_status_name,
        fd.name AS from_department_name,
        td.name AS to_department_name,
        fu.full_name AS from_assignee_name,
        tu.full_name AS to_assignee_name,
        actor.full_name AS actor_name
    FROM case_history h
    LEFT JOIN case_statuses fs ON h.from_status_id = fs.id
    LEFT JOIN case_statuses ts ON h.to_status_id = ts.id
    LEFT JOIN departments fd ON h.from_department_id = fd.id
    LEFT JOIN departments td ON h.to_department_id = td.id
    LEFT JOIN users fu ON h.from_assignee_id = fu.id
    LEFT JOIN users tu ON h.to_assignee_id = tu.id
    LEFT JOIN users actor ON h.actor_id = actor.id
    WHERE h.case_id = ?
    ORDER BY h.action_at DESC, h.id DESC
");

$historyStmt->execute([$id]);
$histories = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
// Lấy các lần phụ huynh gửi tài liệu bổ sung
$supplementStmt = $conn->prepare("
    SELECT
        css.id AS submission_id,
        css.submitted_at,
        css.submit_note,
        css.submitter_type,
        a.id AS attachment_id,
        a.original_name,
        a.size_bytes,
        a.mime_type,
        a.uploaded_at
    FROM case_supplement_submissions css
    LEFT JOIN attachments a
        ON a.submission_id = css.id
        AND a.attachment_type = 'SUPPLEMENT'
    INNER JOIN case_supplements cs
        ON cs.id = css.supplement_id
    WHERE cs.case_id = ?
    ORDER BY css.submitted_at DESC, a.id ASC
");

$supplementStmt->execute([$id]);
$supplementSubmissions = $supplementStmt->fetchAll(PDO::FETCH_ASSOC);
$printedBy = 'Chưa xác định';

if (!empty($_SESSION['user_id'])) {
    $printedByStmt = $conn->prepare(
        "SELECT full_name FROM users WHERE id = ? LIMIT 1"
    );
    $printedByStmt->execute([(int)$_SESSION['user_id']]);
    $printedBy = $printedByStmt->fetchColumn() ?: 'Chưa xác định';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-case-detail.css">
    <title>Chi tiết hồ sơ</title>
</head>
<body>
<div class="case-detail-page">
<div class="container">
    <h2>CHI TIẾT HỒ SƠ NHẬP HỌC</h2>

    <h3>A. Thông tin hồ sơ</h3>

    <div class="info-grid">
        <div class="info-item">
            <strong>Mã hồ sơ</strong>
            <?= htmlspecialchars($case['case_code']) ?>
        </div>

        <div class="info-item">
            <strong>Loại hồ sơ</strong>
            <?= htmlspecialchars($case['case_type_name']) ?>
        </div>

        <div class="info-item">
            <strong>Ngày tiếp nhận</strong>
            <?= date('d/m/Y H:i', strtotime($case['received_at'])) ?>
        </div>

        <div class="info-item">
            <strong>Hạn xử lý</strong>
            <?= date('d/m/Y H:i', strtotime($case['due_date'])) ?>
        </div>

        <div class="info-item">
            <strong>Trạng thái hiện tại</strong>
            <?= htmlspecialchars($case['status_name']) ?>
        </div>

        <div class="info-item">
            <strong>Phòng ban hiện tại</strong>
            <?= htmlspecialchars($case['department_name']) ?>
        </div>

        <div class="info-item">
            <strong>Nhân viên phụ trách</strong>
            <?= htmlspecialchars($case['assignee_name'] ?? 'Chưa phân công') ?>
        </div>

        <div class="info-item">
            <strong>Nội dung hồ sơ</strong>
            <?= nl2br(htmlspecialchars($case['content'])) ?>
        </div>
    </div>

    <h3>B. Thông tin trẻ</h3>

    <div class="info-grid">
        <div class="info-item">
            <strong>Họ và tên</strong>
            <?= htmlspecialchars($case['student_name']) ?>
        </div>

        <div class="info-item">
            <strong>Ngày sinh</strong>
            <?= date('d/m/Y', strtotime($case['date_of_birth'])) ?>
        </div>

        <div class="info-item">
            <strong>Giới tính</strong>
            <?= htmlspecialchars($case['gender'] ?? '') ?>
        </div>

        <div class="info-item">
            <strong>Nơi sinh</strong>
            <?= htmlspecialchars($case['place_of_birth'] ?? '') ?>
        </div>

        <div class="info-item">
            <strong>Quốc tịch</strong>
            <?= htmlspecialchars($case['nationality'] ?? '') ?>
        </div>

        <div class="info-item">
            <strong>Tình trạng sức khỏe</strong>
            <?= nl2br(htmlspecialchars($case['health_status'] ?? '')) ?>
        </div>

        <div class="info-item">
            <strong>Quê quán</strong>
            <?= htmlspecialchars($case['hometown'] ?? '') ?>
        </div>

        <div class="info-item">
            <strong>Địa chỉ thường trú</strong>
            <?= htmlspecialchars($case['permanent_address'] ?? '') ?>
        </div>

        <div class="info-item">
            <strong>Nơi ở hiện tại</strong>
            <?= htmlspecialchars($case['current_address'] ?? '') ?>
        </div>
    </div>

    <h3>C. Thông tin phụ huynh / Người giám hộ</h3>

    <div class="info-grid">
        <div class="info-item">
            <strong>Họ và tên</strong>
            <?= htmlspecialchars($case['applicant_name']) ?>
        </div>

        <div class="info-item">
            <strong>Số điện thoại</strong>
            <?= htmlspecialchars($case['applicant_phone']) ?>
        </div>

        <div class="info-item">
            <strong>Email</strong>
            <?= htmlspecialchars($case['applicant_email'] ?? '') ?>
        </div>

        <div class="info-item">
            <strong>Địa chỉ</strong>
            <?= htmlspecialchars($case['applicant_address'] ?? '') ?>
        </div>
    </div>

    <h3>D. Tài liệu phụ huynh đã gửi bổ sung</h3>

<?php if (!empty($supplementSubmissions)): ?>

    <?php
    $groupedSubmissions = [];

    foreach ($supplementSubmissions as $item) {
        $groupedSubmissions[$item['submission_id']][] = $item;
    }
    ?>

    <?php foreach ($groupedSubmissions as $submissionId => $items): ?>
        <div style="margin: 15px 0; padding: 15px;
                    border: 1px solid #ddd; border-radius: 8px;">

            <strong>Lần gửi bổ sung #<?= (int)$submissionId ?></strong>

            <p>
                <strong>Thời gian gửi:</strong>
                <?= date('d/m/Y H:i', strtotime($items[0]['submitted_at'])) ?>
            </p>

            <p>
                <strong>Ghi chú:</strong>
                <?= nl2br(htmlspecialchars($items[0]['submit_note'] ?? 'Không có')) ?>
            </p>

            <strong>Tập tin đính kèm:</strong>

            <?php
            $hasFile = false;
            foreach ($items as $item):
                if (empty($item['attachment_id'])) {
                    continue;
                }
                $hasFile = true;
            ?>
                <div style="margin: 10px 0; padding: 10px;
                            background: #f8f9fa; border-radius: 5px;">

                    <?= htmlspecialchars($item['original_name']) ?>

                    (<?= number_format($item['size_bytes'] / 1024, 1) ?> KB)

                    <a href="/attachment-download.php?id=<?= (int)$item['attachment_id'] ?>"
                       style="margin-left: 10px;">
                        Tải xuống
                    </a>
                </div>
            <?php endforeach; ?>

            <?php if (!$hasFile): ?>
                <p>Không có tập tin đính kèm.</p>
            <?php endif; ?>

        </div>
    <?php endforeach; ?>

<?php else: ?>
    <p class="empty">Chưa có tài liệu bổ sung được gửi.</p>
<?php endif; ?>

<h3>E. Lịch sử tiếp nhận và xử lý</h3>

<?php
$host = $_SERVER['HTTP_HOST'] ?? '';

if (
    $host === 'localhost:8000' ||
    $host === '192.168.2.14:8000'
) {
    $baseUrl = 'http://192.168.2.14:8000';
} else {
    $scheme = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https' : 'http';

    $baseUrl = $scheme . '://' . $host;
}

$trackingUrl = rtrim($baseUrl, '/') . '/track.php?token='
    . urlencode($case['tracking_token']);
?>
<div style="text-align: right; margin: 15px 0;">
    <button type="button" onclick="printAppointment()">
        In phiếu hẹn
    </button>
</div>
<div class="appointment-slip-area">
    <h2>PHIẾU HẸN TIẾP NHẬN HỒ SƠ</h2>
    <h2>CỦA TRƯỜNG MẦM NON</h2>
    <h3>ĐĂNG KÝ NHẬP HỌC CHO TRẺ</h3>

    <div class="ticket-info">
        <p><strong>Mã hồ sơ:</strong>
            <?= htmlspecialchars($case['case_code']) ?>
        </p>

        <p><strong>Loại hồ sơ:</strong>
            <?= htmlspecialchars($case['case_type_name']) ?>
        </p>

        <p><strong>Ngày tiếp nhận:</strong>
            <?= date('d/m/Y H:i', strtotime($case['received_at'])) ?>
        </p>

        <p><strong>Hạn xử lý dự kiến:</strong>
            <?= date('d/m/Y H:i', strtotime($case['due_date'])) ?>
        </p>

        <hr>

        <p><strong>Họ tên trẻ:</strong>
            <?= htmlspecialchars($case['student_name']) ?>
        </p>

        <p><strong>Ngày sinh:</strong>
            <?= date('d/m/Y', strtotime($case['date_of_birth'])) ?>
        </p>

        <hr>

        <p><strong>Phụ huynh/người giám hộ:</strong>
            <?= htmlspecialchars($case['applicant_name']) ?>
        </p>

        <p><strong>Số điện thoại:</strong>
            <?= htmlspecialchars($case['applicant_phone']) ?>
        </p>

        <hr>

        <p><strong>Người xuất phiếu:</strong>
            <?= htmlspecialchars($printedBy) ?>
        </p>
    </div>

    <div class="ticket-qr">
        <p><strong>MÃ QR TRA CỨU HỒ SƠ</strong></p>

        <img
            src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&amp;data=<?= urlencode($trackingUrl) ?>"
            alt="Mã QR tra cứu hồ sơ"
        >

        <p>Vui lòng quét mã QR để theo dõi tình trạng xử lý hồ sơ.</p>
        <p><strong>Mã tra cứu:</strong>
            <?= htmlspecialchars($case['tracking_token']) ?>
        </p>
    </div>
</div>

<div style="margin: 20px 0; padding: 15px; border: 1px solid #b8d8f5; border-radius: 8px; background: #f5faff;">
    <h3>Đường dẫn tra cứu dành cho người nộp hồ sơ</h3>

    <p>Gửi đường dẫn này cho phụ huynh để theo dõi tình trạng xử lý hồ sơ:</p>

    <input
        type="text"
        id="trackingUrl"
        value="<?= htmlspecialchars($trackingUrl) ?>"
        readonly
        style="width: 75%; padding: 10px; margin-right: 8px;"
    >

    <button
        type="button"
        id="copyTrackingUrlBtn"
        onclick="copyTrackingUrl()"
        style="padding: 10px 15px; cursor: pointer;"
    >
        Sao chép đường dẫn
    </button>

    <p style="margin-top: 12px;">
        <a href="<?= htmlspecialchars($trackingUrl) ?>" target="_blank" rel="noopener">
            Mở trang tra cứu hồ sơ
        </a>
    </p>
</div>

<div style="margin-top: 20px; text-align: center;">
    <h4>Mã QR tra cứu hồ sơ</h4>

    <img
        src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&amp;data=<?= urlencode($trackingUrl) ?>"
        alt="Mã QR tra cứu hồ sơ"
        style="width: 220px; height: 220px; border: 1px solid #ddd; padding: 8px; background: white;"
    >

    <p style="font-size: 13px; color: #666;">
        Phụ huynh quét mã QR để xem tình trạng xử lý hồ sơ.
    </p>
</div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin:20px 0;">

<?php if (in_array($_SESSION['role_code'], ['admin', 'manager'])): ?>

<a href="/case-assign.php?id=<?= (int)$case['id'] ?>">
    Phân công nhân viên
</a>

<a href="/case-transfer.php?id=<?= (int)$case['id'] ?>">
    Chuyển phòng ban
</a>

<?php endif; ?>

<?php if (in_array($_SESSION['role_code'], ['admin', 'manager', 'processing_staff'])): ?>

<a href="/case-status.php?id=<?= (int)$case['id'] ?>">
    Cập nhật trạng thái
</a>

<?php endif; ?>
<?php if (
    in_array($_SESSION['role_code'], [
        'admin', 'manager', 'intake_staff', 'processing_staff'
    ])
    && $case['status_code'] === 'PROCESSING'
): ?>

<a href="/case-supplement-create.php?id=<?= (int)$case['id'] ?>">
    Yêu cầu bổ sung hồ sơ
</a>

<?php endif; ?>

</div>

    <table>
        <thead>
            <tr>
                <th>Thời gian</th>
                <th>Thao tác</th>
                <th>Trạng thái</th>
                <th>Phòng ban</th>
                <th>Người phụ trách</th>
                <th>Người thực hiện</th>
                <th>Ghi chú</th>
            </tr>
        </thead>

        <tbody>
        <?php if (count($histories) > 0): ?>
            <?php foreach ($histories as $history): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($history['action_at'])) ?></td>

                    <td><?php
$actionNames = [
    'INTAKE' => 'Tiếp nhận hồ sơ',
    'STATUS_CHANGE' => 'Thay đổi trạng thái',
    'ASSIGNMENT' => 'Phân công nhân viên',
    'DEPARTMENT_TRANSFER' => 'Chuyển phòng ban',
    'SUPPLEMENT_REQUEST' => 'Yêu cầu bổ sung hồ sơ',
    'SUPPLEMENT_RECEIVED' => 'Tiếp nhận hồ sơ bổ sung',
    'COMPLETE' => 'Hoàn thành xử lý',
    'RETURN_RESULT' => 'Trả kết quả'
];

$actionLabel = $actionNames[$history['action_type']]
    ?? $history['action_type'];
?>

<?= htmlspecialchars($actionLabel) ?></td>

                    <td>
                        <?= htmlspecialchars($history['from_status_name'] ?? '—') ?>
                        <?php if ($history['to_status_name']): ?>
                            →
                            <?= htmlspecialchars($history['to_status_name']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($history['from_department_name'] ?? '—') ?>
                        <?php if ($history['to_department_name']): ?>
                            →
                            <?= htmlspecialchars($history['to_department_name']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($history['from_assignee_name'] ?? '—') ?>
                        <?php if ($history['to_assignee_name']): ?>
                            →
                            <?= htmlspecialchars($history['to_assignee_name']) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $history['actor_name'] ??
                            ($history['actor_type'] === 'SYSTEM' ? 'Hệ thống' : 'Phụ huynh')
                        ) ?>
                    </td>

                    <td><?= nl2br(htmlspecialchars($history['note'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" class="empty">Chưa có lịch sử xử lý.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <a href="/cases.php" class="back">Quay lại danh sách hồ sơ</a>
</div>
        </div>
<script>
async function copyTrackingUrl() {
    const input = document.getElementById('trackingUrl');
    const button = document.getElementById('copyTrackingUrlBtn');

    if (!input) {
        alert('Không tìm thấy đường dẫn tra cứu.');
        return;
    }

    const url = input.value;

    try {
        // Clipboard API hoạt động trong secure context (HTTPS hoặc localhost).
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(url);
        } else {
            throw new Error('Clipboard API không khả dụng');
        }

        alert('Đã sao chép đường dẫn tra cứu!');
    } catch (error) {
        // Cách dự phòng cho trang chạy bằng HTTP hoặc trình duyệt chặn Clipboard API.
        input.focus();
        input.select();
        input.setSelectionRange(0, input.value.length);

        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (fallbackError) {
            copied = false;
        }

        if (copied) {
            alert('Đã sao chép đường dẫn tra cứu!');
        } else {
            alert('Trình duyệt không cho phép sao chép tự động. Đường dẫn đã được chọn, bạn nhấn Ctrl + C để sao chép.');
        }
    }
}

function printAppointment() {
    const slip = document.querySelector('.appointment-slip-area');
    if (!slip) return;

    const printWin = window.open('', '_blank', 'width=800,height=900');
    printWin.document.write(`
        <!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <title>Phiếu hẹn tiếp nhận hồ sơ</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    color: #0f172a;
                    margin: 0;
                    padding: 24px;
                }
                .slip-box {
                    max-width: 640px;
                    margin: 0 auto;
                    border: 1px solid #bae6fd;
                    border-top: 4px solid #0ea5e9;
                    border-radius: 10px;
                    padding: 20px 24px;
                }
                h2 {
                    margin: 0 0 4px;
                    color: #0369a1;
                    font-size: 20px;
                    text-align: center;
                }
                h3 {
                    margin: 0 0 16px;
                    color: #0284c7;
                    font-size: 14px;
                    text-align: center;
                    font-weight: 600;
                }
                .ticket-info p {
                    margin: 6px 0;
                    font-size: 14px;
                }
                hr {
                    border: none;
                    border-top: 1px dashed #cbd5e1;
                    margin: 12px 0;
                }
                .ticket-qr {
                    text-align: center;
                    margin-top: 16px;
                }
                .ticket-qr img {
                    width: 180px;
                    height: 180px;
                }
                .ticket-qr p {
                    margin: 6px 0;
                    font-size: 13px;
                }
                @page {
                    margin: 12mm;
                }
            </style>
        </head>
        <body>
            <div class="slip-box">${slip.innerHTML}</div>
            <script>
                window.onload = function () {
                    setTimeout(function () {
                        window.print();
                        window.close();
                    }, 300);
                };
            <\/script>
        </body>
        </html>
    `);
    printWin.document.close();
}

</script>
</body>
</html>
