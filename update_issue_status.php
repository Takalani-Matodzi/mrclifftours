<?php
session_start();
require 'db.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}

if (!isset($_POST['issue_id'], $_POST['status'])) {
    header('Location: admin.php');
    exit;
}

$issue_id = (int) $_POST['issue_id'];
$status   = $_POST['status'];

$stmt = $pdo->prepare("
    UPDATE reported_issues
    SET status = ?
    WHERE id = ?
");
$stmt->execute([$status, $issue_id]);

header('Location: admin.php');
exit;
