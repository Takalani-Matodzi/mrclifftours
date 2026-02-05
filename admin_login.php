<?php 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


$envPath = __DIR__ . '/.env';
$dotenv = file_exists($envPath) ? parse_ini_file($envPath) : [];

$adminEmail    = $dotenv['ADMIN_EMAIL'] ?? '';
$adminPassword = $dotenv['ADMIN_PASSWORD'] ?? '';
$adminName     = $dotenv['ADMIN_NAME'] ?? 'Administrator';


if (!empty($adminEmail) && !empty($adminPassword)) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? AND is_admin=1 LIMIT 1");
    $stmt->execute([$adminEmail]);

    if (!$stmt->fetch()) {
        $pdo->prepare("
            INSERT INTO users (full_name, email, password, is_admin)
            VALUES (?, ?, ?, 1)
        ")->execute([
            $adminName,
            $adminEmail,
            password_hash($adminPassword, PASSWORD_DEFAULT)
        ]);
    }
}


function sendAdminCode($email, $name, $code) {
    global $dotenv;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $dotenv['SMTP_HOST'];
        $mail->SMTPAuth = true;
        $mail->Username = $dotenv['SMTP_USER'];
        $mail->Password = $dotenv['SMTP_PASS'];
        $mail->Port = $dotenv['SMTP_PORT'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        $mail->setFrom($dotenv['SMTP_FROM'], $dotenv['SMTP_FROM_NAME']);
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Admin Login Verification Code';
        $mail->Body = "
            <h2>Hello $name</h2>
            <p>Your admin verification code:</p>
            <h1>$code</h1>
            <p>This code expires in 5 minutes.</p>
        ";

        return $mail->send();

    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}

$error = '';
$step = $_SESSION['step'] ?? 1;

$_SESSION['admin_attempts'] = $_SESSION['admin_attempts'] ?? 0;
if ($_SESSION['admin_attempts'] > 5) {
    die("Too many login attempts. Try again later.");
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? AND is_admin=1 LIMIT 1");
    $stmt->execute([$_POST['email']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($_POST['password'], $admin['password'])) {

        unset($_SESSION['admin_attempts']);

        $code = rand(100000, 999999);
        $_SESSION['admin_code'] = $code;
        $_SESSION['admin_code_time'] = time();
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['step'] = 2;

        if (!sendAdminCode($admin['email'], $admin['full_name'], $code)) {
            $error = 'Email sending failed.';
        }

        $step = 2;

    } else {
        $_SESSION['admin_attempts']++;
        $error = 'Invalid admin credentials.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verification_code'])) {

    if (!isset($_SESSION['admin_code']) ||
        time() - ($_SESSION['admin_code_time'] ?? 0) > 300) {

        $error = "Code expired. Please login again.";
        session_destroy();
        header("Location: admin_login.php");
        exit;
    }

    if ($_POST['verification_code'] == $_SESSION['admin_code']) {

        $_SESSION['is_admin'] = true;
        unset($_SESSION['admin_code'], $_SESSION['admin_code_time'], $_SESSION['step']);

        header('Location: admin.php');
        exit;

    } else {
        $_SESSION['admin_attempts']++;
        $error = 'Invalid verification code.';
        $step = 2;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Segoe UI;background:#f4f6f9;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
.box{background:#fff;padding:30px;border-radius:10px;width:360px}
input,button{width:100%;padding:12px;margin-top:10px}
button{background:#001F3F;color:#fff;border:none}
.error{color:red;text-align:center}
body {
  background: url('images/slide7.jpeg') center/cover no-repeat fixed;
  backdrop-filter: blur(8px);
}
.back-button {
  position: fixed;
  top: 20px;
  left: 20px;
  width: 50px;
  height: 50px;
  background: rgba(255,255,255,0.9);
  border-radius: 50%;
  display:flex;
  align-items:center;
  justify-content:center;
  text-decoration:none;
  color:#001F3F;
}
</style>
</head>
<body>

<a href="index.php" class="back-button">←</a>

<div class="box">
<h2>Admin Login</h2>

<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<?php if ($step === 1): ?>
<form method="post">
<input type="email" name="email" placeholder="Admin Email" required>
<input type="password" name="password" placeholder="Password" required>
<button>Login</button>
</form>
<?php else: ?>
<form method="post">
<p>Verification code sent to <?= htmlspecialchars($_SESSION['admin_email']) ?></p>
<input type="text" name="verification_code" placeholder="Enter Code" required>
<button>Verify</button>
</form>
<?php endif; ?>

</div>
</body>
</html>
