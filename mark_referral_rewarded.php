<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}

if (!isset($_POST['referral_id'])) {
    header('Location: admin.php');
    exit;
}

$referralId = (int)$_POST['referral_id'];

$pdo->prepare("
    UPDATE referrals
    SET status = 'rewarded'
    WHERE id = ?
      AND status = 'completed'
")->execute([$referralId]);

header('Location: admin.php');
exit;
