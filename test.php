<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo 'STEP A: PHP OK<br>';

require_once __DIR__ . '/db.php';
echo 'STEP B: DB OK<br>';

require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
echo 'STEP C: PHPMailer OK<br>';

require_once __DIR__ . '/PHPMailer/src/SMTP.php';
echo 'STEP D: SMTP OK<br>';

require_once __DIR__ . '/PHPMailer/src/Exception.php';
echo 'STEP E: Exception OK<br>';
