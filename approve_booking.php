<?php 
session_start();
require_once 'db.php';


if (!isset($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}

$envPath = __DIR__ . '/.env';
$dotenv = file_exists($envPath) ? parse_ini_file($envPath) : [];

if (!isset($_POST['booking_id'])) {
    header("Location: admin.php");
    exit;
}

$booking_id = (int) $_POST['booking_id'];


$stmt = $pdo->prepare("
    SELECT 
        b.booking_ref,
        b.proof_of_payment,
        u.full_name,
        u.email
    FROM booking b
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header("Location: admin.php?error=booking_not_found");
    exit;
}


$update = $pdo->prepare("
    UPDATE booking 
    SET payment_status = 'paid',
        status = 'confirmed'
    WHERE id = ?
");
$update->execute([$booking_id]);


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = $dotenv['SMTP_HOST'] ?? '';
    $mail->SMTPAuth   = true;
    $mail->Username   = $dotenv['SMTP_USER'] ?? '';
    $mail->Password   = $dotenv['SMTP_PASS'] ?? '';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $dotenv['SMTP_PORT'] ?? 587;

    $mail->setFrom(
        $dotenv['SMTP_FROM'] ?? 'no-reply@mrclifftours.co.za',
        $dotenv['SMTP_FROM_NAME'] ?? 'Mr Cliff Tours'
    );

    $mail->addAddress($booking['email'], $booking['full_name']);

    $mail->isHTML(true);
    $mail->Subject = "Booking Confirmed - " . $booking['booking_ref'];

    $mail->Body = "
        <h3>Booking Confirmed</h3>
        <p>Hello <strong>{$booking['full_name']}</strong>,</p>
        <p>Your booking reference <b>{$booking['booking_ref']}</b> has been approved.</p>
        <p>You can now log in and download your booking PDF under <b>My Bookings</b>.</p>
        <br>
        <p>Thank you for choosing <b>Mr Cliff Tours</b>.</p>
    ";

    $mail->send();

} catch (Exception $e) {

    file_put_contents(
        'email_errors.log',
        date('Y-m-d H:i:s') . " - Email failed: {$mail->ErrorInfo}\n",
        FILE_APPEND
    );
}


if (!empty($booking['proof_of_payment'])) {

    $proofPath = __DIR__ . "/uploads/payments/" . basename($booking['proof_of_payment']);

    if (!file_exists($proofPath)) {
        file_put_contents(
            'missing_proofs.log',
            date('Y-m-d H:i:s') . " - Missing proof for booking {$booking['booking_ref']}\n",
            FILE_APPEND
        );
    }
}


header("Location: admin.php?msg=booking_approved");
exit;
