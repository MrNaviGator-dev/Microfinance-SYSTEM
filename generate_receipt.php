<?php
require('fpdf186/fpdf.php');
require_once 'connect.php';

// Helper function to convert numbers to words
function numberToWords($number) {
    $ones = array(
        0 => '', 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five',
        6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine', 10 => 'ten',
        11 => 'eleven', 12 => 'twelve', 13 => 'thirteen', 14 => 'fourteen',
        15 => 'fifteen', 16 => 'sixteen', 17 => 'seventeen', 18 => 'eighteen',
        19 => 'nineteen'
    );
    $tens = array(
        0 => '', 2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty',
        6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety'
    );
    $hundreds = array(
        'hundred', 'thousand', 'million', 'billion', 'trillion',
        'quadrillion', 'quintillion'
    );

    if ($number == 0) return 'zero';

    $number = number_format($number, 2, '.', ',');
    $numArr = explode('.', $number);
    $wholeNum = $numArr[0];
    $decNum = $numArr[1];
    $whole_arr = array_reverse(explode(',', $wholeNum));
    krsort($whole_arr);
    $return = '';

    foreach ($whole_arr as $key => $i) {
        if ($i < 20) {
            $return .= $ones[$i];
        } elseif ($i < 100) {
            $return .= $tens[substr($i, 0, 1)];
            if (substr($i, 1, 1) > 0) {
                $return .= '-' . $ones[substr($i, 1, 1)];
            }
        } else {
            $return .= $ones[substr($i, 0, 1)] . ' ' . $hundreds[0];
            if (substr($i, 1, 1) > 0) {
                $return .= ' and ' . $tens[substr($i, 1, 1)];
                if (substr($i, 2, 1) > 0) {
                    $return .= '-' . $ones[substr($i, 2, 1)];
                }
            } elseif (substr($i, 2, 1) > 0) {
                $return .= ' and ' . $ones[substr($i, 2, 1)];
            }
        }
        if ($key > 0) {
            $return .= ' ' . $hundreds[$key] . ' ';
        }
    }

    if ($decNum > 0) {
        $return .= ' and ' . $decNum . '/100';
    }

    return trim($return);
}

// Start output buffering
ob_start();

$payment_id = isset($_GET['payment_id']) ? $_GET['payment_id'] : 0;

if (!$payment_id) {
    die("Payment ID not provided.");
}

// Fetch payment and client details
$query = "SELECT 
    p.id,
    p.amount as payment_amount,
    p.payment_date,
    p.receipt_number,
    p.payment_method,
    c.Id as client_id,
    c.fname,
    c.surname,
    c.phoneNumber,
    l.daily_payment,
    l.application_date,
    l.total_repayment,
    (SELECT CONCAT(t.fname, ' ', t.lname) FROM team_members t WHERE t.id = l.staff_registrar_id) as loan_registrar
FROM payments p
INNER JOIN clients1 c ON p.client_id = c.Id
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE p.id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $payment_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result === false) {
    die('Error getting result: ' . mysqli_stmt_error($stmt));
}

if (mysqli_num_rows($result) === 0) {
    die('Receipt not found');
}

$payment = mysqli_fetch_assoc($result);
if ($payment === false) {
    die('Error fetching payment data');
}

// Calculate total paid amount correctly
$query_total_paid = "SELECT SUM(amount) as total_paid FROM payments WHERE client_id = ?";
$stmt_total = mysqli_prepare($conn, $query_total_paid);
mysqli_stmt_bind_param($stmt_total, 'i', $payment['client_id']);
mysqli_stmt_execute($stmt_total);
$result_total = mysqli_stmt_get_result($stmt_total);
$total_data = mysqli_fetch_assoc($result_total);
$payment['total_paid'] = $total_data['total_paid'] ?? 0;

// Clear any existing output
ob_clean();

// Create PDF with modern style design
class ReceiptPDF extends FPDF {
    function Header() {
        // Modern header with gradient-like effect
        $this->SetFillColor(25, 118, 210); // Nice blue header (#1976d2)
        $this->Rect(0, 0, 80, 18, 'F');
        $this->SetFillColor(33, 150, 243); // Slightly lighter blue for inner header (#2196f3)
        $this->Rect(0, 14, 80, 4, 'F');
        
        // Company name and details in white (without logo)
        $this->SetTextColor(255, 255, 255); // White text
        $this->SetXY(10, 3); // Adjusted position now that there's no logo
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(60, 5, 'LOAN INSTITUTION', 0, 1, 'C');
        $this->SetX(10);
        $this->SetFont('Arial', '', 6);
        $this->Cell(60, 3, 'Email: info@loaninst.co.tz', 0, 1, 'C');
        $this->SetX(10);
        $this->Cell(60, 3, 'Location: Mianzini, Arusha', 0, 1, 'C');
        
        // Reset text color for rest of document
        $this->SetTextColor(0, 0, 0);
        $this->Ln(4);
    }
    
    function Footer() {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        // Colored footer background
        $this->SetFillColor(227, 242, 253); // Very light blue background (#e3f2fd)
        $this->Rect(0, $this->GetY(), 80, 15, 'F');
        // Footer text
        $this->SetTextColor(25, 118, 210); // Nice blue text (#1976d2)
        $this->SetFont('Arial', 'B', 6);
        $this->Cell(80, 4, 'Thank you for choosing us!', 0, 1, 'C');
        $this->SetFont('Arial', '', 5);
        $this->Cell(80, 3, 'This is an official receipt from Loan Institution', 0, 1, 'C');
        $this->Cell(80, 3, date('d/m/Y H:i:s'), 0, 0, 'C');
        // Reset text color
        $this->SetTextColor(0, 0, 0);
    }
}

// Create receipt with modern dimensions
$pdf = new ReceiptPDF('P', 'mm', array(80, 190));
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 15); // Margin for footer

// Receipt Details with modern blue theme
$pdf->SetFillColor(25, 118, 210); // Nice blue background (#1976d2)
$pdf->SetTextColor(255, 255, 255); // White text
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, 'PAYMENT RECEIPT', 0, 1, 'C', true);
$pdf->SetTextColor(0, 0, 0); // Reset text color

// Receipt number and date with clean, modern look
$pdf->SetFont('Arial', '', 8);
$pdf->SetDrawColor(200, 200, 200); // Light gray borders

// Receipt number with clean styling
$pdf->Cell(25, 5, 'Receipt #:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, $payment['receipt_number'], 'TB', 1, 'L');

// Date with clean styling
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(25, 5, 'Date:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, date('d/m/Y H:i', strtotime($payment['payment_date'])), 'TB', 1, 'L');
$pdf->Ln(2);

// Client Details with blue accent theme
$pdf->SetDrawColor(25, 118, 210); // Nice blue border (#1976d2)
$pdf->SetFillColor(33, 150, 243); // Lighter blue (#2196f3)
$pdf->SetTextColor(255, 255, 255); // White text for header
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, 'CLIENT DETAILS', 1, 1, 'C', true);

// Reset text color for data
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 8);

// Modern table style without alternating colors
$pdf->SetDrawColor(200, 200, 200); // Light gray borders
$pdf->SetFillColor(245, 245, 245); // Very light gray background

// Client name with consistent styling
$pdf->Cell(20, 5, 'Name:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, $payment['fname'] . ' ' . $payment['surname'], 'TB', 1, 'L');

// Phone with consistent styling
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(20, 5, 'Phone:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, $payment['phoneNumber'], 'TB', 1, 'L');
$pdf->Ln(2);

// Payment Details with matching blue theme
$pdf->SetFillColor(33, 150, 243); // Lighter blue (#2196f3)
$pdf->SetTextColor(255, 255, 255); // White text for header
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, 'PAYMENT DETAILS', 1, 1, 'C', true);

// Reset text color for data
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 8);

// Modern clean table style with nicer borders
$pdf->SetDrawColor(187, 222, 251); // Light blue borders (#bbdefb)

// Amount paid with attractive blue color
$pdf->Cell(25, 5, 'Amount Paid:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetTextColor(25, 118, 210); // Nice blue text (#1976d2)
$pdf->Cell(0, 5, 'TSH ' . number_format($payment['payment_amount'], 2), 'TB', 1, 'L');
$pdf->SetTextColor(0, 0, 0); // Reset to black

// Payment method
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(25, 5, 'Method:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, $payment['payment_method'], 'TB', 1, 'L');

// Registrar
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(25, 5, 'Registrar:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, !empty($payment['loan_registrar']) ? $payment['loan_registrar'] : 'Not Available', 'TB', 1, 'L');
$pdf->Ln(2);

// Loan Status with matching blue theme
$pdf->SetFillColor(33, 150, 243); // Lighter blue (#2196f3)
$pdf->SetTextColor(255, 255, 255); // White text for header
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0, 5, 'LOAN STATUS', 1, 1, 'C', true);
$pdf->SetTextColor(0, 0, 0); // Reset text color
$pdf->SetFont('Arial', '', 8);

// Modern style for loan status with clean design
$pdf->SetDrawColor(200, 200, 200); // Light gray borders

// Total loan amount (after interest calculation)
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(25, 5, 'Total Loan:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetTextColor(25, 118, 210); // Nice blue text (#1976d2)
$pdf->Cell(0, 5, 'TSH ' . number_format($payment['total_repayment'], 2), 'TB', 1, 'L');
$pdf->SetTextColor(0, 0, 0); // Reset to black

// Calculate days paid and daily amount - using client_id from the payment record
$client_id = $payment['client_id']; // Make sure we have the client_id from the payment
$query = "SELECT COUNT(DISTINCT DATE(payment_date)) as days_paid FROM payments WHERE client_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $client_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$days_data = mysqli_fetch_assoc($result);
$days_paid = isset($days_data['days_paid']) ? $days_data['days_paid'] : 0;

// Daily payment information
$daily_total = $days_paid * $payment['daily_payment'];
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(25, 5, 'Daily Payment:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetTextColor(25, 118, 210); // Nice blue text (#1976d2)
$pdf->Cell(0, 5, 'TSH ' . number_format($payment['daily_payment'], 2) . ' x ' . $days_paid . ' days', 'TB', 1, 'L');
$pdf->SetTextColor(0, 0, 0); // Reset to black

// Amount paid so far
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(25, 5, 'Total Paid:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetTextColor(25, 118, 210); // Nice blue text (#1976d2)
$pdf->Cell(0, 5, 'TSH ' . number_format($payment['total_paid'], 2), 'TB', 1, 'L');
$pdf->SetTextColor(0, 0, 0); // Reset to black

// Remaining balance/debt with special styling
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(25, 5, 'Remaining Debt:', 'TB', 0, 'L', false);
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetTextColor(25, 118, 210); // Nice blue text (#1976d2)
$pdf->Cell(0, 5, 'TSH ' . number_format($payment['total_repayment'] - $payment['total_paid'], 2), 'TB', 1, 'L');
$pdf->SetTextColor(0, 0, 0); // Reset to black
$pdf->SetFont('Arial', '', 8); // Reset font
$pdf->Ln(2);

// Amount in Words with styled blue box
$pdf->SetFillColor(33, 150, 243); // Lighter blue (#2196f3)
$pdf->SetTextColor(255, 255, 255); // White text
$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell(0, 4, 'AMOUNT PAID IN WORDS', 1, 1, 'C', true);
// Reset colors for content
$pdf->SetTextColor(25, 118, 210); // Nice blue text (#1976d2)
$pdf->SetFillColor(227, 242, 253); // Very light blue background (#e3f2fd)
$pdf->SetFont('Arial', 'I', 7);
$pdf->MultiCell(0, 5, ucfirst(numberToWords($payment['payment_amount'])) . ' Tanzanian Shillings Only', 1, 'L', true);
$pdf->SetTextColor(0, 0, 0); // Reset to black
$pdf->Ln(3);

// Modern signature section with blue accents
$pdf->SetDrawColor(50, 50, 120); // Dark blue borders

// Section header for signatures
$pdf->SetFillColor(33, 150, 243); // Lighter blue (#2196f3)
$pdf->SetTextColor(255, 255, 255); // White text
$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell(0, 4, 'SIGNATURES', 1, 1, 'C', true);
$pdf->SetTextColor(0, 0, 0); // Reset text color

// Create stylish signature boxes side by side
$pdf->SetFillColor(250, 250, 255); // Very light blue
$leftX = 5;
$rightX = 45;
$boxWidth = 30;
$boxHeight = 15;

// Registrar signature box with dashed lines
$pdf->SetXY($leftX, $pdf->GetY() + 2);
$pdf->Cell($boxWidth, $boxHeight, '', 1, 0, 'C', true);
// Add signature line
$pdf->Line($leftX + 5, $pdf->GetY() + 10, $leftX + $boxWidth - 5, $pdf->GetY() + 10);

// Client signature box with dashed lines
$pdf->SetXY($rightX, $pdf->GetY());
$pdf->Cell($boxWidth, $boxHeight, '', 1, 1, 'C', true);
// Add signature line
$pdf->Line($rightX + 5, $pdf->GetY() - 5, $rightX + $boxWidth - 5, $pdf->GetY() - 5);

// Signature labels with blue text
$pdf->SetTextColor(50, 50, 120); // Dark blue text
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetX($leftX);
$pdf->Cell($boxWidth, 3, 'Registrar Signature', 0, 0, 'C');
$pdf->SetX($rightX);
$pdf->Cell($boxWidth, 3, 'Client Signature', 0, 1, 'C');

// Add registrar name below if available
if (!empty($payment['loan_registrar'])) {
    $pdf->SetX($leftX);
    $pdf->SetFont('Arial', 'I', 6);
    $pdf->Cell($boxWidth, 3, $payment['loan_registrar'], 0, 1, 'C');
}

// No need for additional space - the footer will handle bottom spacing

// Clean output buffer and output PDF
ob_end_clean();
// Output type 'D' forces download instead of displaying in browser
$pdf->Output('D', 'Receipt_' . $payment['receipt_number'] . '.pdf');
