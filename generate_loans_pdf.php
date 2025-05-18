<?php
session_start();
require('fpdf186/fpdf.php');
include 'connect.php';

if (!isset($_SESSION['worker'])) {
    echo "<script>alert('Please log in first.'); window.location.href='index.php';</script>";
    exit;
}

$client_id = $_SESSION['worker'];

// Fetch loan data including client names, total_repayment and daily_payment
$query = "SELECT c.surname, c.fname, l.loan_type, l.amount, l.repayment_period, l.purpose, l.total_repayment, l.daily_payment, l.status, l.application_date 
          FROM loan_applications l
          INNER JOIN clients1 c ON l.client_id = c.id
          WHERE l.staff_registrar_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$result = $stmt->get_result();

// Create PDF
$pdf = new FPDF('L'); // Landscape mode for more columns
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Loan Applications Report', 0, 1, 'C');
$pdf->Ln(5);

// Table Header
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(10, 10, 'S/NO', 1);  // Added S/NO column
$pdf->Cell(35, 10, 'Client Name', 1);  // Added Client Name column
$pdf->Cell(30, 10, 'Type', 1);
$pdf->Cell(30, 10, 'Amount (TZS)', 1);
$pdf->Cell(30, 10, 'Repayment', 1);
$pdf->Cell(35, 10, 'Purpose', 1);
$pdf->Cell(35, 10, 'Total Repayment', 1);
$pdf->Cell(30, 10, 'Daily Payment', 1);
$pdf->Cell(25, 10, 'Status', 1);
$pdf->Cell(38, 10, 'Date', 1);  // Increased width for Date column
$pdf->Ln();

// Table Body
$pdf->SetFont('Arial', '', 10);
$counter = 1;  // Counter for serial number
while ($row = $result->fetch_assoc()) {
    // Concatenate surname and first name for client name
    $client_name = $row['surname'] . ' ' . $row['fname'];

    // Adding Serial Number to each row
    $pdf->Cell(10, 10, $counter++, 1);  // S/NO
    $pdf->Cell(35, 10, $client_name, 1);  // Client Name
    $pdf->Cell(30, 10, $row['loan_type'], 1);
    $pdf->Cell(30, 10, number_format($row['amount'], 2), 1);
    $pdf->Cell(30, 10, $row['repayment_period'] . ' days', 1);
    $pdf->Cell(35, 10, substr($row['purpose'], 0, 30), 1);
    $pdf->Cell(35, 10, number_format($row['total_repayment'], 2), 1);
    $pdf->Cell(30, 10, number_format($row['daily_payment'], 2), 1);
    $pdf->Cell(25, 10, $row['status'], 1);

    // Adjusting font size for date column
    $pdf->SetFont('Arial', '', 9); // Smaller font for the Date column
    $pdf->Cell(38, 10, date('d M Y', strtotime($row['application_date'])), 1);
    $pdf->SetFont('Arial', '', 10); // Reset font size for next columns
    
    $pdf->Ln();
}

$pdf->Output('I', 'Loan_Applications_Report.pdf');
?>
