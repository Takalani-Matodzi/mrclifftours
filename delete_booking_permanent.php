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

$bookingId = $_POST['booking_id'];

/*
 OPTIONAL (RECOMMENDED):
 delete related records first if they exist
*/

// Example: payments linked to booking
$pdo->prepare("DELETE FROM payments WHERE booking_id = ?")
    ->execute([$bookingId]);

// Now permanently delete booking
$pdo->prepare("
    DELETE FROM booking 
    WHERE id = ? 
    AND deleted_at IS NOT NULL
")->execute([$bookingId]);


header('Location: admin.php?msg=booking_deleted_permanently');
exit;
