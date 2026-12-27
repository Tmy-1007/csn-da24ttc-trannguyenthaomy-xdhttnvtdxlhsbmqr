<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $expectedDays = (int)($_POST['expected_days'] ?? 0);

    if ($code === '' || $name === '' || $expectedDays <= 0) {
        $error = 'Vui lòng nhập đầy đủ thông tin hợp lệ.';
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO case_types
                    (code, name, description, expected_days, status)
                VALUES
                    (:code, :name, :description, :expected_days, 1)
            ");

            $stmt->execute([
                ':code' => $code,
                ':name' => $name,
                ':description' => $description,
                ':expected_days' => $expectedDays
            ]);

            header('Location: /case-types.php');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Mã loại hồ sơ đã tồn tại. Vui lòng nhập mã khác.';
            } else {
                $error = 'Không thể thêm loại hồ sơ. Vui lòng kiểm tra lại.';
            }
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
    <link rel="stylesheet" href="assets/css/style-case-types.css">
    <link rel="stylesheet" href="/assets/css/style-crud.css">
    <title>Thêm loại hồ sơ</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            margin: 30px;
        }

        .container {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            color: #263445;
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
            margin-top: 12px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>THÊM LOẠI HỒ SƠ</h2>

    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Mã loại hồ sơ *</label>
        <input type="text" name="code" maxlength="30"
               placeholder="Ví dụ: HS001" required>

        <label>Tên loại hồ sơ *</label>
        <input type="text" name="name" maxlength="100"
               placeholder="Nhập tên loại hồ sơ" required>

        <label>Mô tả</label>
        <textarea name="description" maxlength="255"
                  rows="3" placeholder="Nhập mô tả"></textarea>

        <label>Thời hạn xử lý dự kiến (giây) *</label>
        <input type="number" name="expected_days"
               min="1" required>

        <button type="submit">Lưu loại hồ sơ</button>
        <a href="/case-types.php" class="back">Quay lại</a>
    </form>
</div>

</body>
</html>
