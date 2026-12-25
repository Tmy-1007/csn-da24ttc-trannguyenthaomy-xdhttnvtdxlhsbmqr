<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager', 'intake_staff', 'processing_staff']);

$caseId = (int)($_GET['id'] ?? $_POST['case_id'] ?? 0);
$error = '';

$stmt = $conn->prepare("
    SELECT c.*, s.code AS status_code, s.name AS status_name
    FROM cases c
    JOIN case_statuses s ON c.status_id = s.id
    WHERE c.id = ?
");
$stmt->execute([$caseId]);
$case = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$case) {
    exit('Không tìm thấy hồ sơ.');
}

if ($case['status_code'] !== 'PROCESSING') {
    exit('Chỉ có thể yêu cầu bổ sung khi hồ sơ đang được xử lý.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestNote = trim($_POST['request_note'] ?? '');

    if ($requestNote === '') {
        $error = 'Vui lòng nhập nội dung cần bổ sung.';
    } else {
        try {
            $conn->beginTransaction();

            $actorId = (int)$_SESSION['user_id'];

            // Lấy trạng thái yêu cầu bổ sung
            $stmt = $conn->prepare("
                SELECT id FROM case_statuses
                WHERE code = 'SUPPLEMENT_REQUIRED'
                  AND status = 1
            ");
            $stmt->execute();
            $newStatusId = $stmt->fetchColumn();

            if (!$newStatusId) {
                throw new Exception('Không tìm thấy trạng thái yêu cầu bổ sung.');
            }

            // Tạo yêu cầu bổ sung
            $stmt = $conn->prepare("
                INSERT INTO case_supplements (
                    case_id, requested_by, request_note, status
                )
                VALUES (?, ?, ?, 'PENDING')
            ");
            $stmt->execute([$caseId, $actorId, $requestNote]);

            // Cập nhật trạng thái hồ sơ
            $stmt = $conn->prepare("
                UPDATE cases
                SET status_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$newStatusId, $caseId]);

            // Ghi lịch sử xử lý
            $stmt = $conn->prepare("
                INSERT INTO case_history (
                    case_id, action_type,
                    from_status_id, to_status_id,
                    actor_id, actor_type, action_at, note
                )
                VALUES (?, 'SUPPLEMENT_REQUEST', ?, ?, ?, 'USER', NOW(), ?)
            ");
            $stmt->execute([
                $caseId,
                $case['status_id'],
                $newStatusId,
                $actorId,
                $requestNote
            ]);

            $conn->commit();

            header("Location: /case-detail.php?id=" . $caseId);
            exit;

        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = 'Không thể tạo yêu cầu bổ sung. Vui lòng thử lại.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/style-supplements.css">
<link rel="stylesheet" href="/assets/css/style-workflow.css">
<title>Yêu cầu bổ sung hồ sơ</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    padding: 30px;
}
.box {
    max-width: 650px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
}
textarea, button {
    width: 100%;
    padding: 12px;
    margin-top: 12px;
    box-sizing: border-box;
}
button {
    background: #2563eb;
    color: white;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
}
.error {
    color: red;
}
</style>
</head>
<body>

<div class="box">
    <h2>Yêu cầu bổ sung hồ sơ</h2>

    <p><b>Mã hồ sơ:</b>
        <?= htmlspecialchars($case['case_code']) ?>
    </p>

    <p><b>Trạng thái hiện tại:</b>
        <?= htmlspecialchars($case['status_name']) ?>
    </p>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="case_id" value="<?= $caseId ?>">

        <label><b>Nội dung cần bổ sung</b></label>

        <textarea
            name="request_note"
            rows="6"
            required
            placeholder="Nhập rõ giấy tờ hoặc thông tin cần bổ sung..."
        ></textarea>

        <button type="submit">
            Gửi yêu cầu bổ sung
        </button>
    </form>

    <p>
        <a href="/case-detail.php?id=<?= $caseId ?>">
            Quay lại hồ sơ
        </a>
    </p>
</div>

</body>
</html>
