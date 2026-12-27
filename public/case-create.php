<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager', 'intake_staff', 'processing_staff']);

$error = '';
$phone = trim($_POST['phone'] ?? '');
$applicantId = (int)($_POST['applicant_id'] ?? 0);
$selectedApplicant = null;
$applicantChildren = [];
$applicantCases = [];
$caseTypes = [];
$showNewApplicant = false;
$showCaseForm = false;
$caseTypeId = (int)($_POST['case_type_id'] ?? 0);
$content = trim($_POST['content'] ?? '');

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

try {
    $typesStmt = $conn->query("SELECT id, name, expected_days FROM case_types WHERE status = 1 ORDER BY id ASC");
    $caseTypes = $typesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Bước 1: kiểm tra phụ huynh bằng số điện thoại.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_applicant'])) {
        if ($phone === '') {
            $error = 'Vui lòng nhập số điện thoại phụ huynh/người giám hộ.';
        } else {
            $stmt = $conn->prepare("SELECT a.id, a.applicant_code, a.full_name, a.phone, a.email, a.address
                FROM applicants a
                WHERE a.phone = ?
                  AND EXISTS (
                    SELECT 1 FROM students s
                    INNER JOIN cases c ON c.student_id = s.id
                    WHERE s.applicant_id = a.id
                  )
                LIMIT 2");
            $stmt->execute([$phone]);
            $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($matches) === 1) {
                $selectedApplicant = $matches[0];
                $applicantId = (int)$selectedApplicant['id'];
                $showCaseForm = true;
            } elseif (count($matches) > 1) {
                $error = 'Có nhiều phụ huynh cùng số điện thoại. Vui lòng liên hệ nhà trường để kiểm tra.';
            } else {
                $showNewApplicant = true;
                $error = 'Số điện thoại chưa đăng ký hồ sơ. Vui lòng nhập thông tin phụ huynh để tạo hồ sơ mới.';
            }
        }
    }

    // Bước 2: xác nhận chọn phụ huynh đã có hồ sơ.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['choose_existing'])) {
        $stmt = $conn->prepare("SELECT a.id, a.applicant_code, a.full_name, a.phone, a.email, a.address
            FROM applicants a
            WHERE a.id = ? AND a.phone = ?
              AND EXISTS (
                SELECT 1 FROM students s
                INNER JOIN cases c ON c.student_id = s.id
                WHERE s.applicant_id = a.id
              )
            LIMIT 1");
        $stmt->execute([$applicantId, $phone]);
        $selectedApplicant = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($selectedApplicant) {
            $showCaseForm = true;
        } else {
            $error = 'Không xác nhận được thông tin phụ huynh. Vui lòng kiểm tra lại số điện thoại.';
        }
    }

    // Bước 3: nạp trẻ và hồ sơ cũ của phụ huynh đã xác nhận.
    if ($showCaseForm && $selectedApplicant) {
        $childrenStmt = $conn->prepare("SELECT DISTINCT s.id, s.full_name, s.date_of_birth
            FROM students s
            INNER JOIN cases c ON c.student_id = s.id
            WHERE s.applicant_id = ?
            ORDER BY s.full_name ASC");
        $childrenStmt->execute([$applicantId]);
        $applicantChildren = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);

        $casesStmt = $conn->prepare("SELECT c.id, c.case_code, c.received_at,
                ct.name AS case_type_name, cs.name AS status_name
            FROM cases c
            INNER JOIN students s ON s.id = c.student_id
            LEFT JOIN case_types ct ON ct.id = c.case_type_id
            LEFT JOIN case_statuses cs ON cs.id = c.status_id
            WHERE s.applicant_id = ?
            ORDER BY c.received_at DESC");
        $casesStmt->execute([$applicantId]);
        $applicantCases = $casesStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Bước 4: lưu hồ sơ mới. Mọi thao tác ghi dữ liệu nằm trong một transaction.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_case'])) {
        $isNewApplicant = isset($_POST['add_new_applicant']);
        $newParentName = trim($_POST['new_parent_name'] ?? '');
        $newParentPhone = trim($_POST['new_parent_phone'] ?? '');
        $newParentEmail = trim($_POST['new_parent_email'] ?? '');
        $newParentAddress = trim($_POST['new_parent_address'] ?? '');
        $isNewStudent = isset($_POST['add_new_student']);
        $studentId = (int)($_POST['student_id'] ?? 0);
        $newStudentName = trim($_POST['new_student_name'] ?? '');
        $newStudentDob = trim($_POST['new_student_dob'] ?? '');
        $newStudentGender = trim($_POST['new_student_gender'] ?? '');
        $newStudentPlaceOfBirth = trim($_POST['new_student_place_of_birth'] ?? '');
        $newStudentNationality = trim($_POST['new_student_nationality'] ?? 'Việt Nam');
        $newStudentHealthStatus = trim($_POST['new_student_health_status'] ?? '');
        $newStudentHometown = trim($_POST['new_student_hometown'] ?? '');
        $newStudentPermanentAddress = trim($_POST['new_student_permanent_address'] ?? '');
        $newStudentCurrentAddress = trim($_POST['new_student_current_address'] ?? '');
        $caseTypeId = (int)($_POST['case_type_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        $applicantId = (int)($_POST['applicant_id'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');

        if ($isNewApplicant && ($newParentName === '' || $newParentPhone === '')) {
            $error = 'Vui lòng nhập họ tên và số điện thoại phụ huynh/người giám hộ.';
            $showNewApplicant = true;
        } elseif (!$isNewApplicant && $applicantId <= 0) {
            $error = 'Vui lòng xác nhận phụ huynh trước khi tiếp nhận hồ sơ.';
        } elseif ($isNewStudent && ($newStudentName === '' || $newStudentDob === '')) {
            $error = 'Vui lòng nhập họ tên và ngày sinh của trẻ.';
            $showNewApplicant = $isNewApplicant;
            $showCaseForm = !$isNewApplicant;
        } elseif ($isNewStudent && !in_array($newStudentGender, ['', 'Nam', 'Nữ'], true)) {
            $error = 'Giới tính không hợp lệ.';
            $showNewApplicant = $isNewApplicant;
            $showCaseForm = !$isNewApplicant;
        } elseif ($isNewStudent && (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $newStudentDob) || !strtotime($newStudentDob) || date('Y-m-d', strtotime($newStudentDob)) !== $newStudentDob || strtotime($newStudentDob) > time())) {
            $error = 'Ngày sinh không hợp lệ.';
            $showNewApplicant = $isNewApplicant;
            $showCaseForm = !$isNewApplicant;
            $showNewApplicant = $isNewApplicant;
            $showCaseForm = !$isNewApplicant;
        } elseif (!$isNewStudent && $studentId <= 0) {
            $error = 'Vui lòng chọn trẻ đã đăng ký hoặc đánh dấu thêm trẻ mới.';
            $showNewApplicant = $isNewApplicant;
            $showCaseForm = !$isNewApplicant;
        } elseif ($caseTypeId <= 0 || $content === '') {
            $error = 'Vui lòng chọn loại hồ sơ và nhập nội dung đăng ký.';
            $showNewApplicant = $isNewApplicant;
            $showCaseForm = !$isNewApplicant;
        } else {
            $validTypeStmt = $conn->prepare("SELECT id, expected_days FROM case_types WHERE id = ? AND status = 1 LIMIT 1");
            $validTypeStmt->execute([$caseTypeId]);
            $validType = $validTypeStmt->fetch(PDO::FETCH_ASSOC);

            $statusStmt = $conn->prepare("SELECT id FROM case_statuses WHERE code = 'NEW' AND status = 1 LIMIT 1");
            $statusStmt->execute();
            $newStatus = $statusStmt->fetch(PDO::FETCH_ASSOC);

            $departmentStmt = $conn->prepare("SELECT id FROM departments WHERE code = 'P_TUYEN_SINH' AND status = 1 LIMIT 1");
            $departmentStmt->execute();
            $intakeDepartment = $departmentStmt->fetch(PDO::FETCH_ASSOC);

            if (!$validType) {
                $error = 'Loại hồ sơ không hợp lệ hoặc đã ngừng hoạt động.';
            } elseif (!$newStatus) {
                $error = 'Không tìm thấy trạng thái Mới tiếp nhận (NEW) trong hệ thống.';
            } elseif (!$intakeDepartment) {
                $error = 'Không tìm thấy phòng ban tiếp nhận P_TUYEN_SINH.';
            } else {
                try {
                    $conn->beginTransaction();

                    if ($isNewApplicant) {
                        // Nếu đã có bản ghi phụ huynh nhưng chưa từng có hồ sơ,
                        // tái sử dụng bản ghi đó thay vì tạo trùng số điện thoại.
                        $existingParentStmt = $conn->prepare("SELECT id FROM applicants WHERE phone = ? LIMIT 1");
                        $existingParentStmt->execute([$newParentPhone]);
                        $existingParent = $existingParentStmt->fetch(PDO::FETCH_ASSOC);

                        if ($existingParent) {
                            $applicantId = (int)$existingParent['id'];
                            $updateParent = $conn->prepare("UPDATE applicants SET full_name = ?, email = ?, address = ?, status = 1 WHERE id = ?");
                            $updateParent->execute([
                                $newParentName,
                                $newParentEmail !== '' ? $newParentEmail : null,
                                $newParentAddress !== '' ? $newParentAddress : null,
                                $applicantId
                            ]);
                        } else {
                            $applicantCode = 'PH' . date('YmdHis') . random_int(1000, 9999);
                            $insertApplicant = $conn->prepare("INSERT INTO applicants (applicant_code, full_name, phone, email, address, status) VALUES (?, ?, ?, ?, ?, 1)");
                            $insertApplicant->execute([
                                $applicantCode,
                                $newParentName,
                                $newParentPhone,
                                $newParentEmail !== '' ? $newParentEmail : null,
                                $newParentAddress !== '' ? $newParentAddress : null
                            ]);
                            $applicantId = (int)$conn->lastInsertId();
                        }
                    } else {
                        $verifyApplicant = $conn->prepare("SELECT id FROM applicants WHERE id = ? AND phone = ? LIMIT 1");
                        $verifyApplicant->execute([$applicantId, $phone]);
                        if (!$verifyApplicant->fetch(PDO::FETCH_ASSOC)) {
                            throw new RuntimeException('Thông tin phụ huynh không hợp lệ. Vui lòng kiểm tra lại.');
                        }
                    }

                    if ($isNewStudent) {
                        $insertStudent = $conn->prepare("
                            INSERT INTO students (
                                applicant_id, full_name, date_of_birth, gender,
                                place_of_birth, nationality, health_status,
                                hometown, permanent_address, current_address
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $insertStudent->execute([
                            $applicantId,
                            $newStudentName,
                            $newStudentDob,
                            $newStudentGender !== '' ? $newStudentGender : null,
                            $newStudentPlaceOfBirth !== '' ? $newStudentPlaceOfBirth : null,
                            $newStudentNationality !== '' ? $newStudentNationality : null,
                            $newStudentHealthStatus !== '' ? $newStudentHealthStatus : null,
                            $newStudentHometown !== '' ? $newStudentHometown : null,
                            $newStudentPermanentAddress !== '' ? $newStudentPermanentAddress : null,
                            $newStudentCurrentAddress !== '' ? $newStudentCurrentAddress : null
                        ]);
                        $studentId = (int)$conn->lastInsertId();
                    } else {
                        $verifyStudent = $conn->prepare("SELECT id FROM students WHERE id = ? AND applicant_id = ? LIMIT 1");
                        $verifyStudent->execute([$studentId, $applicantId]);
                        if (!$verifyStudent->fetch(PDO::FETCH_ASSOC)) {
                            throw new RuntimeException('Trẻ được chọn không thuộc phụ huynh đã xác nhận.');
                        }
                    }

                    $receivedAt = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
                    $dueDate = clone $receivedAt;
                    $dueDate->modify('+' . (int)$validType['expected_days'] . ' seconds');
                    $receivedAtValue = $receivedAt->format('Y-m-d H:i:s');
                    $dueDateValue = $dueDate->format('Y-m-d H:i:s');
                    $caseCode = 'HS' . date('YmdHis') . random_int(1000, 9999);
                    $trackingToken = bin2hex(random_bytes(32));
                    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

                    $insertCase = $conn->prepare("INSERT INTO cases (case_code, tracking_token, student_id, case_type_id, content, received_at, due_date, status_id, current_department_id, current_assignee_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $insertCase->execute([
                        $caseCode, $trackingToken, $studentId, $caseTypeId, $content,
                        $receivedAtValue, $dueDateValue, $newStatus['id'],
                        $intakeDepartment['id'], $userId
                    ]);
                    $caseId = (int)$conn->lastInsertId();

                    $insertHistory = $conn->prepare("INSERT INTO case_history (case_id, action_type, from_status_id, to_status_id, from_department_id, to_department_id, from_assignee_id, to_assignee_id, actor_id, actor_type, action_at, note) VALUES (?, 'INTAKE', NULL, ?, NULL, ?, NULL, ?, ?, 'USER', ?, ?)");
                    $insertHistory->execute([
                        $caseId, $newStatus['id'], $intakeDepartment['id'], $userId,
                        $userId, $receivedAtValue, 'Tiếp nhận hồ sơ đăng ký nhập học.'
                    ]);

                    $conn->commit();
                    header('Location: /case-detail.php?id=' . $caseId);
                    exit;
                } catch (Throwable $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    $error = $e instanceof RuntimeException
                        ? $e->getMessage()
                        : 'Không thể tạo hồ sơ. Vui lòng kiểm tra cấu trúc dữ liệu và thử lại.';
                    $showNewApplicant = $isNewApplicant;
                    $showCaseForm = !$isNewApplicant;
                }
            }
        }
    }
} catch (Throwable $e) {
    $error = 'Không thể tải dữ liệu tiếp nhận hồ sơ. Vui lòng kiểm tra kết nối cơ sở dữ liệu.';
}

// Nạp lại dữ liệu phụ huynh/trẻ khi form tạo hồ sơ gặp lỗi.
if (!$selectedApplicant && $applicantId > 0 && !$showNewApplicant) {
    $stmt = $conn->prepare("SELECT id, applicant_code, full_name, phone, email, address FROM applicants WHERE id = ? LIMIT 1");
    $stmt->execute([$applicantId]);
    $selectedApplicant = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($selectedApplicant) {
        $showCaseForm = true;
        $childrenStmt = $conn->prepare("SELECT DISTINCT s.id, s.full_name, s.date_of_birth FROM students s INNER JOIN cases c ON c.student_id = s.id WHERE s.applicant_id = ? ORDER BY s.full_name ASC");
        $childrenStmt->execute([$applicantId]);
        $applicantChildren = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);
        $casesStmt = $conn->prepare("SELECT c.id, c.case_code, c.received_at, ct.name AS case_type_name, cs.name AS status_name FROM cases c INNER JOIN students s ON s.id = c.student_id LEFT JOIN case_types ct ON ct.id = c.case_type_id LEFT JOIN case_statuses cs ON cs.id = c.status_id WHERE s.applicant_id = ? ORDER BY c.received_at DESC");
        $casesStmt->execute([$applicantId]);
        $applicantCases = $casesStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-intake.css?v=2">
<title>Tiếp nhận hồ sơ đăng ký nhập học</title>
</head>
<body>
<div class="intake-page-card">
<div class="container">
<h2>TIẾP NHẬN HỒ SƠ ĐĂNG KÝ NHẬP HỌC</h2>
<?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

<?php if (!$showCaseForm && !$showNewApplicant): ?>
<form method="post" class="form-section">
    <h3>1. Kiểm tra thông tin phụ huynh/người giám hộ</h3>
    <label for="phone">Số điện thoại <span class="required">*</span></label>
    <input id="phone" type="text" name="phone" value="<?= e($phone) ?>" required placeholder="Nhập số điện thoại đã đăng ký">
    <button type="submit" name="check_applicant" value="1">Kiểm tra phụ huynh</button>
</form>
<?php elseif ($showNewApplicant): ?>
<form method="post">
    <div class="form-section">
        <h3>1. Thông tin phụ huynh/người giám hộ mới</h3>
        <input type="hidden" name="add_new_applicant" value="1">
        <label>Họ tên phụ huynh <span class="required">*</span></label>
        <input type="text" name="new_parent_name" value="<?= e($_POST['new_parent_name'] ?? '') ?>" required>
        <label>Số điện thoại <span class="required">*</span></label>
        <input type="text" name="new_parent_phone" value="<?= e($phone) ?>" required>
        <label>Email</label>
        <input type="email" name="new_parent_email" class="intake-email-input" value="<?= e($_POST['new_parent_email'] ?? '') ?>">
        <label>Địa chỉ</label><input type="text" name="new_parent_address" value="<?= e($_POST['new_parent_address'] ?? '') ?>">
    </div>
    <div class="form-section">
    <h3>2. Thông tin trẻ đăng ký nhập học</h3>
    <div class="inline-check"><input type="checkbox" id="add_new_student" name="add_new_student" value="1"><label for="add_new_student">Thêm trẻ mới</label></div>
    <div id="existingStudentFields">
        <label>Chọn trẻ đã đăng ký</label>
        <select name="student_id">
            <option value="">-- Chọn trẻ --</option>
            <?php foreach ($applicantChildren as $child): ?>
            <option value="<?= (int)$child['id'] ?>"><?= e($child['full_name']) ?> - <?= e($child['date_of_birth']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (empty($applicantChildren)): ?><p class="muted">Phụ huynh chưa có trẻ gắn với hồ sơ trước đó. Hãy chọn thêm trẻ mới.</p><?php endif; ?>
    </div>
    <div id="newStudentFields" style="display:none">
        <h4>A. Thông tin cá nhân</h4>
        <label>Họ và tên trẻ <span class="required">*</span></label>
        <input type="text" name="new_student_name" maxlength="150" required value="<?= e($_POST['new_student_name'] ?? '') ?>">
        <label>Ngày sinh <span class="required">*</span></label>
        <input type="date" name="new_student_dob" max="<?= date('Y-m-d') ?>" required value="<?= e($_POST['new_student_dob'] ?? '') ?>">
        <label>Giới tính</label>
        <select name="new_student_gender">
            <option value="">-- Chọn giới tính --</option>
            <option value="Nam" <?= ($_POST['new_student_gender'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
            <option value="Nữ" <?= ($_POST['new_student_gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
        </select>
        <label>Nơi sinh</label>
        <input type="text" name="new_student_place_of_birth" maxlength="150" placeholder="Nhập tỉnh/thành phố hoặc nơi sinh" value="<?= e($_POST['new_student_place_of_birth'] ?? '') ?>">
        <label>Quốc tịch</label>
        <input type="text" name="new_student_nationality" maxlength="100" value="<?= e($_POST['new_student_nationality'] ?? 'Việt Nam') ?>">
        <h4>B. Tình trạng sức khỏe</h4>
        <label>Tình trạng sức khỏe của trẻ</label>
        <textarea name="new_student_health_status" placeholder="Ví dụ: Sức khỏe bình thường; dị ứng thực phẩm; các lưu ý cần thiết..."><?= e($_POST['new_student_health_status'] ?? '') ?></textarea>
        <h4>C. Thông tin địa chỉ</h4>
        <label>Quê quán</label>
        <input type="text" name="new_student_hometown" maxlength="255" value="<?= e($_POST['new_student_hometown'] ?? '') ?>">
        <label>Địa chỉ thường trú</label>
        <textarea name="new_student_permanent_address"><?= e($_POST['new_student_permanent_address'] ?? '') ?></textarea>
        <label>Nơi ở hiện tại</label>
        <textarea name="new_student_current_address"><?= e($_POST['new_student_current_address'] ?? '') ?></textarea>
    </div>
</div>
<div class="form-section">
    <h3>3. Thông tin hồ sơ đăng ký nhập học</h3>
    <label>Loại hồ sơ <span class="required">*</span></label>
    <select name="case_type_id" required><option value="">-- Chọn loại hồ sơ --</option>
        <?php foreach ($caseTypes as $type): ?><option value="<?= (int)$type['id'] ?>" <?= $caseTypeId === (int)$type['id'] ? 'selected' : '' ?>><?= e($type['name']) ?> (Dự kiến <?= (int)$type['expected_days'] ?> giây)</option><?php endforeach; ?>
    </select>
    <label>Nội dung đăng ký / Ghi chú <span class="required">*</span></label>
    <textarea name="content" required placeholder="Nhập nội dung đăng ký nhập học hoặc ghi chú tiếp nhận hồ sơ..."><?= e($content) ?></textarea>
</div>
<button type="submit" name="create_case" value="1">Lưu và tiếp nhận hồ sơ</button>
<a class="back" href="/case-create.php">Quay lại kiểm tra phụ huynh</a>
<script>
(function () {
    const checkbox = document.getElementById('add_new_student');
    const newFields = document.getElementById('newStudentFields');
    const existingFields = document.getElementById('existingStudentFields');

    if (!checkbox || !newFields || !existingFields) return;

        function toggleFields() {
        const addingNew = checkbox.checked;

        newFields.hidden = !addingNew;
        existingFields.hidden = addingNew;

        newFields.style.display = addingNew ? '' : 'none';
        existingFields.style.display = addingNew ? 'none' : '';

        newFields.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = !addingNew;
        });

        existingFields.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = addingNew;
        });
    }


    checkbox.addEventListener('change', toggleFields);
    toggleFields();
})();
</script>

</form>
<?php else: ?>
<form method="post">
    <input type="hidden" name="applicant_id" value="<?= (int)$applicantId ?>">
    <input type="hidden" name="phone" value="<?= e($selectedApplicant['phone'] ?? $phone) ?>">
    <div class="form-section">
        <h3>1. Thông tin phụ huynh đã xác nhận</h3>
        <p><strong>Họ tên:</strong> <?= e($selectedApplicant['full_name'] ?? '') ?></p>
        <p><strong>Số điện thoại:</strong> <?= e($selectedApplicant['phone'] ?? '') ?></p>
        <p><strong>Mã phụ huynh:</strong> <?= e($selectedApplicant['applicant_code'] ?? '') ?></p>
                <h3>Hồ sơ đăng ký đã có</h3>
        <?php foreach ($applicantCases as $case): ?>
        <div class="case-item">
            <div class="case-item-header">
                <strong><?= e($case['case_code']) ?></strong>
                <span class="case-status-pill"><?= e($case['status_name'] ?? 'Chưa xác định') ?></span>
            </div>
            <p class="muted">
                <strong>Loại hồ sơ:</strong> <?= e($case['case_type_name'] ?? 'Chưa xác định') ?>
                &nbsp;·&nbsp;
                <strong>Ngày tiếp nhận:</strong> <?= e($case['received_at']) ?>
            </p>
            <a class="back" href="/case-detail.php?id=<?= (int)$case['id'] ?>">Xem / bổ sung hồ sơ</a>
        </div>
        <?php endforeach; ?>
        <p class="muted">Bạn có thể chọn thêm trẻ hoặc tạo hồ sơ mới cho trẻ đã đăng ký.</p>

    </div>
    <div class="form-section">
    <h3>2. Thông tin trẻ đăng ký nhập học</h3>
    <div class="inline-check"><input type="checkbox" id="add_new_student" name="add_new_student" value="1"><label for="add_new_student">Thêm trẻ mới</label></div>
    <div id="existingStudentFields">
        <label>Chọn trẻ đã đăng ký</label>
        <select name="student_id">
            <option value="">-- Chọn trẻ --</option>
            <?php foreach ($applicantChildren as $child): ?>
            <option value="<?= (int)$child['id'] ?>"><?= e($child['full_name']) ?> - <?= e($child['date_of_birth']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (empty($applicantChildren)): ?><p class="muted">Phụ huynh chưa có trẻ gắn với hồ sơ trước đó. Hãy chọn thêm trẻ mới.</p><?php endif; ?>
    </div>
    <div id="newStudentFields" style="display:none">
        <h4>A. Thông tin cá nhân</h4>
        <label>Họ và tên trẻ <span class="required">*</span></label>
        <input type="text" name="new_student_name" maxlength="150" required value="<?= e($_POST['new_student_name'] ?? '') ?>">
        <label>Ngày sinh <span class="required">*</span></label>
        <input type="date" name="new_student_dob" max="<?= date('Y-m-d') ?>" required value="<?= e($_POST['new_student_dob'] ?? '') ?>">
        <label>Giới tính</label>
        <select name="new_student_gender">
            <option value="">-- Chọn giới tính --</option>
            <option value="Nam" <?= ($_POST['new_student_gender'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
            <option value="Nữ" <?= ($_POST['new_student_gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
        </select>
        <label>Nơi sinh</label>
        <input type="text" name="new_student_place_of_birth" maxlength="150" placeholder="Nhập tỉnh/thành phố hoặc nơi sinh" value="<?= e($_POST['new_student_place_of_birth'] ?? '') ?>">
        <label>Quốc tịch</label>
        <input type="text" name="new_student_nationality" maxlength="100" value="<?= e($_POST['new_student_nationality'] ?? 'Việt Nam') ?>">
        <h4>B. Tình trạng sức khỏe</h4>
        <label>Tình trạng sức khỏe của trẻ</label>
        <textarea name="new_student_health_status" placeholder="Ví dụ: Sức khỏe bình thường; dị ứng thực phẩm; các lưu ý cần thiết..."><?= e($_POST['new_student_health_status'] ?? '') ?></textarea>
        <h4>C. Thông tin địa chỉ</h4>
        <label>Quê quán</label>
        <input type="text" name="new_student_hometown" maxlength="255" value="<?= e($_POST['new_student_hometown'] ?? '') ?>">
        <label>Địa chỉ thường trú</label>
        <textarea name="new_student_permanent_address"><?= e($_POST['new_student_permanent_address'] ?? '') ?></textarea>
        <label>Nơi ở hiện tại</label>
        <textarea name="new_student_current_address"><?= e($_POST['new_student_current_address'] ?? '') ?></textarea>
    </div>
</div>
<div class="form-section">
    <h3>3. Thông tin hồ sơ đăng ký nhập học</h3>
    <label>Loại hồ sơ <span class="required">*</span></label>
    <select name="case_type_id" required><option value="">-- Chọn loại hồ sơ --</option>
        <?php foreach ($caseTypes as $type): ?><option value="<?= (int)$type['id'] ?>" <?= $caseTypeId === (int)$type['id'] ? 'selected' : '' ?>><?= e($type['name']) ?> (Dự kiến <?= (int)$type['expected_days'] ?> giây)</option><?php endforeach; ?>
    </select>
    <label>Nội dung đăng ký / Ghi chú <span class="required">*</span></label>
    <textarea name="content" required placeholder="Nhập nội dung đăng ký nhập học hoặc ghi chú tiếp nhận hồ sơ..."><?= e($content) ?></textarea>
</div>
<button type="submit" name="create_case" value="1">Lưu và tiếp nhận hồ sơ</button>
<a class="back" href="/case-create.php">Quay lại kiểm tra phụ huynh</a>
        </div>
<script>
(function () {
    const checkbox = document.getElementById('add_new_student');
    const newFields = document.getElementById('newStudentFields');
    const existingFields = document.getElementById('existingStudentFields');

    if (!checkbox || !newFields || !existingFields) return;

        function toggleFields() {
        const addingNew = checkbox.checked;

        newFields.hidden = !addingNew;
        existingFields.hidden = addingNew;

        newFields.style.display = addingNew ? '' : 'none';
        existingFields.style.display = addingNew ? 'none' : '';

        newFields.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = !addingNew;
        });

        existingFields.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = addingNew;
        });
    }


    checkbox.addEventListener('change', toggleFields);
    toggleFields();
})();
</script>

</form>
<?php endif; ?>
</div>
</body>
</html>