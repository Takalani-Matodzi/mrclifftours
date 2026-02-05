<?php
require_once 'db.php';

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM booking WHERE deleted_at IS NULL")->fetchColumn();
$monthlyRevenue = $pdo->query("
    SELECT IFNULL(SUM(fare),0) 
    FROM booking 
    WHERE status='confirmed' 
      AND payment_status='paid' 
      AND MONTH(updated_at)=MONTH(CURRENT_DATE())
      AND deleted_at IS NULL
")->fetchColumn();
$pendingPayments = $pdo->query("SELECT COUNT(*) FROM booking WHERE payment_status != 'paid' AND deleted_at IS NULL")->fetchColumn();
$totalReviews = $pdo->query("SELECT COUNT(*) FROM ratings")->fetchColumn();
$totalIssues = $pdo->query("SELECT COUNT(*) FROM reported_issues")->fetchColumn();

echo json_encode(compact(
    'totalUsers', 
    'totalBookings', 
    'monthlyRevenue', 
    'pendingPayments',
    'totalReviews',
    'totalIssues'
));
