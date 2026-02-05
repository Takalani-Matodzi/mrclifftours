<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}

if (!isset($_POST['review_id'])) {
    header('Location: admin.php');
    exit;
}

$reviewId = (int)$_POST['review_id'];

$stmt = $pdo->prepare("DELETE FROM ratings WHERE id = ?");
$stmt->execute([$reviewId]);

header('Location: admin.php');
exit;
