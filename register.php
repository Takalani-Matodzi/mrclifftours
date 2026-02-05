<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';


$envPath = __DIR__ . '/.env';
$dotenv = file_exists($envPath) ? parse_ini_file($envPath) : [];

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status'=>'error','message'=>'Invalid request method.']);
    exit;
}

function generateReferralCode($length = 8) {
    return strtoupper(substr(bin2hex(random_bytes(4)), 0, $length));
}


$full_name = trim($_POST['full_name'] ?? '');
$phone     = trim($_POST['phone'] ?? '');
$email     = strtolower(trim($_POST['email'] ?? ''));
$password  = $_POST['password'] ?? '';
$address   = trim($_POST['address'] ?? '');
$id_number = trim($_POST['id_number'] ?? '');
$referralCodeUsed = trim($_POST['referral_code'] ?? '');
$termsAccepted = isset($_POST['terms']);


if (
    !$full_name || !$phone || !$email || !$password ||
    strlen($password) < 8 || !$id_number || !$termsAccepted
) {
    echo json_encode(['status'=>'error','message'=>'Please fill all required fields and accept the terms.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status'=>'error','message'=>'Invalid email address.']);
    exit;
}

if (!preg_match('/^\d{10,15}$/', $phone)) {
    echo json_encode(['status'=>'error','message'=>'Phone number must be 10–15 digits.']);
    exit;
}


$check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$email]);
if ($check->fetch()) {
    echo json_encode(['status'=>'error','message'=>'Email already registered.']);
    exit;
}


$password_hash    = password_hash($password, PASSWORD_DEFAULT);
$verificationCode = random_int(100000, 999999);
$referralCode     = generateReferralCode();

$stmt = $pdo->prepare("
    INSERT INTO users
    (full_name, phone, email, password, address, id_number, referral_code, verified, verification_code)
    VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)
");

$stmt->execute([
    $full_name,
    $phone,
    $email,
    $password_hash,
    $address,
    $id_number,
    $referralCode,
    $verificationCode
]);

$newUserId = $pdo->lastInsertId();

if ($referralCodeUsed !== '') {
    $ref = $pdo->prepare("SELECT id FROM users WHERE referral_code=? LIMIT 1");
    $ref->execute([$referralCodeUsed]);
    $referrer = $ref->fetch(PDO::FETCH_ASSOC);

    if ($referrer && $referrer['id'] != $newUserId) {
        $pdo->prepare("
            INSERT INTO referrals (referrer_id, referred_user_id, status)
            VALUES (?, ?, 'pending')
        ")->execute([$referrer['id'], $newUserId]);
    }
}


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
        $dotenv['SMTP_FROM'] ?? 'no-reply@localhost',
        $dotenv['SMTP_FROM_NAME'] ?? 'Mr Cliff Tours'
    );

    $mail->addAddress($email, $full_name);

    $mail->isHTML(true);
    $mail->Subject = 'Verify Your Account - Mr Cliff Tours';
    $mail->Body = "
        <h2>Welcome, {$full_name} 👋</h2>
        <p>Your verification code is:</p>
        <h1>{$verificationCode}</h1>
        <p>This code expires soon.</p>
        <p><a href='https://mrclifftours.co.za/verify.php'>Verify your account</a></p>
    ";

    $mail->send();

    echo json_encode([
        'status'  => 'success',
        'message' => "A verification email has been sent to <b>{$email}</b>."
    ]);

} catch (Exception $e) {

    file_put_contents(
        'email_errors.log',
        date('Y-m-d H:i:s') . " - Registration email failed: {$mail->ErrorInfo}\n",
        FILE_APPEND
    );

    echo json_encode([
        'status'  => 'success',
        'message' => 'Account created, but email could not be sent. Please contact support.'
    ]);
}
