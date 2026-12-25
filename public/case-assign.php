<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$caseId = (int)($_GET['id'] ?? $_POST['case_id'] ?? 0);
$message = '';
$error = '';

$stmt = $conn->prepare("
    SELECT c.*, s.full_name AS student_name,
           d.name AS department_name,
           u.full_name AS assignee_name
    FROM cases c
    JOIN students s ON c.student_id = s.id
    JOIN departments d ON c.current_department_id = d.id
    LEFT JOIN users u ON c.current_assignee_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$caseId]);
$case = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$case) {
    exit('Không tìm thấy hồ sơ.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_POST['user_id'] ?? 0);

    $stmt = $conn->prepare("
        SELECT id FROM users
        WHERE id = ? AND department_id = ?
          AND status = 1
          AND role_id IN (
              SELECT id FROM roles
              WHERE code IN ('intake_staff', 'processing_staff')
          )
    ");
    $stmt->execute([$userId, $case['current_department_id']]);
    $validUser = $stmt->fetchColumn();

    if (!$validUser) {
        $error = 'Nhân viên không hợp lệ hoặc không thuộc phòng ban hiện tại.';
    } else {
        try {
            $conn->beginTransaction();

            $oldAssignee = $case['current_assignee_id'];
            $actorId = $_SESSION['user_id'];

            $stmt = $conn->prepare("
                UPDATE cases
                SET current_assignee_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$userId, $caseId]);

            $stmt = $conn->prepare("
                INSERT INTO case_history (
                    case_id, action_type,
                    from_assignee_id, to_assignee_id,
                    actor_id, actor_type, action_at, note
                )
                VALUES (?, 'ASSIGNMENT', ?, ?, ?, 'USER', NOW(), ?)
            ");
            $stmt->execute([
                $caseId,
                $oldAssignee,
                $userId,
                $actorId,
                'Phân công nhân viên xử lý hồ sơ'
            ]);

            $conn->commit();

            header("Location: /case-detail.php?id=" . $caseId);
            exit;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = 'Không thể phân công hồ sơ. Vui lòng thử lại.';
        }
    }
}

$stmt = $conn->prepare("
    SELECT id, full_name
    FROM users
    WHERE department_id = ?
      AND status = 1
      AND role_id IN (
          SELECT id FROM roles
          WHERE code IN ('intake_staff', 'processing_staff')
      )
    ORDER BY full_name
");
$stmt->execute([$case['current_department_id']]);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/style-cases.css">
<link rel="stylesheet" href="/assets/css/style-workflow.css">
<title>Phân công hồ sơ</title>

</head>
<body>
<div class="box">
<h2>Phân công nhân viên</h2>
<div class="case-meta-box">
<p><b>Mã hồ sơ:</b> <?= htmlspecialchars($case['case_code']) ?></p>
<p><b>Học sinh:</b> <?= htmlspecialchars($case['student_name']) ?></p>
<p><b>Phòng ban:</b> <?= htmlspecialchars($case['department_name']) ?></p>
<p><b>Người phụ trách hiện tại:</b>
<?= htmlspecialchars($case['assignee_name'] ?? 'Chưa phân công') ?></p>
</div>
<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">
<input type="hidden" name="case_id" value="<?= $caseId ?>">

<label>Chọn nhân viên phụ trách</label>
<select name="user_id" required>
<option value="">-- Chọn nhân viên --</option>
<?php foreach ($employees as $employee): ?>
<option value="<?= $employee['id'] ?>"
<?= $employee['id'] == $case['current_assignee_id'] ? 'selected' : '' ?>>
<?= htmlspecialchars($employee['full_name']) ?>
</option>
<?php endforeach; ?>
</select>

<button type="submit">Lưu phân công</button>
</form>

<p><a href="/case-detail.php?id=<?= $caseId ?>">Quay lại hồ sơ</a></p>
</div>
</body>
</html>
