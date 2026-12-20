<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
requireLogin();

$role = $_SESSION['role_code'] ?? '';

if (in_array($role, ['admin', 'manager'], true)) {
    header('Location: /admin-dashboard.php');
    exit;
}

if (in_array($role, ['intake_staff', 'processing_staff'], true)) {
    header('Location: /staff-dashboard.php');
    exit;
}

http_response_code(403);
exit('Tài khoản chưa được phân quyền truy cập hệ thống.');
