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

$bookingId = (int)$_POST['booking_id'];


$pdo->prepare("
    UPDATE booking
    SET trip_completed = 1,
        status = 'confirmed'
    WHERE id = ?
")->execute([$bookingId]);


$stmt = $pdo->prepare("
    SELECT user_id, fare
    FROM booking
    WHERE id = ?
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Location: admin.php');
    exit;
}

$userId = (int)$booking['user_id'];
$fare   = (float)$booking['fare'];


$refStmt = $pdo->prepare("
    SELECT id
    FROM referrals
    WHERE referred_user_id = ?
      AND status = 'pending'
    LIMIT 1
");
$refStmt->execute([$userId]);
$referral = $refStmt->fetch(PDO::FETCH_ASSOC);

if ($referral) {

    $reward = min($fare * 0.10, 150);

    $update = $pdo->prepare("
        UPDATE referrals
        SET status = 'completed',
            reward_amount = ?
        WHERE id = ?
    ");
    $update->execute([$reward, $referral['id']]);
}

header('Location: admin.php');
exit;
