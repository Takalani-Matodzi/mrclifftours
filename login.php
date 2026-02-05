<?php
// login.php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Unknown error.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    $response['message'] = 'Email and password are required.';
    echo json_encode($response);
    exit;
}

// Fetch user from DB
$stmt = $pdo->prepare("
    SELECT id, full_name, password, verified, status, deleted_at
    FROM users
    WHERE email = :email
    LIMIT 1
");
$stmt->execute([':email' => $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    $response['message'] = 'Invalid email or password.';
    echo json_encode($response);
    exit;
}

/* ❌ Deleted account */
if ($user['deleted_at'] !== null) {
    $response['message'] = 'This account no longer exists.';
    echo json_encode($response);
    exit;
}

/* ❌ Blocked account */
if ($user['status'] === 'blocked') {
    $response['message'] = 'Your account has been blocked. Contact support.';
    echo json_encode($response);
    exit;
}

/* ❌ Not verified */
if (!$user['verified']) {
    $response['message'] = 'Your account is not verified. <a href="verify.php">Verify now</a>';
    echo json_encode($response);
    exit;
}

/* ✅ Login OK */
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['full_name'];
session_regenerate_id(true);

$response['status'] = 'success';
$response['message'] = 'Login successful! Redirecting…';

echo json_encode($response);
exit;
