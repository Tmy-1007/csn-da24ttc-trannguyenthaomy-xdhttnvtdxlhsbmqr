<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole([
    'admin',
    'manager',
    'intake_staff',
    'processing_staff'
]);

$error = '';

$fullName = '';
$phone = '';
$email = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($fullName === '' || $phone === '') {
        $error = 'Vui lòng nhập họ tên và số điện thoại.';
    } elseif (!preg_match('/^[0-9+\s().-]{8,20}$/', $phone)) {
        $error = 'Số điện thoại không hợp lệ.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Địa chỉ email không hợp lệ.';
    } else {
        try {
            $applicantCode = 'PH' . date('YmdHis') . random_int(100, 999);

            $stmt = $conn->prepare("
                INSERT INTO applicants
                    (applicant_code, full_name, phone, email, address, status)
                VALUES
                    (:code, :full_name, :phone, :email, :address, 1)
            ");

            $stmt->execute([
                ':code' => $applicantCode,
                ':full_name' => $fullName,
                ':phone' => $phone,
                ':email' => $email !== '' ? $email : null,
                ':address' => $address !== '' ? $address : null
            ]);

            header('Location: /applicants.php');
            exit;

        } catch (PDOException $e) {
            $error = 'Không thể thêm phụ huynh. Vui lòng kiểm tra lại thông tin.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-applicants.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Thêm phụ huynh</title>
    
</head>
<body>
<div class="crud-admin-page applicants-page">
<div class="container">
    <h2>THÊM PHỤ HUYNH / NGƯỜI GIÁM HỘ</h2>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Họ và tên phụ huynh *</label>
        <input type="text" name="full_name"
               maxlength="150" required
               value="<?= htmlspecialchars($fullName) ?>">

        <label>Số điện thoại *</label>
        <input type="text" name="phone"
               maxlength="20" required
               value="<?= htmlspecialchars($phone) ?>">

        <label>Email</label>
        <input type="email" name="email"
               maxlength="100"
               value="<?= htmlspecialchars($email) ?>">

        <label>Địa chỉ</label>
        <textarea name="address" rows="3"
                  maxlength="255"><?= htmlspecialchars($address) ?></textarea>

        <button type="submit">Lưu phụ huynh</button>
        <a href="/applicants.php">Quay lại</a>
    </form>
</div>
    </div>
</body>
</html>
