<?php
require_once __DIR__ . '/../config/database.php';

$token = trim($_GET['token'] ?? '');
$case = null;
$history = [];
$supplement = null;
$error = '';

if ($token === '') {
    $error = 'Vui lòng sử dụng đường dẫn tra cứu được cấp khi tiếp nhận hồ sơ.';
} elseif (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'Mã tra cứu không hợp lệ.';
} else {
    // Lấy thông tin cơ bản của hồ sơ
    $stmt = $conn->prepare("
        SELECT
            c.id,
            c.case_code,
            c.received_at,
            c.due_date,
            a.full_name AS applicant_name,
            a.phone AS applicant_phone,
            s.full_name AS student_name,
            ct.name AS case_type_name,
            cs.name AS status_name,
            cs.code AS status_code,
            d.name AS department_name
        FROM cases c
        JOIN students s ON c.student_id = s.id
        JOIN applicants a ON s.applicant_id = a.id
        JOIN case_types ct ON c.case_type_id = ct.id
        JOIN case_statuses cs ON c.status_id = cs.id
        JOIN departments d ON c.current_department_id = d.id
        WHERE c.tracking_token = ?
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $case = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$case) {
        $error = 'Không tìm thấy hồ sơ hoặc đường dẫn tra cứu không còn hợp lệ.';
    } else {
        // Lấy lịch sử có trạng thái được phép công khai
        $stmt = $conn->prepare("
            SELECT
                h.action_type,
                h.action_at,
                cs.name AS status_name
            FROM case_history h
            JOIN case_statuses cs
                ON h.to_status_id = cs.id
            WHERE h.case_id = ?
              AND cs.is_public = 1
            ORDER BY h.action_at DESC
        ");
        $stmt->execute([$case['id']]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Lấy yêu cầu bổ sung mới nhất đang chờ
        $stmt = $conn->prepare("
            SELECT id, request_note, requested_at
            FROM case_supplements
            WHERE case_id = ?
              AND status = 'PENDING'
            ORDER BY requested_at DESC
            LIMIT 1
        ");
        $stmt->execute([$case['id']]);
        $supplement = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$actionNames = [
    'INTAKE' => 'Tiếp nhận hồ sơ',
    'STATUS_CHANGE' => 'Cập nhật trạng thái',
    'ASSIGNMENT' => 'Phân công xử lý',
    'DEPARTMENT_TRANSFER' => 'Chuyển phòng ban',
    'SUPPLEMENT_REQUEST' => 'Yêu cầu bổ sung hồ sơ',
    'SUPPLEMENT_RECEIVED' => 'Tiếp nhận hồ sơ bổ sung',
    'COMPLETE' => 'Hoàn thành xử lý',
    'RETURN_RESULT' => 'Trả kết quả'
];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/css/style.css">
<title>Tra cứu hồ sơ</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    margin: 0;
    padding: 30px 15px;
    color: #263445;
}

.container {
    max-width: 850px;
    margin: auto;
}

.card {
    background: white;
    padding: 24px;
    margin-bottom: 18px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

h1, h2 {
    margin-top: 0;
}

h1 {
    color: #1d4ed8;
    text-align: center;
}

.info {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.info-item {
    padding: 12px;
    background: #f8fafc;
    border-radius: 8px;
}

.info-item small {
    display: block;
    color: #64748b;
    margin-bottom: 6px;
}

.status {
    display: inline-block;
    padding: 8px 14px;
    background: #dbeafe;
    color: #1d4ed8;
    border-radius: 20px;
    font-weight: bold;
}

.history-item {
    border-left: 3px solid #2563eb;
    padding: 5px 0 15px 16px;
    margin-left: 5px;
}

.history-item small {
    color: #64748b;
}

.notice {
    padding: 15px;
    background: #fff7ed;
    border-left: 4px solid #f59e0b;
    border-radius: 6px;
    line-height: 1.6;
}

.error {
    color: #b91c1c;
    background: #fee2e2;
    padding: 15px;
    border-radius: 8px;
}

@media (max-width: 600px) {
    .info {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>
<div class="container">

    <div class="card">
        <h1>TRA CỨU HỒ SƠ NHẬP HỌC</h1>
        <p style="text-align:center;color:#64748b">
            Theo dõi tình trạng tiếp nhận và xử lý hồ sơ
        </p>
    </div>

    <?php if ($error !== ''): ?>

        <div class="card">
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        </div>

    <?php else: ?>

        <div class="card">
            <h2>Thông tin hồ sơ</h2>

            <div class="info">
                <div class="info-item">
                    <small>Họ tên trẻ</small>
                    <strong><?= htmlspecialchars($case['student_name']) ?></strong>
                </div>

                <div class="info-item">
                    <small>Phụ huynh/người giám hộ</small>
                    <strong><?= htmlspecialchars($case['applicant_name']) ?></strong>
                </div>

                <div class="info-item">
                    <small>Số điện thoại</small>
                    <strong><?= htmlspecialchars($case['applicant_phone']) ?></strong>
                </div>

                <div class="info-item">
                    <small>Mã hồ sơ</small>
                    <strong><?= htmlspecialchars($case['case_code']) ?></strong>
                </div>

                <div class="info-item">
                    <small>Loại hồ sơ</small>
                    <strong><?= htmlspecialchars($case['case_type_name']) ?></strong>
                </div>

                <div class="info-item">
                    <small>Ngày tiếp nhận</small>
                    <strong>
                        <?= date('d/m/Y H:i', strtotime($case['received_at'])) ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Hạn xử lý dự kiến</small>
                    <strong>
                        <?= date('d/m/Y H:i', strtotime($case['due_date'])) ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Phòng ban đang xử lý</small>
                    <strong><?= htmlspecialchars($case['department_name']) ?></strong>
                </div>

                <div class="info-item">
                    <small>Trạng thái hiện tại</small>
                    <span class="status">
                        <?= htmlspecialchars($case['status_name']) ?>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($supplement): ?>
        <div class="card">
            <h2>Yêu cầu bổ sung hồ sơ</h2>

            <div class="notice">
                <strong>Nội dung cần bổ sung:</strong><br>
                <?= nl2br(htmlspecialchars($supplement['request_note'])) ?>

                <p>
                    <small>
                        Ngày yêu cầu:
                        <?= date('d/m/Y H:i', strtotime($supplement['requested_at'])) ?>
                    </small>
                </p>

                <p style="margin-top:18px;">
    <a href="/supplement-submit.php?token=<?= urlencode($token) ?>&supplement_id=<?= (int)$supplement['id'] ?>"
       style="
           display:inline-block;
           padding:12px 18px;
           background:#2563eb;
           color:white;
           text-decoration:none;
           border-radius:7px;
           font-weight:bold;
       ">
        Gửi bổ sung hồ sơ
    </a>
</p>

            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <h2>Lịch sử xử lý</h2>

            <?php if (count($history) > 0): ?>

                <?php foreach ($history as $item): ?>
                    <div class="history-item">
                        <strong>
                            <?= htmlspecialchars(
                                $actionNames[$item['action_type']]
                                ?? $item['action_type']
                            ) ?>
                        </strong>

                        <p>
                            Trạng thái:
                            <?= htmlspecialchars($item['status_name']) ?>
                        </p>

                        <small>
                            <?= date('d/m/Y H:i', strtotime($item['action_at'])) ?>
                        </small>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <p>Chưa có lịch sử xử lý được công khai.</p>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    <p style="text-align:center;color:#64748b">
        Hệ thống tiếp nhận và theo dõi xử lý hồ sơ bằng mã QR
    </p>

</div>
</body>
</html>
