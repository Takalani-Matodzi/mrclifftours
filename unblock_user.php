<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


session_start();
require_once 'db.php';


if (empty($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['user_id'])) {
    header('Location: admin.php?error=invalid_request');
    exit;
}

$userId = (int) $_POST['user_id'];


$stmt = $pdo->prepare("SELECT id, status FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: admin.php?error=user_not_found');
    exit;
}


if ($user['status'] === 'active') {
    header('Location: admin.php?msg=user_already_active');
    exit;
}

$stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
$success = $stmt->execute([$userId]);

if ($success) {
    header('Location: admin.php?msg=user_unblocked');
} else {
    header('Location: admin.php?error=update_failed');
}
exit;
