<?php

error_reporting(0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ob_start();


session_start();
require_once 'db.php';
require_once 'fpdf/fpdf.php';


require_once 'phpqrcode/qrlib.php';


if (empty($_SESSION['is_admin']) || !isset($_GET['id'])) {
    ob_end_clean();
    exit('Unauthorized');
}

$bookingId = (int)$_GET['id'];


$stmt = $pdo->prepare("
    SELECT b.*, u.full_name, u.phone, u.email
    FROM booking b
    JOIN users u ON u.id = b.user_id
    WHERE b.id = ?
      AND b.status IN ('confirmed','in_progress','completed')
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    ob_end_clean();
    exit('Booking not found');
}


class PDF extends FPDF {

    function Footer() {
        $this->SetY(-18);
        $this->SetFont('Arial','I',10);
        $this->SetTextColor(100,100,100);
        $this->Cell(0,10,'Mr Cliff Tours | comfort | safety | experience',0,0,'C');
    }

    function TableRow($label, $value, $wLabel, $wValue) {

        $lineHeight = 8;
        $x = $this->GetX();
        $y = $this->GetY();

       
        $this->SetXY($x + $wLabel, $y);
        $this->MultiCell($wValue, $lineHeight, $value, 0);
        $rowHeight = $this->GetY() - $y;

 
        $this->SetXY($x, $y);
        $this->MultiCell($wLabel, $rowHeight, $label, 1);

       
        $this->SetXY($x + $wLabel, $y);
        $this->MultiCell($wValue, $lineHeight, $value, 1);

     
        $this->SetY($y + $rowHeight);
    }
}


$pdf = new PDF();
$pdf->SetAutoPageBreak(true, 30);
$pdf->AddPage();

$pdf->SetFont('Arial','B',10);
$pdf->SetTextColor(0,31,63);
$pdf->SetXY(130,10);
$pdf->Cell(70,5,'Email: info@mrclifftours.co.za',0,1,'R');
$pdf->SetX(130);
$pdf->Cell(70,5,'Mr Cliff Tours (Pty) Ltd',0,1,'R');
$pdf->SetX(130);
$pdf->Cell(70,5,'Reg #: 2025/123456/07',0,1,'R');

$pdf->Ln(20);
$pdf->SetFont('Arial','B',20);
$pdf->Cell(0,10,'Mr Cliff Tours',0,1,'C');

$pdf->SetFont('Arial','I',11);
$pdf->SetTextColor(100,100,100);
$pdf->Cell(0,6,'comfort - safety - experience',0,1,'C');

$pdf->Ln(8);
$pdf->SetFont('Arial','B',18);
$pdf->SetTextColor(0,31,63);
$pdf->Cell(0,10,'Booking Invoice',0,1,'C');
$pdf->Ln(6);

$pdf->SetFont('Arial','B',12);
$pdf->SetFillColor(0,31,63);
$pdf->SetTextColor(255,255,255);

$wLabel = 50;
$wValue = 130;

$pdf->Cell($wLabel,10,'Field',1,0,'C',true);
$pdf->Cell($wValue,10,'Details',1,1,'C',true);

$pdf->SetFont('Arial','',12);
$pdf->SetTextColor(0,0,0);

$data = [
    'Client Name' => $booking['full_name'],
    'Email'       => $booking['email'],
    'Phone'       => $booking['phone'],
    'Booking Ref' => $booking['booking_ref'],
    'From'        => $booking['pickup'],
    'To'          => $booking['destination'],
    'Date'        => $booking['travel_date'],
    'Time'        => substr($booking['trip_time'],0,5),
    'Vehicle'     => $booking['vehicle_type'],
    'Passengers'  => $booking['passengers'],
    'Status'      => ucfirst($booking['status'])
];

foreach ($data as $label => $value) {
    $pdf->TableRow($label, (string)$value, $wLabel, $wValue);
}


$qrFile = sys_get_temp_dir() . '/qr_' . uniqid() . '.png';
@QRcode::png('https://www.mrclifftours.co.za', $qrFile, QR_ECLEVEL_L, 4, 2);

$pdf->Ln(12);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,8,'Scan to visit our website',0,1,'C');

$qrSize = 40;
$x = ($pdf->GetPageWidth() - $qrSize) / 2;
$pdf->Image($qrFile, $x, $pdf->GetY(), $qrSize);
@unlink($qrFile);


ob_end_clean();
$pdf->Output('I','Booking-'.$booking['booking_ref'].'.pdf');
exit;
