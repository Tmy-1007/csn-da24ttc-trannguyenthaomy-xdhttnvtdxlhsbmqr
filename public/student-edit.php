<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole([
    'admin',
    'manager',
    'intake_staff',
    'processing_staff'
]);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /students.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT *
    FROM students
    WHERE id = ?
");
$stmt->execute([$id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header('Location: /students.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT id, applicant_code, full_name, phone
    FROM applicants
    WHERE status = 1 OR id = ?
    ORDER BY full_name ASC
");
$stmt->execute([$student['applicant_id']]);
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $place_of_birth = trim($_POST['place_of_birth'] ?? '');
    $nationality = trim($_POST['nationality'] ?? '');
    $health_status = trim($_POST['health_status'] ?? '');
    $hometown = trim($_POST['hometown'] ?? '');
    $permanent_address = trim($_POST['permanent_address'] ?? '');
    $current_address = trim($_POST['current_address'] ?? '');
    $applicant_id = $_POST['applicant_id'] ?? '';

    if ($full_name === '' || $date_of_birth === '' || $applicant_id === '') {
        $error = 'Vui lòng nhập đầy đủ thông tin bắt buộc.';
    } elseif (!in_array($gender, ['', 'Nam', 'Nữ'], true)) {
        $error = 'Giới tính không hợp lệ.';
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_of_birth) ||
        !strtotime($date_of_birth) ||
        date('Y-m-d', strtotime($date_of_birth)) !== $date_of_birth
    ) {
        $error = 'Ngày sinh không hợp lệ.';
    } elseif (strtotime($date_of_birth) > time()) {
        $error = 'Ngày sinh không được lớn hơn ngày hiện tại.';
    } else {
        $stmt = $conn->prepare("
            SELECT id
            FROM applicants
            WHERE id = ?
              AND (status = 1 OR id = ?)
        ");
        $stmt->execute([$applicant_id, $student['applicant_id']]);
        $validApplicant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$validApplicant) {
            $error = 'Phụ huynh không hợp lệ hoặc đã ngừng hoạt động.';
        } else {
            try {
                $stmt = $conn->prepare("
                    UPDATE students
                    SET
                        applicant_id = ?,
                        full_name = ?,
                        date_of_birth = ?,
                        gender = ?,
                        place_of_birth = ?,
                        nationality = ?,
                        health_status = ?,
                        hometown = ?,
                        permanent_address = ?,
                        current_address = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $applicant_id,
                    $full_name,
                    $date_of_birth,
                    $gender !== '' ? $gender : null,
                    $place_of_birth !== '' ? $place_of_birth : null,
                    $nationality !== '' ? $nationality : null,
                    $health_status !== '' ? $health_status : null,
                    $hometown !== '' ? $hometown : null,
                    $permanent_address !== '' ? $permanent_address : null,
                    $current_address !== '' ? $current_address : null,
                    $id
                ]);

                header('Location: /students.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Không thể cập nhật thông tin trẻ.';
            }
        }
    }

    $student['full_name'] = $full_name;
    $student['date_of_birth'] = $date_of_birth;
    $student['gender'] = $gender;
    $student['place_of_birth'] = $place_of_birth;
    $student['nationality'] = $nationality;
    $student['health_status'] = $health_status;
    $student['hometown'] = $hometown;
    $student['permanent_address'] = $permanent_address;
    $student['current_address'] = $current_address;
    $student['applicant_id'] = $applicant_id;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-students.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Chỉnh sửa thông tin trẻ</title>
</head>
<body>
<div class="crud-admin-page students-page">
    <h2>CHỈNH SỬA THÔNG TIN TRẺ</h2>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <h3>A. Thông tin cá nhân</h3>

        <label>Họ và tên trẻ <span class="required">*</span></label>
        <input type="text" name="full_name"
               value="<?= htmlspecialchars($student['full_name']) ?>"
               maxlength="150" required>

        <label>Ngày sinh <span class="required">*</span></label>
        <input type="date" name="date_of_birth"
               value="<?= htmlspecialchars($student['date_of_birth']) ?>"
               max="<?= date('Y-m-d') ?>" required>

        <label>Giới tính</label>
        <select name="gender">
            <option value="">-- Chọn giới tính --</option>
            <option value="Nam" <?= $student['gender'] === 'Nam' ? 'selected' : '' ?>>Nam</option>
            <option value="Nữ" <?= $student['gender'] === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
        </select>

        <label>Nơi sinh</label>
        <input type="text" name="place_of_birth"
               value="<?= htmlspecialchars($student['place_of_birth'] ?? '') ?>"
               maxlength="150">

        <label>Quốc tịch</label>
        <input type="text" name="nationality"
               value="<?= htmlspecialchars($student['nationality'] ?? '') ?>"
               maxlength="100">

        <h3>B. Tình trạng sức khỏe</h3>

        <label>Tình trạng sức khỏe của trẻ</label>
        <textarea name="health_status"><?= htmlspecialchars($student['health_status'] ?? '') ?></textarea>

        <h3>C. Thông tin địa chỉ</h3>

        <label>Quê quán</label>
        <input type="text" name="hometown"
               value="<?= htmlspecialchars($student['hometown'] ?? '') ?>"
               maxlength="255">

        <label>Địa chỉ thường trú</label>
        <textarea name="permanent_address"><?= htmlspecialchars($student['permanent_address'] ?? '') ?></textarea>

        <label>Nơi ở hiện tại</label>
        <textarea name="current_address"><?= htmlspecialchars($student['current_address'] ?? '') ?></textarea>

        <h3>D. Thông tin phụ huynh / Người giám hộ</h3>

        <label>Phụ huynh / Người giám hộ <span class="required">*</span></label>
        <select name="applicant_id" required>
            <?php foreach ($applicants as $applicant): ?>
                <option value="<?= (int)$applicant['id'] ?>"
                    <?= (string)$student['applicant_id'] === (string)$applicant['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars(
                        $applicant['full_name'] . ' - ' .
                        $applicant['phone'] . ' (' .
                        $applicant['applicant_code'] . ')'
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Lưu thay đổi</button>
        <a href="/students.php" class="back">Quay lại</a>
    </form>
</div>

</body>
</html>
