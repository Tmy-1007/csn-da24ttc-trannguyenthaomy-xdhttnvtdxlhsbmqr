<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login-form.php');
        exit;
    }
}

function requireRole($allowedRoles)
{
    requireLogin();

    $currentRole = $_SESSION['role_code'] ?? '';

    if (!in_array($currentRole, $allowedRoles, true)) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập chức năng này.');
    }
}