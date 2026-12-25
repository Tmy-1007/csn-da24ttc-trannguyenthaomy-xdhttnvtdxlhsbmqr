<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$caseId = (int)($_GET['id'] ?? $_POST['case_id'] ?? 0);
$error = '';

$stmt = $conn->prepare("
    SELECT c.*, d.name AS department_name
    FROM cases c
    JOIN departments d ON c.current_department_id = d.id
    WHERE c.id = ?
");
$stmt->execute([$caseId]);
$case = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$case) {
    exit('Không tìm thấy hồ sơ.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $departmentId = (int)($_POST['department_id'] ?? 0);
    $note = trim($_POST['note'] ?? '');

    $stmt = $conn->prepare("
        SELECT id FROM departments
        WHERE id = ? AND status = 1
    ");
    $stmt->execute([$departmentId]);

    if (!$stmt->fetchColumn()) {
        $error = 'Phòng ban được chọn không hợp lệ.';
    } elseif ($departmentId === (int)$case['current_department_id']) {
        $error = 'Hồ sơ đang thuộc phòng ban này.';
    } else {
        try {
            $conn->beginTransaction();

            $oldDepartment = $case['current_department_id'];
            $oldAssignee = $case['current_assignee_id'];
            $actorId = $_SESSION['user_id'];

            $stmt = $conn->prepare("
                UPDATE cases
                SET current_department_id = ?,
                    current_assignee_id = NULL
                WHERE id = ?
            ");
            $stmt->execute([$departmentId, $caseId]);

            $stmt = $conn->prepare("
                INSERT INTO case_history (
                    case_id, action_type,
                    from_department_id, to_department_id,
                    from_assignee_id, to_assignee_id,
                    actor_id, actor_type, action_at, note
                )
                VALUES (
                    ?, 'DEPARTMENT_TRANSFER',
                    ?, ?, ?, NULL,
                    ?, 'USER', NOW(), ?
                )
            ");
            $stmt->execute([
                $caseId,
                $oldDepartment,
                $departmentId,
                $oldAssignee,
                $actorId,
                $note !== '' ? $note : 'Chuyển hồ sơ sang phòng ban khác'
            ]);

            $conn->commit();

            header("Location: /case-detail.php?id=" . $caseId);
            exit;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = 'Không thể chuyển phòng ban. Vui lòng thử lại.';
        }
    }
}

$stmt = $conn->prepare("
    SELECT id, name
    FROM departments
    WHERE status = 1 AND id <> ?
    ORDER BY name
");
$stmt->execute([$case['current_department_id']]);
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/style-cases.css">
<link rel="stylesheet" href="assets/css/style-workflow.css">
<title>Chuyển phòng ban</title>

</head>
<body>
<div class="box">
<h2>Chuyển phòng ban xử lý</h2>
<div class="case-meta-box">
<p><b>Mã hồ sơ:</b> <?= htmlspecialchars($case['case_code']) ?></p>
<p><b>Phòng ban hiện tại:</b> <?= htmlspecialchars($case['department_name']) ?></p>
</div>
<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">
<input type="hidden" name="case_id" value="<?= $caseId ?>">

<label>Phòng ban tiếp nhận</label>
<select name="department_id" required>
<option value="">-- Chọn phòng ban --</option>
<?php foreach ($departments as $department): ?>
<option value="<?= $department['id'] ?>">
<?= htmlspecialchars($department['name']) ?>
</option>
<?php endforeach; ?>
</select>
<label>Lý do chuyển</label>
<textarea name="note" rows="4" placeholder="Nhập lý do chuyển phòng ban..."></textarea>

<button type="submit">Xác nhận chuyển</button>
</form>

<p><a href="/case-detail.php?id=<?= $caseId ?>">Quay lại hồ sơ</a></p>
</div>
</body>
</html>
