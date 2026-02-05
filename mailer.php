<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$envPath = __DIR__ . '/.env';
$dotenv = file_exists($envPath) ? parse_ini_file($envPath) : [];


require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';


function sendMail($to, $subject, $message)
{
    global $dotenv;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $dotenv['SMTP_HOST'] ?? '';
        $mail->SMTPAuth   = true;
        $mail->Username   = $dotenv['SMTP_USER'] ?? '';
        $mail->Password   = $dotenv['SMTP_PASS'] ?? '';
        $mail->Port       = $dotenv['SMTP_PORT'] ?? 587;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        $mail->setFrom(
            $dotenv['SMTP_FROM'] ?? 'no-reply@localhost',
            $dotenv['SMTP_FROM_NAME'] ?? 'Mailer'
        );

        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = nl2br($message);

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}
