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
    header('Location: /applicants.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM applicants WHERE id = ?");
$stmt->execute([$id]);
$applicant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$applicant) {
    header('Location: /applicants.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($full_name === '' || $phone === '') {
        $error = 'Vui lòng nhập họ tên và số điện thoại.';
    } elseif (!preg_match('/^[0-9+\s().-]{8,20}$/', $phone)) {
        $error = 'Số điện thoại không hợp lệ.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Địa chỉ email không hợp lệ.';
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE applicants
                SET full_name = ?, phone = ?, email = ?, address = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $full_name,
                $phone,
                $email !== '' ? $email : null,
                $address !== '' ? $address : null,
                $id
            ]);

            header('Location: /applicants.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Không thể cập nhật thông tin người nộp hồ sơ.';
        }
    }

    $applicant['full_name'] = $full_name;
    $applicant['phone'] = $phone;
    $applicant['email'] = $email;
    $applicant['address'] = $address;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-applicants.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Chỉnh sửa người nộp hồ sơ</title>
</head>
<body>
<div class="crud-admin-page applicants-page">
    <h2>Chỉnh sửa người nộp hồ sơ</h2>

    <p><strong>Mã người nộp:</strong>
        <?= htmlspecialchars($applicant['applicant_code']) ?>
    </p>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Họ và tên *</label>
        <input type="text" name="full_name"
               value="<?= htmlspecialchars($applicant['full_name']) ?>"
               maxlength="150" required>

        <label>Số điện thoại *</label>
        <input type="text" name="phone"
               value="<?= htmlspecialchars($applicant['phone']) ?>"
               maxlength="20" required>

        <label>Email</label>
        <input type="email" name="email"
               value="<?= htmlspecialchars($applicant['email'] ?? '') ?>"
               maxlength="100">

        <label>Địa chỉ</label>
        <textarea name="address"><?= htmlspecialchars($applicant['address'] ?? '') ?></textarea>

        <button type="submit">Lưu thay đổi</button>
        <a href="/applicants.php" class="back">Quay lại</a>
    </form>
</div>

</body>
</html>
