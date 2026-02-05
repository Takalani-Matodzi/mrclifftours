<?php
session_start();
require 'db.php';

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE user_id=? AND created_at > NOW() - INTERVAL 10 SECOND");
$stmt->execute([$userId]);
$newBooking = $stmt->fetchColumn() > 0 ? true : false;

echo json_encode(['newBooking'=>$newBooking]);
