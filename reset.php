<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';


$envPath = __DIR__ . '/.env';
$dotenv = file_exists($envPath) ? parse_ini_file($envPath) : [];

$SMTP_HOST = $dotenv['SMTP_HOST'] ?? 'localhost';
$SMTP_USER = $dotenv['SMTP_USER'] ?? '';
$SMTP_PASS = $dotenv['SMTP_PASS'] ?? '';
$SMTP_PORT = $dotenv['SMTP_PORT'] ?? 587;
$SMTP_FROM = $dotenv['SMTP_FROM'] ?? 'no-reply@localhost';
$SMTP_NAME = $dotenv['SMTP_FROM_NAME'] ?? 'Mr Cliff Tours';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {

    header('Content-Type: application/json');

    $step = $_POST['step'] ?? '';

    if ($step === 'request') {
        $email = strtolower(trim($_POST['email'] ?? ''));

        if ($email === '') {
            echo json_encode(['status'=>'error','message'=>'Email is required.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            echo json_encode(['status'=>'error','message'=>'No account found with that email.']);
            exit;
        }

   
        $pdo->prepare("UPDATE users SET reset_code=NULL, reset_expires=NULL WHERE email=?")->execute([$email]);

        $_SESSION['reset_email'] = $email;
        $code    = random_int(100000, 999999);
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        $pdo->prepare("UPDATE users SET reset_code=?, reset_expires=? WHERE email=?")
            ->execute([$code, $expires, $email]);

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = $SMTP_USER;
            $mail->Password   = $SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $SMTP_PORT;

            $mail->setFrom($SMTP_FROM, $SMTP_NAME);
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Code';
            $mail->Body = "
                <h2>Password Reset</h2>
                <p>Your reset code is:</p>
                <h1>$code</h1>
                <p>This code expires in 15 minutes.</p>
            ";

            $mail->send();
            echo json_encode(['status'=>'success','message'=>'Reset code sent to your email.']);
            exit;

        } catch (Exception $e) {
            file_put_contents(
                'email_errors.log',
                date('Y-m-d H:i:s') . " - Password reset failed for $email: {$mail->ErrorInfo}\n",
                FILE_APPEND
            );
            echo json_encode(['status'=>'error','message'=>'Failed to send email. Please contact support.']);
            exit;
        }
    }

    if ($step === 'reset') {
        $email    = $_SESSION['reset_email'] ?? '';
        $code     = trim($_POST['code'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if ($email === '') {
            echo json_encode(['status'=>'error','message'=>'Session expired. Request a new code.']);
            exit;
        }

        if ($password === '' || $confirm === '') {
            echo json_encode(['status'=>'error','message'=>'Password fields are required.']);
            exit;
        }

        if ($password !== $confirm) {
            echo json_encode(['status'=>'error','message'=>'Passwords do not match.']);
            exit;
        }

    
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
            echo json_encode(['status'=>'error','message'=>'Password must be 8+ chars, include a number and a capital letter.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, reset_expires FROM users WHERE email=? AND reset_code=? LIMIT 1");
        $stmt->execute([$email, $code]);
        $user = $stmt->fetch();

        if (!$user) {
            echo json_encode(['status'=>'error','message'=>'Invalid reset code.']);
            exit;
        }

        if (new DateTime() > new DateTime($user['reset_expires'])) {
            echo json_encode(['status'=>'error','message'=>'Reset code expired.']);
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $pdo->prepare("UPDATE users SET password=?, reset_code=NULL, reset_expires=NULL WHERE id=?")
            ->execute([$hash, $user['id']]);

        unset($_SESSION['reset_email']);
        session_regenerate_id(true);

        echo json_encode(['status'=>'success','message'=>'Password reset successful 🎉']);
        exit;
    }
}
?>
