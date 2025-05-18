<?php
// Turn off all error reporting to prevent output before PDF generation
error_reporting(0);

require('fpdf186/fpdf.php');
require_once 'connect.php';

// Check if this is a print action
$isPrintAction = isset($_GET['action']) && $_GET['action'] === 'print';

if (!isset($_GET['payment_id'])) {
    die('Payment ID not provided');
}

$payment_id = intval($_GET['payment_id']);

// Fetch payment and client details with total paid amount
$query = "SELECT 
    p.id,
    p.amount as payment_amount,
    p.payment_date,
    p.receipt_number,
    p.payment_method,
    c.fname,
    c.surname,
    c.phoneNumber,
    l.daily_payment,
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id AND payment_date <= p.payment_date), 0) as total_paid,
    l.total_repayment
FROM payments p
INNER JOIN clients1 c ON p.client_id = c.Id
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE p.id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $payment_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    die('Receipt not found');
}

$payment = mysqli_fetch_assoc($result);

// Create new PDF document
$pdf = new FPDF('P', 'mm', array(80, 150));
$pdf->AddPage();

// Set font
$pdf->SetFont('Arial', 'B', 12);

// Header
$pdf->Cell(60, 6, 'LOAN RECEIPT', 0, 1, 'C');
$pdf->SetFont('Arial', '', 8);
$pdf->Cell(60, 4, 'Email: info@loaninst.co.tz', 0, 1, 'C');
$pdf->Cell(60, 4, 'Location: Mianzini, Arusha', 0, 1, 'C');

// Receipt number and date
$pdf->Cell(60, 4, 'Receipt #: ' . $payment['receipt_number'], 0, 1, 'C');
$pdf->Cell(60, 4, date('d/m/Y H:i', strtotime($payment['payment_date'])), 0, 1, 'C');

// Logo
$pdf->Image('images/receipt_logo.jpg', 30, 35, 20);
$pdf->Ln(20);

// Client details
$pdf->Cell(60, 0.2, '', 'T', 1, 'C'); // Top line
$pdf->Cell(15, 6, 'Client:', 0, 0);
$pdf->Cell(45, 6, $payment['fname'] . ' ' . $payment['surname'], 0, 1);
$pdf->Cell(15, 6, 'Phone:', 0, 0);
$pdf->Cell(45, 6, $payment['phoneNumber'], 0, 1);
$pdf->Cell(35, 6, 'Payment Date:', 0, 0);
$pdf->Cell(0, 6, date('d/m/Y H:i', strtotime($payment['payment_date'])), 0, 1);

$pdf->Cell(35, 6, 'Payment Method:', 0, 0);
$pdf->Cell(0, 6, $payment['payment_method'], 0, 1);
$pdf->Cell(60, 0.2, '', 'T', 1, 'C'); // Bottom line

// Loan details
$pdf->Ln(2);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(60, 6, 'LOAN DETAILS', 0, 1, 'C');
$pdf->SetFont('Arial', '', 8);

$pdf->Cell(35, 6, 'Loan Type:', 0, 0);
$pdf->Cell(25, 6, 'Business', 0, 1);

$pdf->Cell(35, 6, 'Total Loan Amount:', 0, 0);
$pdf->Cell(25, 6, 'TSH ' . number_format($payment['total_repayment'], 2), 0, 1);

$pdf->Cell(35, 6, 'Daily Payment:', 0, 0);
$pdf->Cell(25, 6, 'TSH ' . number_format($payment['daily_payment'], 2), 0, 1);

$pdf->Cell(35, 6, 'Total Paid:', 0, 0);
$pdf->Cell(25, 6, 'TSH ' . number_format($payment['total_paid'], 2), 0, 1);

$remaining_balance = $payment['total_repayment'] - $payment['total_paid'];
$pdf->Cell(35, 6, 'Remaining Balance:', 0, 0);
$pdf->Cell(25, 6, 'TSH ' . number_format($remaining_balance, 2), 0, 1);

// Footer
$pdf->Ln(5);
$pdf->SetFont('Arial', '', 7);
$pdf->Cell(60, 4, 'Thank you for your business!', 0, 1, 'C');
$pdf->Cell(60, 4, 'Keep this receipt for your records', 0, 1, 'C');

// Output PDF
$pdf->Output('D', 'Receipt_' . $payment['receipt_number'] . '.pdf');

// Set document information
$pdf->SetCreator('Your Company Name');
$pdf->SetAuthor('Your Company Name');
$pdf->SetTitle('Receipt - ' . $payment['receipt_number']);

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 10);

// Company Logo and Information
// $pdf->Image('path/to/logo.png', 10, 10, 30); // Uncomment and add your logo
$pdf->SetFont('helvetica', 'B', 18);
$pdf->Cell(0, 10, 'PAYMENT RECEIPT', 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, 'Receipt No: ' . $payment['receipt_number'], 0, 1, 'C');
$pdf->Ln(5);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 8, 'Your Company Name', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'Company Address Line 1', 0, 1, 'C');
$pdf->Cell(0, 6, 'Phone: +1234567890 | Email: info@company.com', 0, 1, 'C');
$pdf->Ln(10);

// Receipt Details
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, 'Receipt No: ' . $receipt['receipt_number'], 0, 1);
$pdf->Cell(0, 8, 'Date: ' . date('F d, Y', strtotime($receipt['payment_date'])), 0, 1);
$pdf->Ln(5);

// Client Information
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 8, 'Bill To:', 0, 1);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, $receipt['fname'] . ' ' . $receipt['surname'], 0, 1);
$pdf->Cell(0, 6, 'Phone: ' . $receipt['phoneNumber'], 0, 1);
if ($receipt['email']) $pdf->Cell(0, 6, 'Email: ' . $receipt['email'], 0, 1);
if ($receipt['address']) $pdf->Cell(0, 6, 'Address: ' . $receipt['address'], 0, 1);
$pdf->Ln(5);

// Payment Details Table
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetFillColor(240, 240, 240);
$pdf->Cell(90, 8, 'Description', 1, 0, 'C', true);
$pdf->Cell(40, 8, 'Payment Method', 1, 0, 'C', true);
$pdf->Cell(60, 8, 'Amount', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, 'Payment for services', 1, 0, 'L');
$pdf->Cell(40, 8, $receipt['payment_method'], 1, 0, 'C');
$pdf->Cell(60, 8, 'TZS ' . number_format($receipt['amount'], 2), 1, 1, 'R');

// Total
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(130, 8, 'Total', 1, 0, 'R', true);
$pdf->Cell(60, 8, 'TZS ' . number_format($receipt['amount'], 2), 1, 1, 'R', true);
$pdf->Ln(5);

// Amount in Words
$pdf->SetFont('helvetica', 'I', 10);
$pdf->Cell(0, 8, 'Amount in words: ' . ucfirst(numberToWords($receipt['amount'])) . ' Tanzanian Shillings Only', 0, 1);
$pdf->Ln(10);

// Thank You Note
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 8, 'Thank you for your business!', 0, 1, 'C');

// Footer
$pdf->Ln(15);
$pdf->Line(20, $pdf->GetY(), 80, $pdf->GetY());
$pdf->Line(120, $pdf->GetY(), 180, $pdf->GetY());
$pdf->Ln(5);
$pdf->Cell(85, 6, 'Authorized Signature', 0, 0, 'C');
$pdf->Cell(85, 6, 'Client Signature', 0, 1, 'C');

// Output PDF
$pdf->Output('Receipt_' . $receipt['receipt_number'] . '.pdf', 'D');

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
