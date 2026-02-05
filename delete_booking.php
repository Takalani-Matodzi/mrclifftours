<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}

if (!isset($_POST['booking_id'])) {
    header('Location: admin.php');
    exit;
}

$stmt = $pdo->prepare("
    UPDATE booking 
    SET deleted_at = NOW() 
    WHERE id = ?
");
$stmt->execute([$_POST['booking_id']]);

header('Location: admin.php?msg=booking_deleted');
exit;
