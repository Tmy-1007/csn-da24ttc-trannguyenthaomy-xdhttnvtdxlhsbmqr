<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager', 'processing_staff']);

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

$allowed = [
    'NEW' => ['PROCESSING'],
    'PROCESSING' => ['SUPPLEMENT_REQUIRED', 'COMPLETED'],
    'SUPPLEMENT_REQUIRED' => ['PROCESSING'],
    'COMPLETED' => ['RESULT_RETURNED'],
    'RESULT_RETURNED' => []
];

$nextCodes = $allowed[$case['status_code']] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newCode = $_POST['status_code'] ?? '';
    $note = trim($_POST['note'] ?? '');

    if (!in_array($newCode, $nextCodes, true)) {
        $error = 'Không thể chuyển sang trạng thái được chọn.';
    } else {
        $stmt = $conn->prepare("
            SELECT id, code FROM case_statuses
            WHERE code = ? AND status = 1
        ");
        $stmt->execute([$newCode]);
        $newStatus = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$newStatus) {
            $error = 'Trạng thái không hợp lệ.';
        } else {
            try {
                $conn->beginTransaction();

                $oldStatus = $case['status_id'];
                $actorId = $_SESSION['user_id'];

                $actionType = 'STATUS_CHANGE';
                if ($newCode === 'COMPLETED') {
                    $actionType = 'COMPLETE';
                } elseif ($newCode === 'RESULT_RETURNED') {
                    $actionType = 'RETURN_RESULT';
                }

                $stmt = $conn->prepare("
                    UPDATE cases
                    SET status_id = ?,
                        completed_at = CASE
                            WHEN ? = 'COMPLETED' THEN NOW()
                            ELSE completed_at
                        END,
                        returned_at = CASE
                            WHEN ? = 'RESULT_RETURNED' THEN NOW()
                            ELSE returned_at
                        END
                    WHERE id = ?
                ");
                $stmt->execute([
                    $newStatus['id'],
                    $newCode,
                    $newCode,
                    $caseId
                ]);

                $stmt = $conn->prepare("
                    INSERT INTO case_history (
                        case_id, action_type,
                        from_status_id, to_status_id,
                        actor_id, actor_type, action_at, note
                    )
                    VALUES (?, ?, ?, ?, ?, 'USER', NOW(), ?)
                ");
                $stmt->execute([
                    $caseId,
                    $actionType,
                    $oldStatus,
                    $newStatus['id'],
                    $actorId,
                    $note !== '' ? $note : 'Cập nhật trạng thái hồ sơ'
                ]);

                $conn->commit();

                header("Location: /case-detail.php?id=" . $caseId);
                exit;
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = 'Không thể cập nhật trạng thái. Vui lòng thử lại.';
            }
        }
    }
}

$stmt = $conn->prepare("
    SELECT code, name
    FROM case_statuses
    WHERE code = ? AND status = 1
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/style-cases.css">
<link rel="stylesheet" href="/assets/css/style-workflow.css">
<title>Cập nhật trạng thái hồ sơ</title>

</head>
<body>
<div class="box">
<h2>Cập nhật trạng thái hồ sơ</h2>
<div class="case-meta-box">
<p><b>Mã hồ sơ:</b> <?= htmlspecialchars($case['case_code']) ?></p>
<p><b>Trạng thái hiện tại:</b> <?= htmlspecialchars($case['status_name']) ?></p>
</div>
<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<?php if (count($nextCodes) > 0): ?>
<form method="POST">
<input type="hidden" name="case_id" value="<?= $caseId ?>">

<label>Chọn trạng thái mới</label>
<select name="status_code" required>
<option value="">-- Chọn trạng thái --</option>
<?php foreach ($nextCodes as $code): ?>
<?php
$stmt->execute([$code]);
$status = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<?php if ($status): ?>
<option value="<?= htmlspecialchars($status['code']) ?>">
<?= htmlspecialchars($status['name']) ?>
</option>
<?php endif; ?>
<?php endforeach; ?>
</select>

<label>Ghi chú xử lý</label>
<textarea name="note" rows="4" placeholder="Nhập ghi chú..."></textarea>

<button type="submit">Cập nhật trạng thái</button>
</form>
<?php else: ?>
<p>Hồ sơ đã ở trạng thái cuối cùng, không thể chuyển tiếp.</p>
<?php endif; ?>

<p><a href="/case-detail.php?id=<?= $caseId ?>">Quay lại hồ sơ</a></p>
</div>
</body>
</html>
