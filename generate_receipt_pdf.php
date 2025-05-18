<?php
require('fpdf186/fpdf.php');

class ReceiptPDF extends FPDF {
    function Header() {
        // Header with company info
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 6, 'LOAN RECEIPT', 0, 1, 'C');
        
        // Company contact and location
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, 'Email: info@loaninst.co.tz', 0, 1, 'C');
        $this->Cell(0, 4, 'Location: Mianzini, Arusha', 0, 1, 'C');
        
        // Receipt number and date
        $this->Cell(0, 4, 'Receipt #: ' . date('Ymd') . sprintf('%04d', rand(1, 9999)), 0, 1, 'C');
        $this->Cell(0, 4, date('d/m/Y H:i'), 0, 1, 'C');
        
        // Add logo after date
        if (file_exists('images/receipt_logo.jpg')) {
            $this->Ln(2); // Small space before logo
            $this->Image('images/receipt_logo.jpg', 25, $this->GetY(), 30); // center the 30mm wide logo
            $this->Ln(22); // Space after logo for next content
        }
        
        // Separator line
        $this->Line(10, $this->GetY(), 70, $this->GetY());
    }
}

// Get data from POST request
$clientName = $_POST['clientName'] ?? '';
$phoneNumber = $_POST['phoneNumber'] ?? '';
$loanType = $_POST['loanType'] ?? '';
$amount = $_POST['amount'] ?? '';
$repaymentPeriod = $_POST['repaymentPeriod'] ?? '';
$totalRepayment = $_POST['totalRepayment'] ?? '';
$dailyPayment = $_POST['dailyPayment'] ?? '';
$applicationDate = $_POST['applicationDate'] ?? '';

// Create PDF
$pdf = new ReceiptPDF('P', 'mm', array(80, 150)); // Receipt size paper
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);

// Client Info
$pdf->SetFont('Arial', '', 8);
$pdf->Ln(2);
$pdf->Cell(15, 4, 'Client:', 0);
$pdf->Cell(45, 4, $clientName, 0, 1);
$pdf->Cell(15, 4, 'Phone:', 0);
$pdf->Cell(45, 4, $phoneNumber, 0, 1);
$pdf->Cell(15, 4, 'Date:', 0);
$pdf->Cell(45, 4, $applicationDate, 0, 1);

// Separator line
$pdf->Ln(1);
$pdf->Line(10, $pdf->GetY(), 70, $pdf->GetY());
$pdf->Ln(2);

// Loan Details
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 4, 'LOAN DETAILS', 0, 1, 'C');
$pdf->Ln(1);

$pdf->SetFont('Arial', '', 8);

// Function to add a row
function addRow($pdf, $label, $value) {
    $pdf->Cell(35, 4, $label, 0);
    $pdf->Cell(25, 4, $value, 0, 1, 'R');
}

// Add loan details rows
addRow($pdf, 'Loan Type:', $loanType);
addRow($pdf, 'Amount:', $amount);
addRow($pdf, 'Repayment Period:', $repaymentPeriod);
addRow($pdf, 'Total Repayment:', $totalRepayment);
addRow($pdf, 'Daily Payment:', $dailyPayment);

// Bottom separator
$pdf->Ln(1);
$pdf->Line(10, $pdf->GetY(), 70, $pdf->GetY());
$pdf->Ln(2);

// Footer
$pdf->SetFont('Arial', '', 7);
$pdf->Cell(0, 3, 'Thank you for your business!', 0, 1, 'C');
$pdf->Cell(0, 3, 'Keep this receipt for your records', 0, 1, 'C');

// Output PDF
$pdf->Output('D', 'loan_receipt.pdf');
