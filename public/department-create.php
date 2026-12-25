<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || $code === '') {
        $error = 'Vui lòng nhập mã và tên phòng ban.';
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO departments (name, code, description, status)
                VALUES (:name, :code, :description, 1)
            ");

            $stmt->execute([
                ':name' => $name,
                ':code' => $code,
                ':description' => $description
            ]);

            header('Location: /departments.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Mã phòng ban đã tồn tại.';
            } else {
                $error = 'Không thể thêm phòng ban. Vui lòng kiểm tra lại.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-department.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Thêm phòng ban</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            margin: 30px;
        }
        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input, textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button, .back {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }
        button {
            background: #2563eb;
            color: white;
        }
        .back {
            background: #ddd;
            color: #333;
        }
        .error {
            color: #c00;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>THÊM PHÒNG BAN</h2>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Mã phòng ban *</label>
        <input type="text" name="code" maxlength="30"
               placeholder="Ví dụ: P_KE_TOAN" required>

        <label>Tên phòng ban *</label>
        <input type="text" name="name" maxlength="100"
               placeholder="Nhập tên phòng ban" required>

        <label>Mô tả</label>
        <textarea name="description" maxlength="255"
                  rows="4" placeholder="Nhập mô tả"></textarea>

        <button type="submit">Lưu phòng ban</button>
        <a href="/departments.php" class="back">Quay lại</a>
    </form>
</div>
</body>
</html>
