<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/controllers/auth_check.php';

requireRole(['admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /applicants.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /applicants.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT status
    FROM applicants
    WHERE id = ?
");
$stmt->execute([$id]);

$applicant = $stmt->fetch(PDO::FETCH_ASSOC);

if ($applicant) {
    $newStatus = ((int)$applicant['status'] === 1) ? 0 : 1;

    $stmt = $conn->prepare("
        UPDATE applicants
        SET status = ?
        WHERE id = ?
    ");

    $stmt->execute([$newStatus, $id]);
}

header('Location: /applicants.php');
exit;
