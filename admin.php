<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: admin_login.php');
    exit;
}

/* ===== STATS ===== */
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status='active'")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM booking WHERE deleted_at IS NULL")->fetchColumn();
/* ===== NEW DASHBOARD STATS ===== */
$totalReviews = $pdo->query("SELECT COUNT(*) FROM ratings")->fetchColumn();
$totalIssues = $pdo->query("SELECT COUNT(*) FROM reported_issues")->fetchColumn();
/* ===== REFERRAL STATS ===== */
// Total referrals
$totalReferrals = $pdo->query("SELECT COUNT(*) FROM referrals")->fetchColumn();
// Completed referrals
$completedReferrals = $pdo->query("
    SELECT COUNT(*) FROM referrals WHERE status='completed'
")->fetchColumn();
// Rewarded referrals
$rewardedReferrals = $pdo->query("
    SELECT COUNT(*) FROM referrals WHERE status='rewarded'
")->fetchColumn();
// Total referral earnings (R150 per rewarded referral)
$totalReferralEarnings = $rewardedReferrals * 150;

$pendingPayments = $pdo->query("
    SELECT COUNT(*) 
    FROM booking 
    WHERE payment_status != 'paid'
    AND deleted_at IS NULL
")->fetchColumn();

/* ================= PHONE BOOKING ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone_booking'])) {

    // 1️⃣ Check if user exists
    $phone = trim($_POST['phone']);
    $full_name = trim($_POST['full_name']);

    $userStmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
    $userStmt->execute([$phone]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Create user automatically
        $pdo->prepare("
            INSERT INTO users (full_name, phone, role, status)
            VALUES (?, ?, 'user', 'active')
        ")->execute([$full_name, $phone]);

        $user_id = $pdo->lastInsertId();
    } else {
        $user_id = $user['id'];
    }

    // 2️⃣ Fare calculation (same logic you already use)
    $distance = (float) $_POST['distance_km'];
    $vehicle  = $_POST['vehicle_type'];

    $fare = match(true) {
        $distance < 20 => match($vehicle){
            'Economy Sedan'=>450,'C-Class'=>600,'C-Class Executive'=>700,'GLE'=>800,'7-Seater'=>900
        },
        $distance < 40 => match($vehicle){
            'Economy Sedan'=>550,'C-Class'=>800,'C-Class Executive'=>900,'GLE'=>1000,'7-Seater'=>1100
        },
        default => 1000 + ($distance * 10)
    };

    $booking_ref = 'CLF-PHONE-' . rand(1000,9999);

    // 3️⃣ Insert booking
    $pdo->prepare("
        INSERT INTO booking 
        (user_id, pickup, destination, trip_type, trip_time, travel_date,
         passengers, vehicle_type, distance_km, fare, booking_ref,
         booking_source, created_by_admin, payment_method, payment_status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ")->execute([
        $user_id,
        $_POST['pickup'],
        $_POST['destination'],
        $_POST['trip_type'],
        $_POST['trip_time'],
        $_POST['trip_date'],
        $_POST['passengers'],
        $vehicle,
        $distance,
        $fare,
        $booking_ref,
        'phone',
        $_SESSION['admin_id'],
        'cash',
        'pending'
    ]);

    $success = "📞 Phone booking created successfully.";
}

/* ✅ FIXED MONTHLY REVENUE (MANUAL PAYMENTS) */
$monthlyRevenue = $pdo->query("
    SELECT IFNULL(SUM(fare),0)
    FROM booking
    WHERE status='confirmed' AND payment_status='paid'
    AND MONTH(updated_at)=MONTH(CURRENT_DATE())
    AND deleted_at IS NULL
")->fetchColumn();

/* ===== BOOKINGS ===== */
$recentBookings = $pdo->query("
    SELECT 
        b.id,
        b.booking_ref,
        u.full_name,
        b.pickup,
        b.destination,
        b.trip_type,
        b.trip_time,
        b.travel_date,
        b.passengers,
        b.vehicle_type,
        b.distance_km,
        b.fare,
        b.notes,
        b.status,
        b.trip_completed,
        b.payment_status,
        b.proof_of_payment,
        p.status AS payment_state
    FROM booking b
    JOIN users u ON b.user_id = u.id
    LEFT JOIN payments p ON p.booking_id = b.id
    WHERE b.deleted_at IS NULL
    ORDER BY b.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);



/* ===== PAYMENTS (FROM BOOKINGS – MANUAL) ===== */
$payments = $pdo->query("
    SELECT 
        b.booking_ref,
        u.full_name,
        b.fare AS amount,
        b.payment_status AS status,
        b.updated_at AS created_at
    FROM booking b
    JOIN users u ON u.id = b.user_id
    WHERE b.payment_status='paid'
    AND b.deleted_at IS NULL
    ORDER BY b.updated_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ===== DELETED BOOKINGS ===== */
$deletedBookings = $pdo->query("
    SELECT 
        b.id,
        b.booking_ref,
        u.full_name,
        b.pickup,
        b.destination,
        b.travel_date,
        b.deleted_at
    FROM booking b
    JOIN users u ON u.id = b.user_id
    WHERE b.deleted_at IS NOT NULL
    ORDER BY b.deleted_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$users = $pdo->query("
    SELECT id, full_name, email, phone, status, created_at 
    FROM users
    WHERE deleted_at IS NULL
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ===== REPORTED ISSUES ===== */
$issues = $pdo->query("
    SELECT ri.*, u.full_name, u.email
FROM reported_issues ri
JOIN users u ON ri.user_id = u.id
ORDER BY ri.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ===== REVIEWS ===== */
$reviews = $pdo->query("
    SELECT *
    FROM ratings
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ===== REFERRALS ===== */
$referrals = $pdo->query("
    SELECT 
        r.id,
        r.status,
        r.reward_amount,
        r.created_at,
        referrer.full_name AS referrer_name,
        referred.full_name AS referred_name
    FROM referrals r
    JOIN users referrer ON r.referrer_id = referrer.id
    JOIN users referred ON r.referred_user_id = referred.id
    ORDER BY r.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ===== CANCELLATION FEES ===== */
$totalCancellationFees = $pdo->query("
    SELECT IFNULL(SUM(cancellation_fee),0)
    FROM booking
    WHERE status='cancelled'
    AND cancellation_fee > 0
    AND deleted_at IS NULL
")->fetchColumn();


?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Dashboard | Mr Cliff Tours</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>

<style>
:root{--blue:#001f3f;--blue-light:#0a2f5a;--gold:#FFD700;--bg:#f4f6f9;--card:#ffffff;--text:#222}
*{box-sizing:border-box}body{margin:0;font-family:Segoe UI,Tahoma,sans-serif;background:var(--bg);display:flex;min-height:100vh}
.sidebar{width:260px;background:var(--blue);color:#fff;display:flex;flex-direction:column}
.brand{padding:25px 20px;font-size:22px;font-weight:bold;text-align:center;border-bottom:1px solid rgba(255,255,255,.15);background: rgba(0,0,0,0.1)}
.brand img{width:70px;height:70px;border-radius:50%;object-fit:cover;margin-bottom:10px;display:block;margin-left:auto;margin-right:auto;border:3px solid var(--gold)}
.menu{flex:1;padding:15px 0}
.menu a{display:flex;align-items:center;gap:15px;padding:16px 20px;margin:0 10px 6px 10px;color:#fff;text-decoration:none;font-size:16px;font-weight:500;opacity:.9;cursor:pointer;border-radius:12px;transition: all 0.3s ease}
.menu a:hover,.menu a.active{background:var(--blue-light);border-left:4px solid var(--gold);opacity:1;transform: translateX(5px);box-shadow:0 4px 12px rgba(0,0,0,0.15)}
.menu i{width:22px;text-align:center;font-size:18px}
.sidebar-footer{padding:12px 20px;font-size:13px;opacity:.7;border-top:1px solid rgba(255,255,255,.15);text-align:center}
.main{flex:1;display:flex;flex-direction:column}
.header{background:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.header h2{margin:0;font-size:20px;color:var(--blue)}
.content{padding:24px}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:30px}
.stat-card{background:var(--card);padding:20px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.08);border-top:4px solid var(--gold);transition: all 0.3s ease}
.stat-card:hover{transform: translateY(-5px);box-shadow:0 10px 25px rgba(0,0,0,0.1)}
.stat-card h4{margin:0 0 10px 0;color:#666;font-size:14px;text-transform:uppercase;letter-spacing:0.5px}
.stat-card p{margin:0;font-size:28px;font-weight:bold;color:var(--blue)}
.card{background:var(--card);border-radius:10px;padding:20px;box-shadow:0 6px 18px rgba(0,0,0,.08);margin-bottom:24px;border-left:4px solid var(--gold)}
.card h3{color:var(--blue);margin-top:0;padding-bottom:10px;border-bottom:2px solid #f0f0f0}
table{width:100%;border-collapse:collapse;font-size:14px;margin-top:15px}
th,td{padding:12px 15px;border-bottom:1px solid #eee;text-align:left}
th{background:#f0f3f8;color:var(--blue);font-weight:600;text-transform:uppercase;font-size:13px;letter-spacing:0.5px}
tr:hover{background-color:#f9f9f9}
.badge{padding:6px 12px;border-radius:20px;font-size:12px;color:#fff;font-weight:500;display:inline-block}
.paid{background:#28a745}.pending{background:#ffc107;color:#000}.confirmed{background:#28a745}.cancelled{background:#dc3545}
.btn{padding:8px 14px;background:var(--blue);color:#fff;border:none;border-radius:6px;font-size:13px;cursor:pointer;margin-right:5px;transition: all 0.2s ease;font-weight:500}
.btn:hover{opacity:0.9;transform:translateY(-2px)}
.btn.confirm{background:#28a745}.btn.cancel{background:#dc3545}.btn.view{background:#007B7F}
.footer{margin-top:auto;padding:14px;background:#fff;border-top:1px solid #ddd;text-align:center;font-size:13px;color:#666}
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;justify-content:center;align-items:center}
.modal-content{background:white;padding:30px;border-radius:12px;width:90%;max-width:400px;text-align:center;box-shadow:0 10px 30px rgba(0,0,0,0.2);animation:modalFadeIn 0.3s ease;border-top:4px solid var(--gold)}
@keyframes modalFadeIn{from{opacity:0;transform:translateY(-20px)}to{opacity:1;transform:translateY(0)}}
.modal-actions{display:flex;gap:15px;justify-content:center;margin-top:25px}
.btn-cancel{padding:12px 24px;background:#f1f1f1;color:#333;border:none;border-radius:8px;cursor:pointer;font-weight:600;transition: all 0.2s ease}
.btn-cancel:hover{background:#ddd}
.btn-logout{padding:12px 24px;background:#dc3545;color:white;border:none;border-radius:8px;cursor:pointer;font-weight:600;transition: all 0.2s ease}
.btn-logout:hover{background:#c82333}
.action-buttons {
    display: flex;
    gap: 8px;              
    flex-wrap: wrap;       
}
.action-buttons form {
    margin: 0;
}
.btn.danger { background:#dc3545; color:#fff; }
.badge {
  background: #111;
  color: #fff;
  padding: 2px 6px;
  font-size: 12px;
  border-radius: 4px;
  margin-left: 6px;
}

/* ===== PHONE BOOKING FORM STYLES ===== */
.phone-booking-form {
    background: var(--card);
    border-radius: 10px;
    padding: 25px;
    margin-top: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    border-left: 4px solid #4CAF50;
}

.phone-booking-form h3 {
    color: var(--blue);
    margin-top: 0;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.phone-booking-form h3 i {
    color: #4CAF50;
}

.phone-booking-form form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.phone-booking-form label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: #333;
    font-size: 14px;
}

.phone-booking-form input[type="text"],
.phone-booking-form input[type="number"],
.phone-booking-form input[type="date"],
.phone-booking-form input[type="time"],
.phone-booking-form select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: white;
}

.phone-booking-form input[type="text"]:focus,
.phone-booking-form input[type="number"]:focus,
.phone-booking-form input[type="date"]:focus,
.phone-booking-form input[type="time"]:focus,
.phone-booking-form select:focus {
    outline: none;
    border-color: var(--blue);
    box-shadow: 0 0 0 3px rgba(0, 31, 63, 0.1);
}

.phone-booking-form button[type="submit"] {
    grid-column: 1 / -1;
    background: #4CAF50;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 6px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.phone-booking-form button[type="submit"]:hover {
    background: #45a049;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(76, 175, 80, 0.3);
}

/* Success message styling */
.success-message {
    background: #d4edda;
    color: #155724;
    padding: 12px 15px;
    border-radius: 6px;
    border: 1px solid #c3e6cb;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* ===== MOBILE RESPONSIVENESS ===== */
@media (max-width: 768px) {
    body {
        flex-direction: column;
    }
    
    /* Sidebar mobile fixes */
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
    
    .sidebar.active {
        left: 0 !important;
    }
    
    /* Hamburger button */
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
    
    /* Adjust header for hamburger */
    .header {
        padding: 16px 24px 16px 70px !important;
        position: relative !important;
        z-index: 100 !important;
    }
    
    /* Hide clock on mobile */
    #clock {
        display: none !important;
    }
    
    /* Main content adjustments */
    .main {
        width: 100% !important;
        margin-left: 0 !important;
    }
    
    .content {
        padding: 20px 15px !important;
    }
    
    /* Stats cards grid */
    .stats {
        grid-template-columns: 1fr !important;
        gap: 15px !important;
    }
    
    /* Table scrolling */
    .card {
        overflow-x: auto !important;
    }
    
    table {
        min-width: 600px !important;
        display: block !important;
        width: 100% !important;
        overflow-x: auto !important;
        white-space: nowrap !important;
    }
    
    table th, table td {
        white-space: nowrap !important;
    }
    
    /* Action buttons */
    .action-buttons {
        flex-direction: column;
        gap: 5px;
    }
    
    .action-buttons .btn {
        width: 100%;
        margin-right: 0;
        margin-bottom: 5px;
    }
    
    /* Phone booking form adjustments */
    .phone-booking-form form {
        grid-template-columns: 1fr !important;
    }
    
    .phone-booking-form {
        padding: 20px !important;
    }
    
    /* Modal adjustments */
    .modal-content {
        width: 95% !important;
        max-width: 95% !important;
        margin: 10px !important;
        padding: 20px !important;
    }
    
    .modal-actions {
        flex-direction: column;
        gap: 10px;
    }
    
    .btn-cancel, .btn-logout {
        width: 100%;
    }
    
    /* Footer */
    .footer {
        padding: 12px !important;
        font-size: 12px !important;
    }
}

/* Overlay for sidebar on mobile */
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
</style>
</head>
<body>
<!-- SIDEBAR (UNCHANGED) --> 
<aside class="sidebar">
  <div class="brand">
    <img src="images/logo.jpg" alt="Logo">
    <span>Mr Cliff Tours<br><small style="font-size:14px;opacity:0.8;">Admin Panel</small></span>
  </div>
  
  <nav class="menu">
    <a class="active" data-section="dashboard"><i class="fa fa-gauge"></i> <span>Dashboard</span></a>
    <a data-section="bookings"><i class="fa fa-calendar-check"></i> <span>Bookings</span></a>
    <a data-section="payments"><i class="fa fa-credit-card"></i> <span>Payments</span></a>
    <a data-section="users"><i class="fa fa-users"></i> Users</a>
    <a data-section="trash"><i class="fa fa-trash"></i> Deleted Bookings</a>
    <a data-section="reviews"><i class="fa fa-star"></i> <span>Reviews</span></a>
    <a data-section="issues"><i class="fas fa-exclamation-circle"></i><span>Reported Issues</span></a>
    <a data-section="reports"><i class="fa fa-chart-line"></i> <span>Reports</span></a>
    <a data-section="referrals"><i class="fa fa-users-line"></i> <span>Referrals</span></a>
    <a href="#" id="logout-link"><i class="fa fa-right-from-bracket"></i> <span>Logout</span></a>
  </nav>
  <div class="sidebar-footer">© 2025 Mr Cliff Tours</div>
</aside>

<div class="main">
  <header class="header"><h2>Admin Dashboard</h2></header>
  <div class="content">
  
    <!-- DASHBOARD -->
    <div id="dashboard-section">
      <div class="stats">
        <div class="stat-card"><h4>Total Users</h4><p><?= $totalUsers ?></p></div>
        <div class="stat-card"><h4>Total Bookings</h4><p><?= $totalBookings ?></p></div>
        <div class="stat-card"><h4>Monthly Revenue</h4><p>R <?= number_format($monthlyRevenue,2) ?></p></div>
        <div class="stat-card"><h4>Pending Payments</h4><p><?= $pendingPayments ?></p></div>
        <div class="stat-card"><h4>Total Reviews</h4><p><?= $totalReviews ?></p></div>
        <div class="stat-card"><h4>Reported Issues</h4><p><?= $totalIssues ?></p></div>
        <div class="stat-card">
            <h4>Cancellation Fees</h4>
            <p>R <?= number_format($totalCancellationFees, 2) ?></p>
        </div>

        <!-- REFERRAL SUMMARY (DASHBOARD ONLY) -->
        <div class="card">
            <h3>Total Referrals</h3>
            <p><?= $totalReferrals ?></p>
        </div>
        <div class="card">
            <h3>Completed Referrals</h3>
            <p><?= $completedReferrals ?></p>
        </div>
        <div class="card">
            <h3>Rewarded Referrals</h3>
            <p><?= $rewardedReferrals ?></p>
        </div>
        <div class="card">
            <h3>Total Referral Earnings</h3>
            <p>R<?= number_format($totalReferralEarnings, 2) ?></p>
        </div>
      </div>
    </div>

    <!-- TRASH SECTION -->
    <div id="trash-section" style="display:none">
      <h3>Deleted Bookings (Trash)</h3>
      <table>
        <thead>
          <tr>
            <th>Ref</th>
            <th>User</th>
            <th>Pickup</th>
            <th>Destination</th>
            <th>Date</th>
            <th>Deleted At</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($deletedBookings as $b): ?>
          <tr>
            <td><?= $b['booking_ref'] ?></td>
            <td><?= $b['full_name'] ?></td>
            <td><?= $b['pickup'] ?></td>
            <td><?= $b['destination'] ?></td>
            <td><?= $b['travel_date'] ?></td>
            <td><?= $b['deleted_at'] ?></td>
            <td>
              <form method="POST" action="restore_booking.php" onsubmit="return confirm('Restore this booking?');">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <button class="btn confirm">Restore</button>
              </form>
              <form method="POST" action="delete_booking_permanent.php" onsubmit="return confirm('⚠ PERMANENTLY delete this booking? This cannot be undone.');">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <button class="btn cancel">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- BOOKINGS SECTION -->
    <div id="bookings-section" style="display:none">
      <h3>Bookings</h3>
      <table id="bookings-table">
        <thead>
          <tr>
            <th>Ref</th><th>User</th><th>Pickup</th><th>Destination</th>
            <th>Date</th><th>Status</th><th>Proof</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($recentBookings as $b): ?>
          <tr class="booking-row" data-id="<?= $b['id'] ?>"
              data-user="<?= htmlspecialchars($b['full_name'] ?? '') ?>"
              data-pickup="<?= htmlspecialchars($b['pickup'] ?? '') ?>"
              data-destination="<?= htmlspecialchars($b['destination'] ?? '') ?>"
              data-trip_type="<?= $b['trip_type'] ?? '' ?>"
              data-trip_time="<?= $b['trip_time'] ?? '' ?>"
              data-travel_date="<?= $b['travel_date'] ?? '' ?>"
              data-passengers="<?= $b['passengers'] ?? '' ?>"
              data-vehicle="<?= htmlspecialchars($b['vehicle_type'] ?? '') ?>"
              data-distance="<?= $b['distance_km'] ?? '' ?>"
              data-fare="<?= $b['fare'] ?? '' ?>"
              data-notes="<?= htmlspecialchars($b['notes'] ?? '') ?>"
              data-status="<?= $b['status'] ?? '' ?>"
              data-payment="<?= $b['payment_status'] ?? '' ?>"
              data-proof="<?= htmlspecialchars($b['proof_of_payment'] ?? '') ?>"
              data-trip_completed="<?= $b['trip_completed'] ?? 0 ?>"
          >
          <td><?= $b['booking_ref'] ?? '' ?></td>
          <td><?= $b['full_name'] ?? '' ?></td>
          <td><?= $b['pickup'] ?? '' ?></td>
          <td><?= $b['destination'] ?? '' ?></td>
          <td><?= $b['travel_date'] ?? '' ?></td>
          <td><?= ucfirst($b['status'] ?? '') ?></td>
          <td>
            <?php 
              $proof = $b['proof_of_payment'] ?? '';
              $proofPath = 'uploads/payments/' . $proof;
              if(!empty($proof) && file_exists($proofPath)):
                $ext = strtolower(pathinfo($proof, PATHINFO_EXTENSION));
                $allowedTypes = ['jpg','jpeg','png','gif','webp'];
                if(in_array($ext, $allowedTypes)):
            ?>
              <a href="<?= $proofPath ?>" target="_blank">
                <img src="<?= $proofPath ?>" alt="Proof" style="max-width:100px; max-height:100px; border-radius:5px;"/>
              </a>
            <?php else: ?>
              open
            <?php endif; ?>
            <?php else: ?>
              N/A
            <?php endif; ?>
          </td>
          <td>
            <div class="action-buttons">
              <a class="btn view" href="admin_booking_invoice.php?id=<?= $b['id'] ?>" target="_blank">Invoice</a>

              <?php if (($b['status'] ?? '') === 'pending'): ?>
                <form method="POST" action="approve_booking.php">
                  <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                  <input type="hidden" name="status" value="confirmed">
                  <button class="btn confirm">Approve</button>
                </form>

                <form method="POST" action="approve_booking.php" onsubmit="return confirm('Cancel this booking?');">
                  <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                  <input type="hidden" name="status" value="cancelled">
                  <button class="btn cancel">Cancel</button>
                </form>
              <?php endif; ?>

              <?php if (($b['status'] ?? '') === 'confirmed' && !($b['trip_completed'] ?? 0)): ?>
                <form method="POST" action="complete_trip.php" style="display:inline">
                  <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                  <button class="btn confirm">Complete Trip</button>
                </form>
              <?php endif; ?>

              <form method="POST" action="delete_booking.php" onsubmit="return confirm('Delete this booking?');">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <button class="btn cancel">Delete</button>
              </form>
            </div>
          </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      
      <!-- PHONE BOOKING FORM WITH STYLES -->
      <div class="phone-booking-form">
        <h3><i class="fa fa-phone"></i> Create Phone Booking</h3>
        
        <?php if (isset($success)): ?>
            <div class="success-message">
                <i class="fa fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>
        
        <form method="post">
          <div>
            <label>Customer Phone</label>
            <input type="text" name="phone" required placeholder="Caller phone number">
          </div>
          
          <div>
            <label>Full Name</label>
            <input type="text" name="full_name" required>
          </div>
          
          <div>
            <label>Trip Type</label>
            <select name="trip_type" required>
              <option value="Airport">Airport</option>
              <option value="Local">Local</option>
              <option value="Cross-border">Cross-border</option>
              <option value="Custom">Custom</option>
            </select>
          </div>
          
          <div>
            <label>Vehicle</label>
            <select name="vehicle_type" required>
              <option value="Economy Sedan">Economy Sedan</option>
              <option value="C-Class">C-Class</option>
              <option value="C-Class Executive">C-Class Executive</option>
              <option value="GLE">GLE</option>
              <option value="7-Seater">7-Seater</option>
            </select>
          </div>
          
          <div>
            <label>Pickup</label>
            <input type="text" name="pickup" required>
          </div>
          
          <div>
            <label>Destination</label>
            <input type="text" name="destination" required>
          </div>
          
          <div>
            <label>Distance (KM)</label>
            <input type="number" name="distance_km" step="0.1" required>
          </div>
          
          <div>
            <label>Travel Date</label>
            <input type="date" name="trip_date" required>
          </div>
          
          <div>
            <label>Trip Time</label>
            <input type="time" name="trip_time" required>
          </div>
          
          <div>
            <label>Passengers</label>
            <input type="number" name="passengers" min="1" required>
          </div>
          
          <button type="submit" name="phone_booking">
            <i class="fa fa-plus-circle"></i> Create Booking
          </button>
        </form>
      </div>
    </div>

    <!-- LOGOUT MODAL -->
    <div id="logout-modal" class="modal-overlay">
      <div class="modal-content">
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to logout?</p>
        <div class="modal-actions">
          <button class="btn-cancel" onclick="closeLogoutModal()">Cancel</button>
          <button class="btn btn-logout" onclick="confirmLogout()">Logout</button>
        </div>
      </div>
    </div>

    <!-- BOOKING DETAILS MODAL -->
    <div id="booking-modal" class="modal-overlay">
      <div class="modal-content">
        <h3>Booking Details</h3>
        <div id="booking-details"></div>
        <div class="modal-actions">
          <button class="btn-cancel" onclick="closeModal()">Close</button>
        </div>
      </div>
    </div>

    <!-- REPORTS SECTION -->
    <div id="reports-section" style="display:none">
      <h3>Reports</h3>
      <div class="card">
        <h4>Overview</h4>
        <p>Total Users: <span id="report-total-users"><?= $totalUsers ?></span></p>
        <p>Total Bookings: <span id="report-total-bookings"><?= $totalBookings ?></span></p>
        <p>Monthly Revenue: R <span id="report-monthly-revenue"><?= number_format($monthlyRevenue,2) ?></span></p>
        <p>Pending Payments: <span id="report-pending-payments"><?= $pendingPayments ?></span></p>
        <p>Total Reviews: <span id="report-total-reviews"><?= count($reviews) ?></span></p>
        <p>Total Reported Issues: <span id="report-total-issues"><?= count($issues) ?></span></p>
      </div>

      <div class="card">
        <h4>Bookings by Status</h4>
        <table>
          <thead><tr><th>Status</th><th>Count</th></tr></thead>
          <tbody>
          <?php
            $statuses = ['pending', 'confirmed', 'cancelled'];
            foreach ($statuses as $status):
                $count = $pdo->query("SELECT COUNT(*) FROM booking WHERE status='$status' AND deleted_at IS NULL")->fetchColumn();
          ?>
          <tr>
            <td><?= ucfirst($status) ?></td>
            <td><?= $count ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="card">
        <h4>Revenue by Vehicle Type</h4>
        <table>
          <thead><tr><th>Vehicle Type</th><th>Total Revenue</th></tr></thead>
          <tbody>
          <?php
            $vehicles = $pdo->query("SELECT DISTINCT vehicle_type FROM booking")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($vehicles as $v):
                $rev = $pdo->query("SELECT IFNULL(SUM(fare),0) FROM booking WHERE vehicle_type='$v' AND status='confirmed' AND payment_status='paid' AND deleted_at IS NULL")->fetchColumn();
          ?>
          <tr>
            <td><?= htmlspecialchars($v) ?></td>
            <td>R <?= number_format($rev,2) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- REFERRALS SECTION -->
    <div id="referrals-section" style="display:none">
      <h3>Referral Management</h3>

      <?php if (empty($referrals)): ?>
          <p>No referrals found.</p>
      <?php else: ?>
      <table>
      <thead>
        <tr>
          <th>Referrer</th>
          <th>Referred User</th>
          <th>Reward (R)</th>
          <th>Status</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($referrals as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['referrer_name']) ?></td>
          <td><?= htmlspecialchars($r['referred_name']) ?></td>
          <td>R <?= number_format($r['reward_amount'] ?? 0, 2) ?></td>
          <td>
            <span class="badge 
                <?= $r['status'] === 'pending' ? 'pending' : 
                    ($r['status'] === 'completed' ? 'confirmed' : 'paid') ?>">
                <?= ucfirst($r['status']) ?>
            </span>
          </td>
          <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
          <td>
            <?php if ($r['status'] === 'completed'): ?>
                <form method="POST" action="mark_referral_rewarded.php"
                      onsubmit="return confirm('Mark this referral as rewarded?');">
                    <input type="hidden" name="referral_id" value="<?= $r['id'] ?>">
                    <button class="btn confirm">Mark Rewarded</button>
                </form>
            <?php else: ?>
                —
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      </table>
      <?php endif; ?>
    </div>

   

    <!-- ISSUES SECTION -->
    <div id="issues-section" style="display:none">
      <h3>Reported Issues</h3>
      <?php if (empty($issues)): ?>
        <p>No reported issues.</p>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>User</th>
            <th>Email</th>
            <th>Subject</th>
            <th>Message</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($issues as $i): ?>
          <tr>
            <td><?= htmlspecialchars($i['full_name']) ?></td>
            <td><?= htmlspecialchars($i['email']) ?></td>
            <td><?= htmlspecialchars($i['subject'] ?? 'General') ?></td>
            <td><?= nl2br(htmlspecialchars($i['message'])) ?></td>
            <td>
              <span class="badge <?= strtolower($i['status']) === 'open' ? 'pending' : 'paid' ?>">
                <?= ucfirst($i['status']) ?>
              </span>
            </td>
            <td><?= date('d M Y H:i', strtotime($i['created_at'])) ?></td>
            <td class="action-buttons">
              <?php if (strtolower($i['status']) === 'open'): ?>
                <form method="POST" action="update_issue_status.php">
                  <input type="hidden" name="issue_id" value="<?= $i['id'] ?>">
                  <input type="hidden" name="status" value="In Progress">
                  <button class="btn view">In Progress</button>
                </form>
                <form method="POST" action="update_issue_status.php">
                  <input type="hidden" name="issue_id" value="<?= $i['id'] ?>">
                  <input type="hidden" name="status" value="Resolved">
                  <button class="btn confirm">Resolve</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    
    <div id="reviews-section" style="display:none">
      <h3>User Reviews</h3>
      <?php if (empty($reviews)): ?>
        <p>No reviews yet.</p>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Rating</th>
            <th>Comment</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($reviews as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= str_repeat('⭐', (int)$r['rating']) ?> (<?= $r['rating'] ?>/5)</td>
            <td><?= nl2br(htmlspecialchars($r['comment'] ?? '')) ?></td>
            <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td>
              <form method="POST" action="delete_review.php" onsubmit="return confirm('Delete this review?');">
                <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                <button class="btn danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <div id="users-section" style="display:none">
      <h3>Users</h3>
      <table>
        <thead>
          <tr>
            <th>Full Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= htmlspecialchars($u['full_name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['phone']) ?></td>
            <td><?= $u['status'] === 'blocked' ? '🚫 Blocked' : '✅ Active' ?></td>
            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['status'] === 'active'): ?>
                <form method="POST" action="block_user.php" style="display:inline" onsubmit="return confirm('Block this user?');">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button class="btn cancel">Block</button>
                </form>
              <?php else: ?>
                <form method="POST" action="unblock_user.php" style="display:inline" onsubmit="return confirm('Unblock this user?');">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button class="btn confirm">Unblock</button>
                </form>
              <?php endif; ?>
              <form method="POST" action="delete_user.php" style="display:inline" onsubmit="return confirm('Delete this user?');">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button class="btn danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div id="payments-section" style="display:none">
      <h3>Payments</h3>
      <table>
        <thead>
          <tr><th>Ref</th><th>User</th><th>Amount</th><th>Status</th><th>Date</th></tr>
        </thead>
        <tbody>
        <?php foreach($payments as $p): ?>
          <tr>
            <td><?= $p['booking_ref'] ?></td>
            <td><?= $p['full_name'] ?></td>
            <td>R <?= number_format($p['amount'],2) ?></td>
            <td><?= ucfirst($p['status']) ?></td>
            <td><?= $p['created_at'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', () => {
  const menuLinks = document.querySelectorAll('.menu a[data-section]');
  const sections = document.querySelectorAll('[id$="-section"]');

  // Hide all sections and show dashboard by default
  sections.forEach(s => s.style.display = 'none');
  const defaultSection = document.getElementById('dashboard-section');
  if(defaultSection) defaultSection.style.display = 'block';

  // Set dashboard as active menu
  menuLinks.forEach(link => link.classList.remove('active'));
  const dashboardLink = document.querySelector('.menu a[data-section="dashboard"]');
  if(dashboardLink) dashboardLink.classList.add('active');

  
  menuLinks.forEach(link => {
    link.addEventListener('click', e => {
      e.preventDefault();

      // Hide all sections
      sections.forEach(s => s.style.display = 'none');

      // Remove active class from all links
      menuLinks.forEach(l => l.classList.remove('active'));

      // Show target section
      const targetSection = document.getElementById(link.dataset.section + '-section');
      if(targetSection) targetSection.style.display = 'block';

      // Set active class
      link.classList.add('active');
    });
  });

  // Booking modal
  const modal = document.getElementById('booking-modal');
  const detailsDiv = document.getElementById('booking-details');

  document.querySelectorAll('.booking-row').forEach(row => {
    row.addEventListener('click', e => {
      if(['button','a'].includes(e.target.tagName.toLowerCase())) return;

      const data = row.dataset;
      const safe = (val, fallback='N/A') => val && val.trim() !== '' ? val : fallback;

      detailsDiv.innerHTML = `
        <p><strong>User:</strong> ${safe(data.user)}</p>
        <p><strong>Pickup:</strong> ${safe(data.pickup)}</p>
        <p><strong>Destination:</strong> ${safe(data.destination)}</p>
        <p><strong>Trip Type:</strong> ${safe(data.trip_type)}</p>
        <p><strong>Trip Time:</strong> ${safe(data.trip_time)}</p>
        <p><strong>Travel Date:</strong> ${safe(data.travel_date)}</p>
        <p><strong>Passengers:</strong> ${safe(data.passengers)}</p>
        <p><strong>Vehicle Type:</strong> ${safe(data.vehicle)}</p>
        <p><strong>Distance (km):</strong> ${safe(data.distance)}</p>
        <p><strong>Fare:</strong> R ${safe(parseFloat(data.fare).toFixed(2), '0.00')}</p>
        <p><strong>Notes:</strong> ${safe(data.notes)}</p>
        <p><strong>Status:</strong> ${safe(data.status)}</p>
        <p><strong>Payment Status:</strong> ${safe(data.payment)}</p>
        <p><strong>Proof:</strong> ${data.proof ? `<a href='uploads/payments/${data.proof}' target='_blank'>View</a>` : 'N/A'}</p>
        <p><strong>Trip Completed:</strong> ${data.trip_completed === '1' ? 'Yes' : 'No'}</p>
      `;
      modal.style.display = 'flex';
    });
  });

  // Close booking modal
  window.closeModal = () => modal.style.display = 'none';

  // Logout modal
  const logoutModal = document.getElementById('logout-modal');
  document.getElementById('logout-link').addEventListener('click', e => {
    e.preventDefault();
    logoutModal.style.display = 'flex';
  });

  window.closeLogoutModal = () => logoutModal.style.display = 'none';
  window.confirmLogout = () => window.location.href = 'index.php';

  logoutModal.addEventListener('click', e => {
    if(e.target === logoutModal) closeLogoutModal();
  });

  // Auto-update dashboard stats
  let lastCheckStats = new Date().toISOString();
  setInterval(() => {
    fetch('check_dashboard_updates.php?last=' + lastCheckStats)
      .then(res => res.json())
      .then(data => {
        if(data.totalUsers !== undefined){
          document.querySelector('#dashboard-section .stat-card:nth-child(1) p').textContent = data.totalUsers;
          document.querySelector('#dashboard-section .stat-card:nth-child(2) p').textContent = data.totalBookings;
          document.querySelector('#dashboard-section .stat-card:nth-child(3) p').textContent = 'R ' + parseFloat(data.monthlyRevenue).toFixed(2);
          document.querySelector('#dashboard-section .stat-card:nth-child(4) p').textContent = data.pendingPayments;
          document.querySelector('#dashboard-section .stat-card:nth-child(5) p').textContent = data.totalReviews;
          document.querySelector('#dashboard-section .stat-card:nth-child(6) p').textContent = data.totalIssues;
        }
        lastCheckStats = new Date().toISOString();
      });
  }, 5000);
});
</script>

</body>
</html>