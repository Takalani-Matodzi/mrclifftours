<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}

$userId = $_POST['user_id'];

$pdo->prepare("
    UPDATE users 
    SET deleted_at = NOW() 
    WHERE id = ?
")->execute([$userId]);

header('Location: admin.php?msg=user_deleted');
exit;
