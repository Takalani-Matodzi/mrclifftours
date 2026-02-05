<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
$view = $_GET['view'] ?? 'dashboard';
$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];



$envPath = __DIR__ . '/.env';

if (file_exists($envPath)) {
    $dotenv = parse_ini_file($envPath);
} else {
    $dotenv = [];
}

$googleMapsApiKey = $dotenv['GOOGLE_MAPS_API_KEY'] ?? '';
$booking_id = null;
$amount = 0;
function generateReferralCode($userId) {
    return 'MC' . strtoupper(substr(md5($userId . uniqid()), 0, 6));
}

$userId = $_SESSION['user_id'];

$paidPayments = $pdo->prepare("
    SELECT * FROM booking
    WHERE user_id = ?
      AND payment_status = 'paid'
      AND payment_cleared = 0
    ORDER BY created_at DESC
");
$paidPayments->execute([$userId]);

$outstandingPayments = $pdo->prepare("
    SELECT * FROM booking
    WHERE user_id = ?
      AND status = 'confirmed'
      AND payment_status = 'pending'
      AND payment_cleared = 0
");
$outstandingPayments->execute([$userId]);

$totalPaid = $pdo->prepare("
    SELECT SUM(fare) FROM booking
    WHERE user_id = ?
      AND payment_status = 'paid'
");
$totalPaid->execute([$userId]);
$totalPaidAmount = $totalPaid->fetchColumn() ?? 0;

$activeTrips = $pdo->prepare("
    SELECT * FROM booking
    WHERE user_id = ?
      AND trip_completed = 0
      AND cleared_by_user = 0
    ORDER BY created_at DESC
");
$activeTrips->execute([$userId]);

$bookingHistory = $pdo->prepare("
    SELECT * FROM booking
    WHERE user_id = ?
      AND trip_completed = 1
      AND cleared_by_user = 0
    ORDER BY created_at DESC
");
$bookingHistory->execute([$userId]);

$pdo->prepare("
    UPDATE booking
    SET status = 'in_progress'
    WHERE status = 'confirmed'
      AND CONCAT(travel_date, ' ', trip_time) <= NOW()
      AND trip_completed = 0
")->execute();

$pdo->prepare("
    UPDATE booking
    SET status = 'completed',
        trip_completed = 1
    WHERE status = 'in_progress'
      AND CONCAT(travel_date, ' ', trip_time) < DATE_SUB(NOW(), INTERVAL 2 HOUR)
")->execute();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_booking_history'])) {
    $stmt = $pdo->prepare("
        UPDATE booking
        SET cleared_by_user = 1
        WHERE user_id = ?
          AND (trip_completed = 1 OR status = 'cancelled')
    ");
    $stmt->execute([$_SESSION['user_id']]);

    header("Location: dash.php?view=booking");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_payment_history'])) {
    $stmt = $pdo->prepare("
        UPDATE booking
        SET payment_cleared = 1
        WHERE user_id = ?
          AND payment_status = 'paid'
    ");
    $stmt->execute([$_SESSION['user_id']]);

    header("Location: dash.php?view=payment");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_shuttle'])) {

    $vehicle_type = trim($_POST['vehicle_type'] ?? '');
    $distance_km  = (float) ($_POST['distance_km'] ?? 0);
    $trip_time    = trim($_POST['trip_time'] ?? '');
    $trip_date    = trim($_POST['trip_date'] ?? '');
    $pickup       = trim($_POST['pickup'] ?? '');
    $destination  = trim($_POST['destination'] ?? '');
    $trip_type    = trim($_POST['trip_type'] ?? '');
    $passengers   = (int) ($_POST['passengers'] ?? 1);
    $notes        = trim($_POST['notes'] ?? '');
    $error = '';

   
    if (!$trip_date) {
        $error = "Please select a travel date.";
    } elseif (strtotime($trip_date) < strtotime(date('Y-m-d'))) {
        $error = "You cannot book a date in the past.";
    }

    if (!$error && $trip_time && !preg_match('/^\d{2}:\d{2}$/', $trip_time)) {
        $error = "Invalid trip time format.";
    } elseif ($trip_time) {
        $trip_time .= ':00'; 
    }

    if (!$error) {
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM booking
            WHERE vehicle_type = :vehicle_type
              AND travel_date = :travel_date
              AND trip_time = :trip_time
              AND status != 'cancelled'
        ");
        $checkStmt->execute([
            ':vehicle_type' => $vehicle_type,
            ':travel_date'  => $trip_date,
            ':trip_time'    => $trip_time
        ]);
        $isBooked = $checkStmt->fetchColumn();

        if ($isBooked > 0) {
            $error = "Selected vehicle is already booked for this date and time. Please choose another time.";
        }
    }

    if (!$error) {
    
        $fare = 0;
        if($distance_km < 20){
            $fare = match($vehicle_type){
                'Economy Sedan' => 450,
                'C-Class' => 600,
                'C-Class Executive' => 700,
                'GLE' => 800,
                '7-Seater' => 900
            };
        } elseif($distance_km < 40){
            $fare = match($vehicle_type){
                'Economy Sedan' => 550,
                'C-Class' => 800,
                'C-Class Executive' => 900,
                'GLE' => 1000,
                '7-Seater' => 1100
            };
        } elseif($distance_km < 60){
            $fare = match($vehicle_type){
                'Economy Sedan' => 650,
                'C-Class' => 1000,
                'C-Class Executive' => 1100,
                'GLE' => 1200,
                '7-Seater' => 1300
            };
        } elseif($distance_km < 80){
            $fare = match($vehicle_type){
                'Economy Sedan' => 800,
                'C-Class' => 1200,
                'C-Class Executive' => 1300,
                'GLE' => 1400,
                '7-Seater' => 1500
            };
        } elseif($distance_km < 100){
            $fare = match($vehicle_type){
                'Economy Sedan' => 1000,
                'C-Class' => 1400,
                'C-Class Executive' => 1500,
                'GLE' => 1600,
                '7-Seater' => 1700
            };
        } else {
            $fare = match($vehicle_type){
                'Economy Sedan' => 1000 + $distance_km*10,
                'C-Class' => 1400 + $distance_km*11,
                'C-Class Executive' => 1500 + $distance_km*12,
                'GLE' => 1600 + $distance_km*15,
                '7-Seater' => 1700 + $distance_km*15
            };
        }

        if (strtotime($trip_date) >= strtotime('2026-01-01') && strtotime($trip_date) <= strtotime('2026-01-31')) {
            $fare = round($fare * 0.9, 2); 
            $special_applied = true;       
        } else {
            $special_applied = false;
        }

        $booking_ref = 'CLF-' . date('Ymd') . '-' . rand(100,999);

        $stmt = $pdo->prepare("
            INSERT INTO booking 
            (user_id, pickup, destination, trip_type, trip_time, travel_date, passengers, notes, vehicle_type, distance_km, fare, booking_ref, payment_method, payment_status)
            VALUES (:user_id, :pickup, :destination, :trip_type, :trip_time, :travel_date, :passengers, :notes, :vehicle_type, :distance_km, :fare, :booking_ref, :payment_method, :payment_status)
        ");

        $stmt->execute([
            ':user_id' => $user_id,
            ':pickup' => $pickup,
            ':destination' => $destination,
            ':trip_type' => $trip_type,
            ':trip_time' => $trip_time,
            ':travel_date' => $trip_date,
            ':passengers' => $passengers,
            ':notes' => $notes,
            ':vehicle_type' => $vehicle_type,
            ':distance_km' => $distance_km,
            ':fare' => $fare,
            ':booking_ref' => $booking_ref,
            ':payment_method' => 'manual',
            ':payment_status' => 'pending'
        ]);

        $booking_id = $pdo->lastInsertId();
        $booking = $pdo->prepare("SELECT * FROM booking WHERE id = :id");
        $booking->execute([':id' => $booking_id]);
        $booking = $booking->fetch(PDO::FETCH_ASSOC);

        $view = 'payment';
        $amount = $booking['fare'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_proof'])) {

    $booking_id = $_POST['booking_id'];

    if (!empty($_FILES['proof']['name'])) {

        $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        $fileType = $_FILES['proof']['type'];
        $fileSize = $_FILES['proof']['size'];

        if (!in_array($fileType, $allowedTypes)) {
            $error = "Invalid file type. Only JPG, PNG, and PDF are allowed.";
        } elseif ($fileSize > 5 * 1024 * 1024) { 
            $error = "File too large. Maximum size is 5MB.";
        } else {
            $dir = "uploads/payments/";
            if (!is_dir($dir)) mkdir($dir, 0777, true);

            $filename = time() . "_" . basename($_FILES['proof']['name']);
            $target = $dir . $filename;

            if (move_uploaded_file($_FILES['proof']['tmp_name'], $target)) {
                $stmt = $pdo->prepare("
                    UPDATE booking 
                    SET proof_of_payment = ?, payment_status = 'pending'
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$filename, $booking_id, $user_id]);
                $success = "Proof of payment uploaded successfully. Awaiting admin confirmation.";
            } else {
                $error = "Failed to upload proof. Please try again.";
            }
        }

    } else {
        $error = "Please select a file to upload.";
    }
}

$bookingsStmt = $pdo->prepare("
    SELECT *
    FROM booking 
    WHERE user_id=? 
    ORDER BY travel_date ASC
");
$bookingsStmt->execute([$user_id]);
$bookings = $bookingsStmt->fetchAll(PDO::FETCH_ASSOC);

 $nextTripStmt = $pdo->prepare("
                SELECT *
                FROM booking
                WHERE user_id = ?
                  AND status = 'confirmed'
                  AND trip_completed = 0
                  AND CONCAT(travel_date, ' ', trip_time) >= NOW()
                ORDER BY travel_date ASC, trip_time ASC
                LIMIT 1
            ");
            $nextTripStmt->execute([$_SESSION['user_id']]);
            $nextTrip = $nextTripStmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_issue'])) {

    $subject      = trim($_POST['subject'] ?? '');
    $issue_type   = trim($_POST['issue_type'] ?? '');
    $booking_ref  = trim($_POST['booking_ref'] ?? '');
    $description  = trim($_POST['description'] ?? ''); 
    $attachment   = null;

  
    if (empty($issue_type) || empty($description)) {
        $error = "Please fill in all required fields.";
    } else {

        if (!empty($_FILES['attachment']['name'])) {
            $dir = "uploads/issues/";
            if (!is_dir($dir)) mkdir($dir, 0777, true);

            $filename = time() . "_" . basename($_FILES['attachment']['name']);
            $target = $dir . $filename;

            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target)) {
                $attachment = $filename;
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO reported_issues 
            (user_id, booking_ref, subject, issue_type, message, attachment)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $booking_ref, $subject, $issue_type, $description, $attachment]);

        $success = "Issue reported successfully!";
    }
}

$userIssuesStmt = $pdo->prepare("SELECT * FROM reported_issues WHERE user_id=? ORDER BY created_at DESC");
$userIssuesStmt->execute([$user_id]);
$userIssues = $userIssuesStmt->fetchAll(PDO::FETCH_ASSOC);

$profile = $pdo->prepare("SELECT * FROM users WHERE id=?");
$profile->execute([$user_id]);
$user = $profile->fetch(PDO::FETCH_ASSOC);

if (isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $id_number = trim($_POST['id_number']);

    $profile_pic = $user['profile_pic'] ?? null;
    if (!empty($_FILES['profile_pic']['name'])) {
        $dir = "uploads/profile/";
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $filename = time() . "_" . basename($_FILES['profile_pic']['name']);
        $target = $dir . $filename;

        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target)) {
            $profile_pic = $filename;
        }
    }

    $stmt = $pdo->prepare("
        UPDATE users SET full_name=?, phone=?, address=?, id_number=?, profile_pic=?
        WHERE id=?
    ");
    $stmt->execute([$full_name, $phone, $address, $id_number, $profile_pic, $user_id]);
    $success = "Profile updated successfully!";
    $user['full_name'] = $full_name;
    $user['phone'] = $phone;
    $user['address'] = $address;
    $user['id_number'] = $id_number;
    $user['profile_pic'] = $profile_pic;
}

if (isset($_POST['change_password'])) {
        $old = $_POST['old_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if (password_verify($old, $user['password'])) {
            if ($new === $confirm) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $user_id]);
                $pass_success = "Password changed successfully!";
            } else {
                $pass_error = "New passwords do not match.";
            }
        } else {
            $pass_error = "Old password is incorrect.";
        }
    }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating >= 1 && $rating <= 5) {
        $stmt = $pdo->prepare("
            INSERT INTO ratings (name, rating, comment)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_name'] ?? 'Anonymous',
            $rating,
            $comment
        ]);

        $review_success = "Thank you for your review!";
    } else {
        $review_error = "Please select a valid rating.";
    }
}

$stmt = $pdo->prepare("SELECT referral_code FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$referral = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$referral['referral_code']) {
    $code = generateReferralCode($user_id);

    $pdo->prepare("UPDATE users SET referral_code = ? WHERE id = ?")
        ->execute([$code, $user_id]);

    $referralCode = $code;
} else {
    $referralCode = $referral['referral_code'];
}

$inviteLink = "https://mrclifftours.co.za/register.php?ref=" . $referralCode;
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Dashboard | Mr Cliff Tours</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>

:root{
  --blue:#001f3f;
  --blue-light:#0a2f5a;
  --gold:#FFD700;
  --bg:#f4f6f9;
  --card:#ffffff;
  --text:#222;
}
*{box-sizing:border-box}
body{
  margin:0;
  font-family:Segoe UI, Tahoma, sans-serif;
  background:var(--bg);
  display:flex;
  min-height:100vh;
}

#hamburger {
  display: none;
}

.sidebar{
  width:260px;
  background:var(--blue);
  color:#fff;
  display:flex;
  flex-direction:column;
}

.sidebar.minimized {
  width: 70px; 
  overflow: visible;
  position: relative;
  transition: width 0.3s ease; 
}

.sidebar.minimized:hover {
  width: 260px;
}

.sidebar.minimized .brand span {
  display: none;
}

.sidebar.minimized .brand img {
  width: 50px;
  height: 50px;
  margin-bottom: 0;
}

.menu a {
  position: relative;
}

.menu a span {
  display: inline-block;
  margin-left: 10px;
  white-space: nowrap;
  transition: transform 0.3s ease, opacity 0.3s ease;
}

.sidebar.minimized .menu a span {
  transform: translateX(-120%);
  opacity: 0;
  pointer-events: none;
}

.sidebar.minimized:hover .menu a span {
  transform: translateX(0);
  opacity: 1;
  pointer-events: auto;
}

.sidebar, .menu a span, .brand img, .brand span {
  transition: all 0.3s ease;
}

.brand {
  padding: 25px 20px;
  font-size: 22px;
  font-weight: bold;
  text-align: center;
  border-bottom: 1px solid rgba(255,255,255,.15);
  background: rgba(0,0,0,0.1);
}

.brand img {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  object-fit: cover;
  margin-bottom: 10px;
  display: block;
  margin-left: auto;
  margin-right: auto;
  border: 3px solid var(--gold);
}

.menu{
  flex:1;
  padding:15px 0;
}

.menu a {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 16px 20px;
  margin: 0 10px 6px 10px;
  color: #fff;
  text-decoration: none;
  font-size: 16px;
  font-weight: 500;
  opacity: .9;
  cursor: pointer;
  border-radius: 12px;
  transition: all 0.3s ease;
}

.menu a:hover, .menu a.active {
  background: var(--blue-light);
  border-left: 4px solid var(--gold);
  opacity: 1;
  transform: translateX(5px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.menu i {
  width: 22px;
  text-align: center;
  font-size: 18px;
}

.sidebar-footer{
  padding:12px 20px;
  font-size:13px;
  opacity:.7;
  border-top:1px solid rgba(255,255,255,.15);
  text-align: center;
}

.payment-container {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    margin-bottom:14px;
}

.payment-container .card {
    flex: 1;
}

.main{
  flex:1;
  display:flex;
  flex-direction:column;
}

.header{
  background:#fff;
  padding:16px 24px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  box-shadow:0 2px 6px rgba(0,0,0,.05);
}

.header h2 {
  margin:0;
  font-size:20px;
  color:var(--blue);
}

#clock {
  font-size: 14px;
  color: #666;
  font-weight: 500;
}

.content{
  padding:24px;
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(300px,1fr));
  gap:20px;
}

.stats{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
  gap:20px;
  margin-bottom:30px;
}

.stat-card{
  background:var(--card);
  padding:20px;
  border-radius:10px;
  box-shadow:0 6px 18px rgba(0,0,0,.08);
  border-top: 4px solid var(--gold);
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.stat-card h4 {
  margin: 0 0 10px 0;
  color: #666;
  font-size: 14px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-card p {
  margin: 0;
  font-size: 28px;
  font-weight: bold;
  color: var(--blue);
}

.card{
  background:var(--card);
  padding:20px;
  border-radius:10px;
  box-shadow:0 6px 18px rgba(0,0,0,.08);
  border-left: 4px solid var(--gold);
  margin-bottom:20px;
}

.card h3 {
  color: var(--blue);
  margin-top: 0;
  padding-bottom: 10px;
  border-bottom: 2px solid #f0f0f0;
}

.footer{
  text-align:center;
  padding:14px;
  font-size:13px;
  background:#fff;
  border-top:1px solid #ddd;
  margin-top:auto;
  color: #666;
}
.modal-overlay{
    display:none;
    position:fixed;
    top:0; left:0;
    width:100%; height:100%;
    background:rgba(0,0,0,0.5);
    z-index:999;
    justify-content:center;
    align-items:center;
}
.modal-content{
    background:#fff;
    padding:30px;
    border-radius:12px;
    width:90%;
    max-width:400px;
    text-align:center;
    border-top:4px solid #FFD700;
}
.modal-actions{
    display:flex;
    gap:15px;
    justify-content:center;
    margin-top:25px;
}
.btn-cancel{
    padding:12px 24px;
    background:#f1f1f1;
    border:none;
    border-radius:8px;
    cursor:pointer;
}
.btn-logout{
    padding:12px 24px;
    background:#dc3545;
    color:#fff;
    border:none;
    border-radius:8px;
    cursor:pointer;
}

.btn{
  display:inline-block;
  margin-top:10px;
  padding:10px 14px;
  background:var(--blue);
  color:#fff;
  text-decoration:none;
  border-radius:6px;
  font-weight: 500;
  transition: all 0.2s ease;
  border: none;
  cursor: pointer;
}

.btn:hover {
  opacity: 0.9;
  transform: translateY(-2px);
}

table{
  width:100%;
  border-collapse:collapse;
  font-size:14px;
  margin-top: 15px;
}

th,td{
  padding:12px 15px;
  border-bottom:1px solid #eee;
  text-align:left;
}

th{
  background:#f0f3f8;
  color:var(--blue);
  font-weight:600;
  text-transform: uppercase;
  font-size: 13px;
  letter-spacing: 0.5px;
}

tr:hover {
  background-color: #f9f9f9;
}

.badge{
  padding:6px 12px;
  border-radius:20px;
  font-size:12px;
  color:#fff;
  font-weight:500;
  display: inline-block;
}

.pending{background:#ffc107;color:#000}
.confirmed{background:#28a745}
.cancelled{background:#dc3545}
.completed{background:#007B7F}

.card form{
  display:flex;
  flex-direction:column;
  gap:12px;
}

.card label{
  font-size:14px;
  font-weight:600;
  color:var(--blue);
  margin-top:6px;
}

.card input,
.card select,
.card textarea{
  width:100%;
  padding:12px;
  font-size:14px;
  border-radius:6px;
  border:1px solid #ccc;
  outline:none;
  transition:all .2s ease;
}

.card textarea{
  resize:vertical;
  min-height:80px;
}

.card input:focus,
.card select:focus,
.card textarea:focus{
  border-color:var(--blue);
  box-shadow:0 0 0 2px rgba(0,31,63,.15);
}

.card select{
  background:#fff;
  cursor:pointer;
}

.card .btn{
  margin-top:16px;
  padding:12px;
  font-size:15px;
  font-weight:600;
  letter-spacing:.4px;
}

.card .btn:hover{
  background:var(--blue-light);
}

#book{
  border-left: 4px solid var(--gold);
}

.modal-overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  z-index: 2000;
  justify-content: center;
  align-items: center;
}

.modal-content {
  background: white;
  padding: 30px;
  border-radius: 12px;
  width: 90%;
  max-width: 400px;
  text-align: center;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  animation: modalFadeIn 0.3s ease;
  border-top: 4px solid var(--gold);
  max-height:90vh;
}

@keyframes modalFadeIn {
  from { opacity: 0; transform: translateY(-20px); }
  to { opacity: 1; transform: translateY(0); }
}

.modal-actions {
  display: flex;
  gap: 15px;
  justify-content: center;
  margin-top: 25px;
}

.btn-cancel {
  padding: 12px 24px;
  background: #f1f1f1;
  color: #333;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
}

.btn-cancel:hover {
  background: #ddd;
}

.btn-logout {
  padding: 12px 24px;
  background: #dc3545;
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
}

.btn-logout:hover {
  background: #c82333;
}

.invite-modal {
  z-index: 2002;
  background: rgba(0, 31, 63, 0.95);
  backdrop-filter: blur(10px);
}

.invite-content {
  background: white;
  padding: 40px;
  border-radius: 20px;
  width: 90%;
  max-width: 500px;
  max-height: 85vh;
  overflow-y: auto;
  animation: modalSlideUp 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
  border: 2px solid #FFD700;
  position: relative;
}

.invite-header {
  text-align: center;
  margin-bottom: 30px;
  padding-bottom: 25px;
  border-bottom: 2px solid #f0f0f0;
  position: relative;
}

.invite-header::after {
  content: '';
  position: absolute;
  bottom: -2px;
  left: 50%;
  transform: translateX(-50%);
  width: 60px;
  height: 3px;
  background: linear-gradient(90deg, #FFD700, #007B7F);
  border-radius: 2px;
}

.invite-icon {
  width: 80px;
  height: 80px;
  background: linear-gradient(135deg, #001F3F, #007B7F);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 20px;
  box-shadow: 0 8px 20px rgba(0, 31, 63, 0.3);
  border: 3px solid #FFD700;
}

.invite-icon i {
  font-size: 40px;
  color: #FFD700;
}

.invite-header h2 {
  color: #001F3F;
  margin: 10px 0 8px;
  font-size: 2rem;
  font-weight: 700;
  background: linear-gradient(135deg, #001F3F, #007B7F);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.invite-subtitle {
  color: #666;
  font-size: 1.1rem;
  margin-top: 5px;
  line-height: 1.5;
}


.invite-body {
  background: #f8f9fa;
  border-radius: 15px;
  padding: 25px;
  margin: 25px 0;
  border: 1px solid #eaeaea;
}

.invite-section {
  margin-bottom: 30px;
  padding-bottom: 25px;
  border-bottom: 1px solid #eaeaea;
}

.invite-section:last-child {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.section-header h3 {
  color: #001F3F;
  margin: 0;
  font-size: 1.4rem;
  display: flex;
  align-items: center;
  gap: 10px;
}

.section-header h3 i {
  color: #007B7F;
}

.rewards-section .invite-rewards {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-top: 20px;
}

.reward-card {
  background: white;
  padding: 25px 20px;
  border-radius: 12px;
  text-align: center;
  border: 2px solid #e0e0e0;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.reward-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: linear-gradient(90deg, #FFD700, #007B7F);
}

.reward-card:hover {
  border-color: #007B7F;
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 123, 127, 0.15);
}

.reward-icon {
  width: 60px;
  height: 60px;
  background: linear-gradient(135deg, #001F3F, #007B7F);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 20px;
  box-shadow: 0 6px 15px rgba(0, 31, 63, 0.2);
}

.reward-icon i {
  font-size: 24px;
  color: #FFD700;
}

.reward-card h4 {
  color: #001F3F;
  margin: 10px 0 8px;
  font-size: 1.1rem;
  font-weight: 600;
}

.reward-card p {
  color: #666;
  font-size: 0.9rem;
  line-height: 1.4;
  margin: 0;
}

/* QR Section Improvements */
.qr-section .qr-container {
  background: white;
  padding: 25px;
  border-radius: 12px;
  text-align: center;
  border: 2px solid #eaeaea;
  margin-bottom: 20px;
  box-shadow: 0 6px 15px rgba(0, 0, 0, 0.05);
}

.qr-image {
  width: 200px;
  height: 200px;
  border: 2px solid #e0e0e0;
  border-radius: 10px;
  padding: 10px;
  background: white;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
  transition: transform 0.3s ease;
}

.qr-image:hover {
  transform: scale(1.02);
}

.qr-note {
  text-align: center;
  color: #666;
  font-size: 0.95rem;
  margin: 15px 0;
}

.share-link-section {
  background: white;
  padding: 25px;
  border-radius: 12px;
  border: 2px solid #eaeaea;
  box-shadow: 0 6px 15px rgba(0, 0, 0, 0.05);
}

.share-link-section h3 {
  color: #001F3F;
  margin-bottom: 20px;
  font-size: 1.4rem;
  display: flex;
  align-items: center;
  gap: 10px;
}

.share-link-section h3 i {
  color: #007B7F;
}

.link-container {
  display: flex;
  gap: 12px;
  margin-top: 15px;
}

#share-link {
  flex: 1;
  padding: 14px 20px;
  border: 2px solid #e0e0e0;
  border-radius: 8px;
  font-size: 15px;
  background: #f8f9fa;
  color: #333;
  font-family: monospace;
  transition: border 0.3s ease;
}

#share-link:focus {
  border-color: #007B7F;
  outline: none;
  background: white;
}

.copy-link-btn {
  background: linear-gradient(135deg, #001F3F, #007B7F);
  color: white;
  border: none;
  padding: 0 30px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  font-size: 15px;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 8px;
  border-top: 3px solid #FFD700;
  white-space: nowrap;
}

.copy-link-btn:hover {
  background: linear-gradient(135deg, #007B7F, #0099A3);
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(0, 123, 127, 0.2);
}

.copy-link-btn.copied {
  background: #28a745;
  animation: successPulse 0.5s ease;
}
.share-buttons {
  margin-top: 30px;
}

.share-buttons h3 {
  color: #001F3F;
  margin-bottom: 20px;
  font-size: 1.4rem;
  display: flex;
  align-items: center;
  gap: 10px;
}

.share-buttons h3 i {
  color: #007B7F;
}

.social-share-buttons {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 15px;
  margin-top: 10px;
}

.share-btn {
  padding: 16px;
  border: none;
  border-radius: 10px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  position: relative;
  overflow: hidden;
}

.share-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0));
  opacity: 0;
  transition: opacity 0.3s ease;
}

.share-btn:hover::before {
  opacity: 1;
}

.share-btn:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
}

.share-btn:active {
  transform: translateY(-1px);
}

.whatsapp-share {
  background: linear-gradient(135deg, #25D366, #128C7E);
  color: white;
}

.facebook-share {
  background: linear-gradient(135deg, #1877F2, #0A5EC9);
  color: white;
}

.telegram-share {
  background: linear-gradient(135deg, #0088cc, #006699);
  color: white;
}

.email-share {
  background: linear-gradient(135deg, #EA4335, #D32F2F);
  color: white;
}

.download-btn {
  background: linear-gradient(135deg, #001F3F, #007B7F);
  color: white;
  margin-top: 20px;
  width: 100%;
  padding: 16px;
  border: none;
  border-radius: 10px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  border-top: 3px solid #FFD700;
}

.download-btn:hover {
  background: linear-gradient(135deg, #007B7F, #0099A3);
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(0, 123, 127, 0.2);
}

@media (max-width: 768px) {
  body {
    flex-direction: column;
  }

  .sidebar {
    position: fixed !important;
    left: -260px !important;
    top: 0 !important;
    height: 100vh !important;
    width: 260px !important;
    max-width: 260px !important;
    flex-direction: column !important;
    overflow-y: auto !important;
    z-index: 1000 !important;
    transition: left 0.3s ease !important;
    box-shadow: 2px 0 12px rgba(0,0,0,0.2) !important;
  }

  .sidebar.minimized,
  .sidebar.minimized.active {
    width: 260px !important;
  }

  .sidebar.active .menu a span {
    transform: translateX(0) !important;
    opacity: 1 !important;
    pointer-events: auto !important;
    display: inline-block !important;
  }

  .sidebar.active .brand span {
    display: block !important;
  }

  .sidebar.active .brand img {
    width: 70px !important;
    height: 70px !important;
    margin-bottom: 10px !important;
  }

  .sidebar.active {
    left: 0 !important;
  }

  .sidebar .brand {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    padding: 25px 20px !important;
    text-align: center !important;
  }

  .sidebar .brand img {
    width: 70px !important;
    height: 70px !important;
    margin-bottom: 10px !important;
  }

  .menu {
    flex-direction: column !important;
    padding: 15px 0 !important;
  }

  .menu a {
    font-size: 16px !important;
    padding: 16px 20px !important;
    margin: 0 10px 6px 10px !important;
    text-align: left !important;
  }

  .main {
    width: 100% !important;
    margin-left: 0 !important;
    transition: none !important;
  }

  body.sidebar-open .main {
    margin-left: 0 !important;
    width: 100% !important;
  }

  .sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
  }

  body.sidebar-open .sidebar-overlay {
    display: block;
  }

  body.sidebar-open::after {
    content: none !important;
  }

  #hamburger {
    display: flex !important;
    position: fixed !important;
    top: 15px !important;
    left: 15px !important;
    z-index: 1001 !important;
    background: #001f3f !important;
    color: #FFD700 !important;
    width: 50px !important;
    height: 50px !important;
    border-radius: 50% !important;
    border: none !important;
    cursor: pointer !important;
    align-items: center !important;
    justify-content: center !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3) !important;
    transition: all 0.3s ease !important;
    margin-left: 0 !important;
  }

  #hamburger:hover {
    background: #0a2f5a !important;
    transform: scale(1.1) !important;
  }

  .header {
    padding: 16px 24px 16px 70px !important;
    position: relative !important;
    z-index: 100 !important;
  }

  #clock {
    display: none !important;
  }

  .content {
    padding: 20px 15px !important;
    grid-template-columns: 1fr !important;
  }

  .modal-content {
    width: 95% !important;
    max-width: 95% !important;
    margin: 10px !important;
    padding: 20px !important;
  }

  .invite-content {
    max-height: 80vh !important;
    overflow-y: auto !important;
    padding: 20px !important;
  }

  .card {
    overflow-x: auto !important;
  }

  table {
    min-width: 600px !important;
  }

  .stats {
    grid-template-columns: 1fr !important;
    gap: 15px !important;
  }

  .stat-card, .card {
    margin-bottom: 15px !important;
  }

  .payment-container {
    flex-direction: column !important;
  }

  .payment-container .card {
    width: 100% !important;
  }

  .social-share-buttons {
    grid-template-columns: 1fr !important;
  }

  .rewards-section .invite-rewards {
    grid-template-columns: 1fr !important;
  }

  .qr-image {
    width: 150px !important;
    height: 150px !important;
  }

  .footer {
    margin-top: auto !important;
  }

  table {
    display: block !important;
    width: 100% !important;
    overflow-x: auto !important;
    white-space: nowrap !important;
  }

  table th, table td {
    white-space: nowrap !important;
  }

  .card {
    min-width: 0 !important;
    width: 100% !important;
    margin-bottom: 14px !important;
  }

  .logout-btn {
    display: block !important;
    width: auto !important;
    margin: 3px 10px !important;
    padding: 12px 15px !important;
    font-size: 14px !important;
    text-align: left !important;
    cursor: pointer !important;
    background: none !important;
    border: none !important;
  }
}
</style>
</head>
<body>
<aside class="sidebar minimized" id="sidebar">
<a href="dash.php" class="brand" style="text-decoration:none;color:#fff;">
  <img src="images/logo.jpg" alt="Logo">
  <span style="font-size:18px;font-weight:bold;">Mr Cliff Tours</span>
</a>
<nav class="menu">
<a href="dash.php" class="<?= $view==='dashboard'?'active':'' ?>"><i class="fa fa-gauge"></i> <span>Dashboard</span></a>
<a data-section="book"><i class="fa fa-car"></i><span> Book Shuttle</span></a>
<a href="dash.php?view=booking"><i class="fa fa-calendar-check"></i><span> My Bookings</span></a>
<a href="dash.php?view=payment"><i class="fa fa-credit-card"></i> <span>Payments</span></a>
<a href="dash.php?view=reviews" class="<?= $view==='reviews'?'active':'' ?>"><i class="fa fa-star"></i> <span>Rate Us</span></a>
<a data-section="issues"><i class="fa fa-triangle-exclamation"></i> <span>Report an Issue</span></a>
<a data-section="profile"><i class="fa fa-user"></i> <span>My Profile</span></a>
<a href="#" id="logoutBtn"><i class="fa fa-right-from-bracket"></i> <span>Sign out</span></a>

</nav>
<div class="sidebar-footer">© 2025 Mr Cliff Tours</div>
</aside>

<div class="main">
<header class="header">
 <button id="hamburger">
  <i class="fa fa-bars"></i>
</button>

  <h2>Welcome back, <strong><?= htmlspecialchars($user_name) ?></strong></h2>
  <div id="clock"></div>
</header>


<section class="content">
<div id="mainContent">

<?php if ($view === 'reviews'): ?>
<div class="card">
  <h3>Rate Our Service</h3>

  <?php if (!empty($review_success)): ?>
    <p style="color:green"><?= $review_success ?></p>
  <?php endif; ?>

  <?php if (!empty($review_error)): ?>
    <p style="color:red"><?= $review_error ?></p>
  <?php endif; ?>

  <form method="POST">
    <label><strong>Rating</strong></label><br>
    <select name="rating" required>
      <option value="">Select</option>
      <option value="5">⭐⭐⭐⭐⭐ (Excellent)</option>
      <option value="4">⭐⭐⭐⭐ (Good)</option>
      <option value="3">⭐⭐⭐ (Average)</option>
      <option value="2">⭐⭐ (Poor)</option>
      <option value="1">⭐ (Very Bad)</option>
    </select>

    <br><br>

    <label><strong>Comment (optional)</strong></label>
    <textarea name="comment" rows="4"
              placeholder="Tell us about your experience..."></textarea>

    <br><br>

    <button class="btn" name="submit_review">
      Submit Review
    </button>
  </form>
</div>
<?php endif; ?>
<?php if ($view === 'dashboard' && $nextTrip): ?>

<div class="card">
  <h3>Upcoming Trip</h3>

  
  <p><strong>From:</strong> <?= htmlspecialchars($nextTrip['pickup']) ?></p>
  <p><strong>To:</strong> <?= htmlspecialchars($nextTrip['destination']) ?></p>
  <p><strong>Date:</strong> <?= $nextTrip['travel_date'] ?></p>
  <p><strong>Time:</strong> <?= substr($nextTrip['trip_time'], 0, 5) ?></p>

  <h2 id="countdown" style="color:#001f3f;margin-top:15px;">
    Loading countdown...
  </h2>
</div>
<?php elseif ($view === 'dashboard'): ?>
<div class="card">
  
  <h3>No Upcoming Trips</h3>
  <p>You have no confirmed upcoming bookings.</p>
</div>
<?php endif; ?>
<?php if ($view === 'dashboard'): ?>
<div class="card">
  <h3>Invite & Earn</h3>

  <p style="font-size:15px;line-height:1.6;">
    Invite friends to <strong>Mr Cliff Tours</strong> and earn rewards when they complete their first trip.
  </p>

  <ul style="padding-left:18px;margin-top:10px;font-size:14px;">
    <li>🎉 Earn <strong>10% off</strong> your next ride</li>
    <li>💰 Maximum reward: <strong>R150</strong></li>
    <li>⏳ Reward valid for <strong>3 months</strong></li>
    <li>🚫 One reward active at a time</li>
  </ul>

  <div style="margin-top:15px;">
    <button class="btn" onclick="openInviteModal()">
  Invite & Earn
</button>

  </div>
  </div>

<?php endif; ?>

<?php if (!empty($special_applied) && $special_applied): ?>
    <div class="alert alert-success" style="padding: 10px; margin: 15px 0; border: 1px solid green; background-color: #e6ffe6; color: #2e7d32;">
        January special applied! -10% discount included in fare.
    </div>
<?php endif; ?>

<?php if($view==='payment' && isset($booking)): ?>
  <div class="payment-container">
<div class="card">
    <h3>Booking ✅</h3>
     <p><strong>Booking Ref:</strong> <span id="bookingRef"><?= htmlspecialchars($booking['booking_ref']) ?></span>
        <button onclick="copyBookingRef()" style="margin-left:10px;">📋 Copy</button>
    <p><strong>Fare:</strong> R <?= number_format($booking['fare'],2) ?></p>
</div>

<div class="card">
    <h3>Manual Bank Payment</h3>

    <p><strong>Bank:</strong> FNB/RMB</p>
    <p><strong>Account Name:</strong> Mr Cliff Holdings(pty) Ltd</p>
    <p><strong>Account Type:</strong> Gold Business Acoount</p>
    <p><strong>Account Number:</strong> 62925230576</p>
    <p><strong>Branch Code:</strong> 250655</p>
    <p><strong>Reference:</strong> <?= htmlspecialchars($booking['booking_ref']) ?></p>

    <hr>
    <?php if($booking['payment_status'] !== 'paid'): ?>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
    <label>Upload Proof of Payment</label>
    <input type="file" name="proof" required accept=".jpg,.jpeg,.png,.pdf">
    <button class="btn" name="upload_proof">Upload Proof</button>
</form>
<?php else: ?>
<p style="color:green;"><strong>Payment confirmed ✅</strong></p>
<?php endif; ?>
    </div>
</div>
<script>
function copyBookingRef() {
    const refText = document.getElementById('bookingRef').innerText;
    navigator.clipboard.writeText(refText).then(() => {
        alert('Booking reference copied: ' + refText);
    }).catch(err => {
        alert('Failed to copy reference.');
        console.error(err);
    });
}

</script>
<?php endif; ?>

<?php if($view === 'booking'): ?>
<div class="card">
  <h3>My Bookings</h3>

  <?php
    $active  = $activeTrips->fetchAll(PDO::FETCH_ASSOC);
    $history = $bookingHistory->fetchAll(PDO::FETCH_ASSOC);
    $allBookings = array_merge($active, $history);

    if (empty($allBookings)) echo "<p>No bookings found.</p>";
  ?>

  <?php if (!empty($allBookings)): ?>
  <div style="overflow-x:auto;">
    <table>
      <tr>
        <th>Ref</th>
        <th>Date</th>
        <th>From</th>
        <th>To</th>
        <th>Status</th>
        <th>Action</th>
      </tr>

      <?php foreach ($allBookings as $b): ?>
      <tr>
        <td><?= htmlspecialchars($b['booking_ref']) ?></td>
        <td><?= $b['travel_date'] ?></td>
        <td><?= htmlspecialchars($b['pickup']) ?></td>
        <td><?= htmlspecialchars($b['destination']) ?></td>

        <td>
          <?php
          if ($b['status'] === 'cancelled') {
              echo '<span class="badge cancelled">Cancelled</span>';

              if (!empty($b['cancellation_fee']) && $b['cancellation_fee'] > 0) {
                  echo '<br><small style="color:#b30000;">
                        Fee: R '.number_format($b['cancellation_fee'],2).'
                        </small>';
              }
          }
          elseif ($b['status'] === 'completed')
              echo '<span class="badge completed">Completed</span>';
          elseif ($b['status'] === 'in_progress')
              echo '<span class="badge confirmed">In Progress</span>';
          elseif ($b['status'] === 'confirmed')
              echo '<span class="badge confirmed">Upcoming</span>';
          else
              echo '<span class="badge pending">Pending</span>';
          ?>
        </td>

   
<td>
    <?php
       
        echo '<a href="generate_invoice.php?id=' . $b['id'] . '" class="btn" style="margin-bottom:5px;">PDF</a><br>';

        if ($b['status'] === 'confirmed'):
    ?>
        <form method="post" action="cancel_booking.php"
              onsubmit="return confirm(
                'Cancel policy:\n\n• Free if cancelled 24hrs before trip\n• 30% fee if less than 24hrs\n\nContinue?'
              );" style="display:inline-block;margin-top:5px;">
          <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
          <button class="btn" style="background:#b30000;">Cancel</button>
        </form>
    <?php
        elseif ($b['status'] === 'in_progress'):
            echo '<span class="badge confirmed">In Progress</span>';
        elseif ($b['status'] === 'completed'):
            echo '<span class="badge completed">Completed</span>';
        endif;
    ?>
</td>

      </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <form method="post" style="margin-top:15px;">
    <button class="btn" name="clear_booking_history"
            onclick="return confirm('Clear completed booking history?')">
      Clear Booking History
    </button>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>


<?php if($view === 'payment'): ?>
<div class="card">
  <h3>Payments</h3>

  <p><strong>Total Paid:</strong> R <?= number_format($totalPaidAmount,2) ?></p>

  <h4>Outstanding Payments</h4>
  <?php if($outstandingPayments->rowCount() === 0): ?>
    <p>No outstanding payments.</p>
  <?php else: ?>
  <table>
    <tr>
      <th>Ref</th>
      <th>Date</th>
      <th>Amount</th>
      <th>Status</th>
    </tr>
    <?php foreach($outstandingPayments as $p): ?>
    <tr>
      <td><?= $p['booking_ref'] ?></td>
      <td><?= $p['travel_date'] ?></td>
      <td>R <?= number_format($p['fare'],2) ?></td>
      <td><span class="badge pending">Pending</span></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

  <h4 style="margin-top:20px;">Payment History</h4>
  <?php if($paidPayments->rowCount() === 0): ?>
    <p>No payments made yet.</p>
  <?php else: ?>
  <table>
    <tr>
      <th>Ref</th>
      <th>Date</th>
      <th>Amount</th>
      <th>Status</th>
    </tr>
    <?php foreach($paidPayments as $p): ?>
    <tr>
      <td><?= $p['booking_ref'] ?></td>
      <td><?= $p['travel_date'] ?></td>
      <td>R <?= number_format($p['fare'],2) ?></td>
      <td><span class="badge confirmed">Paid</span></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<form method="post" style="margin-bottom:15px;">
  <button class="btn" name="clear_payment_history"
          onclick="return confirm('Clear payment history?')">
    Clear Payment History
  </button>
</form>

<?php endif; ?>

</div>
<div class="card section" id="book" style="display:none">
<h3>Book Shuttle</h3>
<form method="post">
<label>Trip Type</label>
<select name="trip_type" id="trip_type" required>
<option value="">Select</option>
<option>Airport</option>
<option>Local</option>
<option>Cross-border</option>
<option>Custom</option>
</select>

<div id="customTripBox" style="display:none">
<label>Describe Your Trip</label>
<textarea name="custom_trip" placeholder="Describe your custom trip..."></textarea>
</div>

<label>Select Vehicle</label>
<select name="vehicle_type" id="vehicle_type" required>
<option value="">Choose vehicle</option>
<option value="Economy Sedan">Economy Sedan</option>
<option value="C-Class">C-Class</option>
<option value="C-Class Executive">C-Class Executive</option>
<option value="GLE">GLE</option>
<option value="7-Seater">7-Seater</option>
</select>

<label>Pickup Location</label>
<input type="text" name="pickup" id="pickup" required>

<label>Destination</label>
<input type="text" name="destination" id="destination" required>

<input type="hidden" name="distance_km" id="distance_km">
<div id="map" style="width:100%;height:350px;margin-top:15px;"></div>



<label>Travel Date</label>
<input type="date" name="trip_date" required min="<?= date('Y-m-d') ?>">


<?php if(!empty($error)) echo "<p style='color:red;font-weight:bold;'>$error</p>"; ?>

<label>Trip Time</label>
<input type="time" name="trip_time" id="trip_time" required>


<label>Passengers</label>
<input type="number" name="passengers" id="passengers" min="1" required>

<label>Notes</label>
<textarea name="notes"></textarea>

<h3 style="margin-top:15px">Estimated Fare: <span id="fare">0.00</span></h3>

<button class="btn" name="book_shuttle">Submit Booking</button>
</form>
</div>

<div class="card section" id="issues" style="display:none;">
  <h3>Report an Issue</h3>

  <?php if(!empty($success)) echo "<p style='color:green;font-weight:bold;'>$success</p>"; ?>
  <?php if(!empty($error)) echo "<p style='color:red;font-weight:bold;'>$error</p>"; ?>

  <form method="post" enctype="multipart/form-data">
    <label>Issue Type</label>
    <select name="issue_type" required>
      <option value="">Select</option>
      <option>Vehicle</option>
      <option>Driver</option>
      <option>Booking</option>
      <option>Payment</option>
      <option>Other</option>
    </select>

    <label>Booking Reference (optional)</label>
    <select name="booking_ref">
      <option value="">Select booking (if applicable)</option>
      <?php foreach($bookings as $b): ?>
        <option value="<?= htmlspecialchars($b['booking_ref']) ?>"><?= htmlspecialchars($b['booking_ref']) ?> (<?= $b['travel_date'] ?>)</option>
      <?php endforeach; ?>
    </select>

    <label>Description</label>
    <textarea name="description" placeholder="Describe your issue..." required></textarea>

    <label>Attachment (optional)</label>
    <input type="file" name="attachment">

    <button class="btn" name="report_issue">Submit Issue</button>
  </form>

  <hr>
  <h3>Your Previous Issues</h3>
  <?php if(empty($userIssues)): ?>
    <p>No issues reported yet.</p>
  <?php else: ?>
    <table>
      <tr>
        <th>Ref</th>
        <th>Type</th>
        <th>Description</th>
        <th>Status</th>
        <th>Attachment</th>
        <th>Date</th>
      </tr>
      <?php foreach($userIssues as $i): ?>
      <tr>
        <td><?= htmlspecialchars($i['booking_ref'] ?? '-') ?></td>
        <td><?= htmlspecialchars($i['issue_type']) ?></td>
        <td><?= htmlspecialchars($i['message']) ?></td>

        <td>
          <?php
            $statusClass = match(strtolower($i['status'])) {
                'open' => 'pending',
                'in_progress' => 'confirmed',
                'resolved', 'closed' => 'completed',
                default => 'pending'
            };
            ?>
            <span class="badge <?= $statusClass ?>">
            <?= ucfirst($i['status']) ?>
            </span>

        </td>
        <td>
          <?php if($i['attachment']): ?>
            <a href="uploads/issues/<?= $i['attachment'] ?>" target="_blank">View</a>
          <?php else: ?> — <?php endif; ?>
        </td>
        <td><?= $i['created_at'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>
<div class="card section" id="profile" style="display:none;">
  <div class="profile-header" style="text-align:center;margin-bottom:15px;">
      <img src="uploads/profile/<?= $user['profile_pic'] ?? 'default.png' ?>" 
           alt="Profile Picture" class="profile-pic" style="width:100px;height:100px;border-radius:50%;border:2px solid var(--gold);">
      <h4><?= htmlspecialchars($user['full_name']) ?></h4>
  </div>

  <form method="post" enctype="multipart/form-data">
      <label>Full Name</label>
      <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>

      <label>Phone</label>
      <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">

      <label>Address</label>
      <textarea name="address"><?= htmlspecialchars($user['address']) ?></textarea>

      <label>ID Number</label>
      <input type="text" name="id_number" value="<?= htmlspecialchars($user['id_number']) ?>">

      <label>Profile Picture</label>
      <input type="file" name="profile_pic">

      <button class="btn" name="update_profile">Save Changes</button>
  </form>

  <hr>

  <h3>Change Password</h3>
  <form method="post">
      <label>Old Password</label>
      <input type="password" name="old_password" required>

      <label>New Password</label>
      <input type="password" name="new_password" required>

      <label>Confirm New Password</label>
      <input type="password" name="confirm_password" required>

      <button class="btn" name="change_password">Change Password</button>
  </form>
</div>

<div id="logout-modal" class="modal-overlay">
  <div class="modal-content">
    <h3>Confirm Logout</h3>
    <p style="margin-top:10px;">Are you sure you want to Sign Out?</p>

    <div class="modal-actions">
      <button class="btn-cancel" onclick="closeLogoutModal()">Cancel</button>
      <button class="btn-logout" onclick="confirmLogout()">Sign Out</button>
    </div>
  </div>
</div>
</section>

<div class="modal-overlay invite-modal" id="invite-modal">
  <div class="invite-content">
    <button class="close-invite" onclick="closeInviteModal()">&times;</button>
    
    <div class="invite-header">
      <div class="invite-icon">
        <i class="fas fa-gift"></i>
      </div>
      <h2>Invite & Earn Rewards</h2>
      <p class="invite-subtitle">Share with friends and earn discounts on your next ride!</p>
    </div>
    
    <div class="invite-rewards">
      <div class="reward-card">
        <div class="reward-icon">
          <i class="fas fa-user-friends"></i>
        </div>
        <h4>Refer a Friend</h4>
        <p>Get 10% off when your friend books their first ride</p>
      </div>
      
      <div class="reward-card">
        <div class="reward-icon">
          <i class="fas fa-ticket-alt"></i>
        </div>
        <h4>Earn Discounts</h4>
        
      </div>
      
      <div class="reward-card">
        <div class="reward-icon">
          <i class="fas fa-share-alt"></i>
        </div>
        <h4>Easy Sharing</h4>
        <p>Share via WhatsApp, Facebook, or direct link</p>
      </div>
    </div>
    
    <div class="qr-section">
      <h3><i class="fas fa-qrcode"></i> Share via QR Code</h3>
      <div class="qr-container">
        
        <img src="images/qr-code.png" alt="Scan QR Code to visit Mr Cliff Tours" id="qr-code-image" class="qr-image">
      </div>
      <p class="qr-note">Scan with phone camera to visit our website</p>
      <button class="share-btn download-btn" onclick="downloadQRImage()">
        <i class="fas fa-download"></i> Save QR Code
      </button>
    </div>
    
    <div class="share-link-section">
      <h3><i class="fas fa-link"></i> Share Direct Link</h3>
      <div class="link-container">
        <input 
          type="text" 
          id="share-link" 
          value="<?= htmlspecialchars($inviteLink) ?>" 
          readonly
        >
        <button class="copy-link-btn" onclick="copyShareLink()">
          <i class="far fa-copy"></i> Copy
        </button>
      </div>
    </div>
    
    <div class="share-buttons">
      <h3><i class="fas fa-share-alt"></i> Share Now</h3>
      <div class="social-share-buttons">
        <button class="share-btn whatsapp-share" onclick="shareViaWhatsApp()">
          <i class="fab fa-whatsapp"></i> WhatsApp
        </button>
        <button class="share-btn facebook-share" onclick="shareViaFacebook()">
          <i class="fab fa-facebook"></i> Facebook
        </button>
        <button class="share-btn telegram-share" onclick="shareViaTelegram()">
          <i class="fab fa-telegram"></i> Telegram
        </button>
        <button class="share-btn email-share" onclick="shareViaEmail()">
          <i class="fas fa-envelope"></i> Email
        </button>
      </div>
    </div>
    
    <div class="invite-footer">
      <p><i class="fas fa-info-circle"></i> Terms: Discount applies to rides over R450. Valid for 30 days.</p>
    </div>
  </div>
</div>


<div class="modal-overlay" id="qr-preview-modal" style="display: none; z-index: 3000;">
  <div class="modal-content" style="text-align: center; max-width: 400px;">
    <button class="close-modal" onclick="closeQRPreview()" style="
      position: absolute;
      top: 15px;
      right: 15px;
      background: none;
      border: none;
      font-size: 24px;
      cursor: pointer;
      color: #666;
    ">&times;</button>
    <h3 style="color: #001F3F; margin-bottom: 20px;">QR Code Preview</h3>
    <img id="qr-preview-img" alt="QR Code Preview" style="
      max-width: 300px; 
      border: 2px solid #001F3F; 
      border-radius: 10px;
      margin: 0 auto;
      display: block;
    ">
    <p style="margin-top: 20px; color: #666;">Scan this with your phone camera</p>
    <button onclick="downloadQRImage()" style="
      background: #001F3F;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 6px;
      cursor: pointer;
      margin-top: 15px;
      border-top: 3px solid #FFD700;
    ">
      <i class="fas fa-download"></i> Download QR Code
    </button>
  </div>
</div>

<footer class="footer">Reliable airport & cross-border shuttle services | Mr Cliff Tours | <strong>Developed By Matodzi Innovators</strong></footer>
</div>


<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo $googleMapsApiKey; ?>&libraries=places"></script>

<script>

const menuLinks = document.querySelectorAll('.menu a');
const jsSections = ['book','issues','profile'];
const mainContent = document.getElementById('mainContent');

menuLinks.forEach(link => {
    link.addEventListener('click', e => {
        const section = link.dataset.section;
        if (!section) return; 

        e.preventDefault();

      
        menuLinks.forEach(l => l.classList.remove('active'));
        link.classList.add('active');

        
        if (mainContent) mainContent.style.display = 'none';
        jsSections.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.display = 'none';
        });

        const target = document.getElementById(section);
        if (target) target.style.display = 'block';
    });
});

const logoutBtn   = document.getElementById('logoutBtn');
const logoutModal = document.getElementById('logout-modal');
const sidebar     = document.querySelector('.sidebar');
const body        = document.body;

if (logoutBtn && logoutModal) {
    logoutBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        
        if (sidebar) sidebar.classList.remove('active');
        body.classList.remove('sidebar-open');

        logoutModal.style.display = 'flex';
    });
}

function closeLogoutModal() {
    logoutModal.style.display = 'none';
}

function confirmLogout() {
    window.location.href = 'index.php';
}

logoutModal.addEventListener('click', function (e) {
    if (e.target === logoutModal) {
        closeLogoutModal();
    }
});

setInterval(() => {
    const clockEl = document.getElementById('clock');
    if(clockEl) clockEl.innerText = new Date().toLocaleTimeString();
}, 1000);


const tripType = document.getElementById('trip_type');
const customBox = document.getElementById('customTripBox');
if(tripType && customBox){
    tripType.addEventListener('change', () => {
        customBox.style.display = tripType.value === 'Custom' ? 'block' : 'none';
    });
}

const vehicleSelect = document.getElementById('vehicle_type');
const passengersInput = document.getElementById('passengers');
const distanceInput = document.getElementById('distance_km');
const fareDisplay = document.getElementById('fare');

if(vehicleSelect && passengersInput){
    vehicleSelect.addEventListener('change', () => {
        let max = 1;
        switch(vehicleSelect.value){
            case 'Economy Sedan': case 'C-Class': case 'C-Class Executive': case 'GLE': max=3; break;
            case '7-Seater': max=7; break;
        }
        passengersInput.max = max;
        if(passengersInput.value > max) passengersInput.value = max;

        if(distanceInput.value) recalcFare(parseFloat(distanceInput.value));
    });
}

let pickupPlace = null, destPlace = null;
const pickupInput = new google.maps.places.Autocomplete(document.getElementById('pickup'));
const destInput = new google.maps.places.Autocomplete(document.getElementById('destination'));

pickupInput.addListener('place_changed', () => { pickupPlace = pickupInput.getPlace(); computeDistance(); });
destInput.addListener('place_changed', () => { destPlace = destInput.getPlace(); computeDistance(); });

let map, directionsService, directionsRenderer;

function initMap(){
    map = new google.maps.Map(document.getElementById('map'), {
        center: {lat:-26.2041, lng:28.0473},
        zoom: 12
    });
    directionsService = new google.maps.DirectionsService();
    directionsRenderer = new google.maps.DirectionsRenderer({suppressMarkers:false});
    directionsRenderer.setMap(map);
}
google.maps.event.addDomListener(window, 'load', initMap);

function computeDistance(){ displayRoute(); }

function displayRoute(){
    if(!pickupPlace || !destPlace) return;
    directionsService.route({
        origin: pickupPlace.geometry.location,
        destination: destPlace.geometry.location,
        travelMode: 'DRIVING'
    }, (response, status) => {
        if(status === 'OK'){
            directionsRenderer.setDirections(response);
            const km = response.routes[0].legs[0].distance.value / 1000;
            distanceInput.value = km.toFixed(2);
            recalcFare(km);

            const leg = response.routes[0].legs[0];
            const distanceText = leg.distance.text;
            const midLat = (leg.start_location.lat() + leg.end_location.lat()) / 2;
            const midLng = (leg.start_location.lng() + leg.end_location.lng()) / 2;

            new google.maps.InfoWindow({
                content: `<strong>Distance: ${distanceText}</strong>`,
                position: {lat: midLat, lng: midLng}
            }).open(map);

            const bounds = new google.maps.LatLngBounds();
            bounds.extend(pickupPlace.geometry.location);
            bounds.extend(destPlace.geometry.location);
            map.fitBounds(bounds);
        } else {
            console.error('Directions request failed due to '+status);
        }
    });
}

function recalcFare(km){
    const v = vehicleSelect.value;
    let fare = 0;

    if(km < 20) fare = v === "Economy Sedan" ? 450 : v === "C-Class" ? 600 : v === "C-Class Executive" ? 700 : v === "GLE" ? 800 : 900;
    else if(km < 40) fare = v === "Economy Sedan" ? 550 : v === "C-Class" ? 800 : v === "C-Class Executive" ? 900 : v === "GLE" ? 1000 : 1100;
    else if(km < 60) fare = v === "Economy Sedan" ? 650 : v === "C-Class" ? 1000 : v === "C-Class Executive" ? 1100 : v === "GLE" ? 1200 : 1300;
    else if(km < 80) fare = v === "Economy Sedan" ? 800 : v === "C-Class" ? 1200 : v === "C-Class Executive" ? 1300 : v === "GLE" ? 1400 : 1500;
    else if(km < 100) fare = v === "Economy Sedan" ? 1000 : v === "C-Class" ? 1400 : v === "C-Class Executive" ? 1500 : v === "GLE" ? 1600 : 1700;
    else fare = v === "Economy Sedan" ? 1000 + km*10 : v === "C-Class" ? 1400 + km*11 : v === "C-Class Executive" ? 1500 + km*12 : v === "GLE" ? 1600 + km*15 : 1700 + km*15;

    if(fareDisplay) fareDisplay.textContent = fare.toFixed(2);
}

<?php if ($nextTrip): ?>
const tripDateTime = new Date("<?= $nextTrip['travel_date'] . ' ' . $nextTrip['trip_time'] ?>").getTime();
const countdownEl = document.getElementById('countdown');

function updateCountdown() {
    const now = new Date().getTime();
    const diff = tripDateTime - now;

    if(diff <= 0){
        countdownEl.innerHTML = "🚐 Your trip is in progress or starting now!";
        return;
    }

    const days = Math.floor(diff / (1000*60*60*24));
    const hours = Math.floor((diff / (1000*60*60)) % 24);
    const minutes = Math.floor((diff / (1000*60)) % 60);

    countdownEl.innerHTML = days === 0
        ? `⏰ Today in ${hours}h ${minutes}m`
        : `⏳ Starts in ${days}d ${hours}h ${minutes}m`;
}

updateCountdown();
setInterval(updateCountdown, 60000);
<?php endif; ?>

setInterval(() => {
    fetch('check_new_booking.php')
    .then(res => res.json())
    .then(data => {
        if(data.newBooking) location.reload();
    });
}, 10000);



</script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const hamburger   = document.getElementById('hamburger');
    const sidebar     = document.querySelector('.sidebar');
    const body        = document.body;
    const logoutBtn   = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logout-modal');

    if (!hamburger || !sidebar) return;

    hamburger.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        sidebar.classList.toggle('active');
        body.classList.toggle('sidebar-open');
    });

    document.addEventListener('click', function (e) {
        if (
            window.innerWidth <= 768 &&
            sidebar.classList.contains('active') &&
            !sidebar.contains(e.target) &&
            !hamburger.contains(e.target) &&
            (!logoutModal || !logoutModal.contains(e.target))
        ) {
            sidebar.classList.remove('active');
            body.classList.remove('sidebar-open');
        }
    });

    document.querySelectorAll('.menu a[data-section]').forEach(link => {
        link.addEventListener('click', function (e) {
            const sectionId = this.dataset.section;
            if (!sectionId) return;

            e.preventDefault();
            e.stopPropagation();

            document.querySelectorAll('.section').forEach(s => {
                s.style.display = 'none';
            });

            const section = document.getElementById(sectionId);
            if (section) section.style.display = 'block';

            document.querySelectorAll('.menu a').forEach(a => {
                a.classList.remove('active');
            });
            this.classList.add('active');

            if (window.innerWidth <= 768) {
                sidebar.classList.remove('active');
                body.classList.remove('sidebar-open');
            }
        });
    });

    if (logoutBtn && logoutModal) {
        logoutBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            sidebar.classList.remove('active');
            body.classList.remove('sidebar-open');

            logoutModal.style.display = 'flex';
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
            body.classList.remove('sidebar-open');
        }
    });

});
</script>
<script>
function openInviteModal() {
  document.getElementById('invite-modal').style.display = 'flex';
}

function closeInviteModal() {
  document.getElementById('invite-modal').style.display = 'none';
}

function copyShareLink() {
  const input = document.getElementById('share-link');
  input.select();
  input.setSelectionRange(0, 99999);
  document.execCommand('copy');
  alert('Invite link copied!');
}

function shareViaWhatsApp() {
  window.open(
    'https://wa.me/?text=' + encodeURIComponent(document.getElementById('share-link').value),
    '_blank'
  );
}

function shareViaFacebook() {
  window.open(
    'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(document.getElementById('share-link').value),
    '_blank'
  );
}

function shareViaTelegram() {
  window.open(
    'https://t.me/share/url?url=' + encodeURIComponent(document.getElementById('share-link').value),
    '_blank'
  );
}

function shareViaEmail() {
  window.location.href =
    'mailto:?subject=Join Mr Cliff Tours&body=' + encodeURIComponent(document.getElementById('share-link').value);
}
</script>
<?php if (!empty($special_applied) && $special_applied): ?>
<script>

    function showToast(message) {
        const toast = document.createElement('div');
        toast.textContent = message;
        toast.style.position = 'fixed';
        toast.style.bottom = '20px';
        toast.style.right = '20px';
        toast.style.backgroundColor = '#4caf50';
        toast.style.color = '#fff';
        toast.style.padding = '15px 20px';
        toast.style.borderRadius = '5px';
        toast.style.boxShadow = '0 0 10px rgba(0,0,0,0.3)';
        toast.style.zIndex = '9999';
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.5s';

        document.body.appendChild(toast);

        setTimeout(() => toast.style.opacity = '1', 100); 
        setTimeout(() => toast.style.opacity = '0', 4000); 
        setTimeout(() => toast.remove(), 4500);
    }
    showToast("January special applied! -10% discount included in fare.");

const sidebar = document.getElementById('sidebar');

sidebar.addEventListener('dblclick', () => {
  sidebar.classList.toggle('minimized');
});
</script>
<?php endif; ?>
</body>
</html>



