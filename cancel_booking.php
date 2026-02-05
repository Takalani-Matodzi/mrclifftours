<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['user_id']) || empty($_POST['booking_id'])) {
    header('Location: dash.php?view=booking');
    exit;
}

$userId    = $_SESSION['user_id'];
$bookingId = (int)$_POST['booking_id'];


$stmt = $pdo->prepare("
    SELECT *
    FROM booking
    WHERE id = ?
    AND user_id = ?
    AND deleted_at IS NULL
    LIMIT 1
");
$stmt->execute([$bookingId, $userId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Location: dash.php?view=booking');
    exit;
}


if ($booking['status'] === 'in_progress' || $booking['trip_completed']) {
    header('Location: dash.php?view=booking&error=trip_in_progress');
    exit;
}


$tripDateTime = new DateTime($booking['travel_date'] . ' ' . $booking['trip_time']);
$now          = new DateTime();
$hoursDiff    = ($tripDateTime->getTimestamp() - $now->getTimestamp()) / 3600;


$cancellationFee = 0.00;

if ($hoursDiff < 24) {
    $cancellationFee = round($booking['fare'] * 0.30, 2);
}


$update = $pdo->prepare("
    UPDATE booking
    SET status = 'cancelled',
        cancellation_fee = ?,
        updated_at = NOW()
    WHERE id = ?
");
$update->execute([$cancellationFee, $bookingId]);

header('Location: dash.php?view=booking&cancelled=1');
exit;
