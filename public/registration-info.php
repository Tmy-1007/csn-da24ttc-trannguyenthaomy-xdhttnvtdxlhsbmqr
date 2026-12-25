<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole([
    'admin',
    'manager',
    'intake_staff',
    'processing_staff'
]);

$role = $_SESSION['role_code'] ?? '';

if (in_array($role, ['admin', 'manager'], true)) {
    $dashboardUrl = '/admin-dashboard.php';
} else {
    $dashboardUrl = '/staff-dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style-track.css">
    <title>Quản lý thông tin đăng ký</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 28px;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #263445;
        }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        h1 {
            margin-top: 0;
            font-size: 24px;
        }

        .desc {
            color: #64748b;
            line-height: 1.6;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            margin-top: 25px;
        }

        .card {
            display: block;
            padding: 24px;
            border: 1px solid #dce4ef;
            border-radius: 10px;
            text-decoration: none;
            color: #263445;
            background: #fff;
            transition: 0.2s;
        }

        .card:hover {
            border-color: #4d83c4;
            transform: translateY(-3px);
        }

        .card h2 {
            margin: 0 0 12px;
            font-size: 19px;
        }

        .card p {
            margin: 0;
            color: #64748b;
            line-height: 1.5;
        }

        .back {
            display: inline-block;
            padding: 11px 16px;
            background: #263f60;
            color: white;
            border-radius: 6px;
            text-decoration: none;
        }

        .back:hover {
            background: #1b304b;
        }
    </style>
</head>

<body>

<main class="container">

    <h1>QUẢN LÝ THÔNG TIN ĐĂNG KÝ</h1>

    <p class="desc">
        Tra cứu và cập nhật thông tin phụ huynh, người giám hộ
        và trẻ đăng ký nhập học. Chọn nhóm thông tin cần quản lý bên dưới.
    </p>

    <div class="grid">

        <a class="card" href="/applicants.php">
            <h2>Quản lý phụ huynh / người giám hộ</h2>
            <p>
                Xem danh sách, thêm mới, chỉnh sửa và cập nhật
                trạng thái thông tin phụ huynh.
            </p>
        </a>

        <a class="card" href="/students.php">
            <h2>Quản lý trẻ</h2>
            <p>
                Xem danh sách trẻ, thông tin phụ huynh liên quan
                và cập nhật thông tin trẻ đăng ký nhập học.
            </p>
        </a>

    </div>

</main>

</body>
</html>
