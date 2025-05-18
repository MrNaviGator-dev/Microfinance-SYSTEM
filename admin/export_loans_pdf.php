<?php
require('fpdf186/fpdf.php'); // hakikisha path ni sahihi

$conn = new mysqli("localhost", "root", "", "2025");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT la.*, 
        c1.fname AS client_fname, c1.surname AS client_lname,
        s.fname AS staff_fname, s.lname AS staff_lname
        FROM loan_applications la
        JOIN clients1 c1 ON la.client_id = c1.id
        JOIN staffs s ON la.staff_registrar_id = s.id";

$result = $conn->query($sql);

$pdf = new FPDF();
$pdf->AddPage('L');
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, 'All Loan Applications Report', 0, 1, 'C');
$pdf->Ln(5);

// Table Header
$pdf->SetFont('Arial', 'B', 10);
$headers = ['S/NO', 'Client Name', 'Registrar', 'Loan Type', 'Amount', 'Period', 'Purpose', 'Total', 'Daily', 'Status'];
foreach ($headers as $col) {
    $pdf->Cell(30, 8, $col, 1);
}
$pdf->Ln();

// Table Body
$pdf->SetFont('Arial', '', 9);
$count = 1;
while ($row = $result->fetch_assoc()) {
    $pdf->Cell(30, 8, $count++, 1);
    $pdf->Cell(30, 8, $row['client_fname'] . ' ' . $row['client_lname'], 1);
    $pdf->Cell(30, 8, $row['staff_fname'] . ' ' . $row['staff_lname'], 1);
    $pdf->Cell(30, 8, $row['loan_type'], 1);
    $pdf->Cell(30, 8, number_format($row['amount'], 2), 1);
    $pdf->Cell(30, 8, $row['repayment_period'] . ' days', 1);
    $pdf->Cell(30, 8, $row['purpose'], 1);
    $pdf->Cell(30, 8, number_format($row['total_repayment'], 2), 1);
    $pdf->Cell(30, 8, number_format($row['daily_payment'], 2), 1);
    $pdf->Cell(30, 8, $row['status'], 1);
    $pdf->Ln();
}

$pdf->Output('D', 'loan_applications.pdf');
$conn->close();
?>
