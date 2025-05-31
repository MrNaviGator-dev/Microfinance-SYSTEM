<?php
session_start();
require_once 'connect.php';
// Check if TCPDF is available via different paths
if (file_exists('vendor/autoload.php')) {
    require 'vendor/autoload.php'; // For TCPDF and PhpSpreadsheet
} elseif (file_exists('tcpdf/tcpdf.php')) {
    require_once('tcpdf/tcpdf.php');
} elseif (file_exists('admin/tcpdf/tcpdf.php')) {
    require_once('admin/tcpdf/tcpdf.php');
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

if (empty($_SESSION['worker'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}

if (!isset($_GET['client_id'])) {
    header("Location: remaining_balance.php");
    exit();
}

$client_id = $_GET['client_id'];

// Get client details - updated to include phone number
$client_query = "SELECT fname, surname, phoneNumber FROM clients1 WHERE Id = ?";
$stmt = mysqli_prepare($conn, $client_query);
mysqli_stmt_bind_param($stmt, 'i', $client_id);
mysqli_stmt_execute($stmt);
$client_result = mysqli_stmt_get_result($stmt);
$client = mysqli_fetch_assoc($client_result);

if (!$client) {
    header("Location: remaining_balance.php");
    exit();
}

// Get loan details
$loan_query = "SELECT amount, daily_payment, application_date, total_repayment FROM loan_applications WHERE client_id = ?";
$stmt = mysqli_prepare($conn, $loan_query);
mysqli_stmt_bind_param($stmt, 'i', $client_id);
mysqli_stmt_execute($stmt);
$loan_result = mysqli_stmt_get_result($stmt);
$loan = mysqli_fetch_assoc($loan_result);

// Get all payments
$payments_query = "SELECT amount, payment_date, payment_method FROM payments WHERE client_id = ? ORDER BY payment_date ASC";
$stmt = mysqli_prepare($conn, $payments_query);
mysqli_stmt_bind_param($stmt, 'i', $client_id);
mysqli_stmt_execute($stmt);
$payments_result = mysqli_stmt_get_result($stmt);

// Store payment data
$payments = [];
$total_paid = 0;
while ($payment = mysqli_fetch_assoc($payments_result)) {
    $total_paid += $payment['amount'];
    $remaining = $loan['total_repayment'] - $total_paid;
    $payments[] = [
        'date' => date('d/m/Y', strtotime($payment['payment_date'])),
        'amount' => $payment['amount'],
        'method' => $payment['payment_method'],
        'remaining' => $remaining
    ];
}

$format = isset($_GET['format']) ? $_GET['format'] : 'excel';

if ($format === 'pdf') {
    // Generate PDF
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Set document information
    $pdf->SetCreator('Loan Management System');
    $pdf->SetAuthor('System Admin');
    $pdf->SetTitle('Payment History - ' . $client['fname'] . ' ' . $client['surname']);

    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Set margins - reduced for compact layout
    $pdf->SetMargins(7, 7, 7);
    
    // Add a page
    $pdf->AddPage();
    
    // Disable auto page break
    $pdf->SetAutoPageBreak(true, 10);

    // Define colors
    $mainBlue = array(40, 60, 90); // Dark blue
    $lightBlue = array(230, 240, 250); // Light blue
    $accentBlue = array(70, 130, 180); // Steel blue
    $textDark = array(50, 50, 50); // Dark text
    $textGrey = array(100, 100, 100); // Grey text
    
    // HEADER - Dark blue bar - reduced height
    $pdf->SetFillColor($mainBlue[0], $mainBlue[1], $mainBlue[2]);
    $pdf->Rect(0, 0, $pdf->getPageWidth(), 20, 'F');
    
    // Header Title - adjusted position for smaller header
    $pdf->SetFont('helvetica', 'B', 16); // Smaller font size
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetXY(10, 7); // Higher position
    $pdf->Cell(100, 6, 'PAYMENT HISTORY', 0, 0, 'L');
    
    // Header details - consolidated and adjusted position
    $pdf->SetFont('helvetica', '', 8); // Smaller font
    $pdf->SetXY($pdf->GetPageWidth() - 70, 5);
    $pdf->Cell(60, 4, 'Date: ' . date('d/m/Y'), 0, 1, 'R');
    $pdf->SetXY($pdf->GetPageWidth() - 70, 9);
    $pdf->Cell(60, 4, 'Ref: ' . strtoupper(substr(md5($client['Id'].time()), 0, 8)), 0, 1, 'R');
    $pdf->SetXY($pdf->GetPageWidth() - 70, 13);
    $pdf->Cell(60, 4, 'Generated: ' . date('H:i:s'), 0, 1, 'R');
    
    // Reset color for main content
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    
    // CLIENT CARD - reduced height
    $pdf->SetY(25); // Moved up to save space
    $pdf->SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
    $pdf->RoundedRect(10, 25, $pdf->getPageWidth() - 20, 30, 2, '1111', 'F'); // Reduced height
    
    // Client Info Title - adjusted position
    $pdf->SetFont('helvetica', 'B', 10); // Smaller font
    $pdf->SetTextColor($mainBlue[0], $mainBlue[1], $mainBlue[2]);
    $pdf->SetXY(15, 27);
    $pdf->Cell(100, 5, 'CLIENT INFORMATION', 0, 1);
    
    // Client Info content - 2 columns - adjusted positions and smaller fonts
    $pdf->SetFont('helvetica', '', 9); // Smaller font
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    
    // Column 1 - moved up
    $pdf->SetXY(15, 33);
    $pdf->Cell(25, 5, 'Client Name:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(80, 5, $client['fname'] . ' ' . $client['surname'], 0, 1);
    
    $pdf->SetXY(15, 38);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(25, 5, 'Phone Number:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(80, 5, $client['phoneNumber'], 0, 1);
    
    // Column 2 - moved up
    $pdf->SetXY(120, 33);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(25, 5, 'Loan Date:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(50, 5, date('d/m/Y', strtotime($loan['application_date'])), 0, 1);
    
    $pdf->SetXY(120, 38);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(25, 5, 'Status:', 0, 0);
    $pdf->SetTextColor(0, 128, 0);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(50, 5, 'Active', 0, 1);
    
    // LOAN DETAILS CARD - moved up and reduced height
    $pdf->SetY(60);
    $pdf->SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]);
    $pdf->RoundedRect(10, 60, $pdf->getPageWidth() - 20, 35, 2, '1111', 'F');
    
    // Loan Details Title - adjusted position
    $pdf->SetFont('helvetica', 'B', 10); // Smaller font
    $pdf->SetTextColor($mainBlue[0], $mainBlue[1], $mainBlue[2]);
    $pdf->SetXY(15, 62);
    $pdf->Cell(100, 5, 'LOAN DETAILS', 0, 1);
    
    // Loan Info - 2 columns - adjusted positions and smaller fonts
    $pdf->SetFont('helvetica', '', 9); // Smaller font
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    
    // Column 1
    $pdf->SetXY(15, 68);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(40, 5, 'Loan Amount:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(60, 5, 'TSH ' . number_format($loan['amount'], 2), 0, 1);
    
    $pdf->SetXY(15, 73);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(40, 5, 'Daily Payment:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(60, 5, 'TSH ' . number_format($loan['daily_payment'], 2), 0, 1);
    
    $pdf->SetXY(15, 78);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(40, 5, 'Total Repayment:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(60, 5, 'TSH ' . number_format($loan['total_repayment'], 2), 0, 1);
    
    // Column 2
    $pdf->SetXY(120, 68);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(30, 5, 'Total Paid:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(40, 5, 'TSH ' . number_format($total_paid, 2), 0, 1);
    
    $pdf->SetXY(120, 73);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(30, 5, 'Remaining:', 0, 0);
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(40, 5, 'TSH ' . number_format($loan['total_repayment'] - $total_paid, 2), 0, 1);
    
    // Progress calculation
    $progress = min(100, round(($total_paid / $loan['total_repayment']) * 100));
    
    // Progress text
    $pdf->SetXY(120, 78);
    $pdf->SetTextColor($textGrey[0], $textGrey[1], $textGrey[2]);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(30, 5, 'Progress:', 0, 0);
    $pdf->SetTextColor($mainBlue[0], $mainBlue[1], $mainBlue[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(40, 5, $progress . '%', 0, 1);
    
    // Progress bar background - moved up
    $barWidth = 120;
    $barHeight = 5; // Reduced height
    $pdf->SetY(85);
    $pdf->SetX(40);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->RoundedRect(40, 85, $barWidth, $barHeight, 2, '1111', 'F');
    
    // Progress bar fill
    if ($progress > 0) {
        $fillWidth = ($progress / 100) * $barWidth;
        $pdf->SetFillColor($accentBlue[0], $accentBlue[1], $accentBlue[2]);
        $pdf->RoundedRect(40, 85, $fillWidth, $barHeight, 2, '1111', 'F');
    }
    
    // PAYMENT HISTORY TITLE - moved up
    $pdf->SetY(95);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor($mainBlue[0], $mainBlue[1], $mainBlue[2]);
    $pdf->Cell(0, 5, 'PAYMENT TRANSACTIONS', 0, 1, 'C');
    $pdf->Ln(1);

    // Payments Table - Full width with modern styling
    $tbl_width = $pdf->getPageWidth() - 20;
    $pdf->SetX(10);
    
    // Column widths - adjusted for space efficiency
    $col_date = $tbl_width * 0.25;
    $col_amount = $tbl_width * 0.25;
    $col_method = $tbl_width * 0.25;
    $col_balance = $tbl_width * 0.25;
    
    // Header - Dark blue header - reduced height
    $pdf->SetFillColor($mainBlue[0], $mainBlue[1], $mainBlue[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 8); // Smaller font
    
    $pdf->Cell($col_date, 6, 'Payment Date', 1, 0, 'C', true); // Reduced height
    $pdf->Cell($col_amount, 6, 'Amount (TSH)', 1, 0, 'C', true);
    $pdf->Cell($col_method, 6, 'Method', 1, 0, 'C', true);
    $pdf->Cell($col_balance, 6, 'Balance (TSH)', 1, 1, 'C', true);
    
    // Reset text color for content
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', '', 8); // Smaller font
    
    // Alternate row colors with more compact rows
    $row_count = 0;
    foreach ($payments as $payment) {
        // Alternate background colors
        if ($row_count % 2 == 0) {
            $pdf->SetFillColor(255, 255, 255); // White
        } else {
            $pdf->SetFillColor($lightBlue[0], $lightBlue[1], $lightBlue[2]); // Light blue
        }
        
        $pdf->SetX(10);
        $pdf->Cell($col_date, 5, $payment['date'], 1, 0, 'C', true); // Reduced height
        $pdf->Cell($col_amount, 5, number_format($payment['amount'], 2), 1, 0, 'R', true);
        $pdf->Cell($col_method, 5, $payment['method'], 1, 0, 'C', true);
        $pdf->Cell($col_balance, 5, number_format($payment['remaining'], 2), 1, 1, 'R', true);
        
        $row_count++;
    }
    
    // Compact summary box - smaller and optimized
    $pdf->Ln(5);
    $summary_y = $pdf->GetY();
    
    // Create a rounded rectangle for summary
    $pdf->SetFillColor($mainBlue[0], $mainBlue[1], $mainBlue[2]);
    $pdf->RoundedRect(10, $summary_y, $tbl_width, 20, 2, '1111', 'F');
    
    // Summary Title and content combined for space efficiency
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetXY(15, $summary_y + 3);
    $pdf->Cell(50, 5, 'PAYMENT SUMMARY', 0, 0);
    
    // Summary details - side by side for space saving
    $pdf->SetXY(15, $summary_y + 11);
    $pdf->Cell(40, 5, 'Total Paid:', 0, 0);
    $pdf->Cell(50, 5, 'TSH ' . number_format($total_paid, 2), 0, 0);
    
    $pdf->SetXY(120, $summary_y + 11);
    $pdf->Cell(40, 5, 'Remaining Balance:', 0, 0);
    $pdf->Cell(40, 5, 'TSH ' . number_format($loan['total_repayment'] - $total_paid, 2), 0, 0);
    
    // Footer - simplified
    $footer_y = $summary_y + 25; // Reduced space
    
    // Signature - simplified and positioned better
    $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetXY(15, $footer_y);
    $pdf->Cell(80, 0, '', 'T', 0); // Horizontal line for signature
    $pdf->SetFont('helvetica', 'I', 7);
    $pdf->SetXY(15, $footer_y + 2);
    $pdf->Cell(80, 5, 'Authorized Signature', 0, 0);
    
    // Disclaimer text - positioned with absolute coordinates to ensure visibility
    $pdf->SetFont('helvetica', 'I', 7); // Smaller font
    $pdf->SetTextColor(100, 100, 100);
    // Fixed position with more margin from bottom (25mm from bottom)
    $pdf->SetXY(10, 270); // Fixed Y position instead of relative to page height
    $pdf->Cell($pdf->GetPageWidth() - 20, 5, 'This document was generated on ' . date('d/m/Y') . ' at ' . date('H:i:s') . ' | For verification contact customer service', 0, 0, 'C');
    
    // Make sure no output has been sent before this point
    if (!headers_sent()) {
        // Clean output buffer
        ob_end_clean();
        // Send headers
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="payment_history_' . $client['fname'] . '_' . $client['surname'] . '.pdf"');
        // Output PDF
        $pdf->Output('payment_history_' . $client['fname'] . '_' . $client['surname'] . '.pdf', 'D');
        exit();
    } else {
        echo "<p>Error: Headers already sent. Cannot output PDF.</p>";
    }
} else {
    // Generate Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Set column widths
    $sheet->getColumnDimension('A')->setWidth(15);
    $sheet->getColumnDimension('B')->setWidth(20);
    $sheet->getColumnDimension('C')->setWidth(15);
    $sheet->getColumnDimension('D')->setWidth(20);

    // Title
    $sheet->setCellValue('A1', 'Payment History');
    $sheet->mergeCells('A1:D1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Client and Loan Information
    $sheet->setCellValue('A3', 'Client Name:');
    $sheet->setCellValue('B3', $client['fname'] . ' ' . $client['surname']);
    $sheet->setCellValue('A4', 'Loan Amount:');
    $sheet->setCellValue('B4', $loan['amount']);
    $sheet->setCellValue('C4', 'TSH');
    $sheet->setCellValue('A5', 'Daily Payment:');
    $sheet->setCellValue('B5', $loan['daily_payment']);
    $sheet->setCellValue('C5', 'TSH');
    $sheet->setCellValue('A6', 'Loan Date:');
    $sheet->setCellValue('B6', date('d/m/Y', strtotime($loan['application_date'])));
    $sheet->setCellValue('A7', 'Total Repayment:');
    $sheet->setCellValue('B7', $loan['total_repayment']);
    $sheet->setCellValue('C7', 'TSH');
    
    // Format numbers in column B
    $sheet->getStyle('B4:B7')->getNumberFormat()->setFormatCode('#,##0.00');
    
    // Add some useful calculations
    $sheet->setCellValue('E3', 'Useful Calculations:');
    $sheet->getStyle('E3')->getFont()->setBold(true);
    
    $sheet->setCellValue('E4', 'Payment Start Date:');
    $sheet->setCellValue('F4', '=B6+1');
    $sheet->getStyle('F4')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    
    $sheet->setCellValue('E5', 'Days Since Payment Start:');
    $sheet->setCellValue('F5', '=DATEDIF(F4,TODAY(),"D")');
    
    $sheet->setCellValue('E6', 'Expected Amount:');
    $sheet->setCellValue('F6', '=F5*B5');
    $sheet->setCellValue('G6', 'TSH');
    
    $sheet->setCellValue('E7', 'Payment Progress:');
    $sheet->setCellValue('F7', '=SUM(B$10:B$1000)/B7*100');
    $sheet->setCellValue('G7', '%');
    
    $sheet->setCellValue('E8', 'Actual vs Expected:');
    $sheet->setCellValue('F8', '=SUM(B$10:B$1000)-F6');
    $sheet->setCellValue('G8', 'TSH');
    
    // Format calculation numbers
    $sheet->getStyle('F6:F6')->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle('F7')->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle('F8')->getNumberFormat()->setFormatCode('#,##0.00');

    // Headers
    $sheet->setCellValue('A9', 'Payment Date');
    $sheet->setCellValue('B9', 'Amount');
    $sheet->setCellValue('C9', 'Method');
    $sheet->setCellValue('D9', 'Balance');
    $sheet->setCellValue('E9', 'Days Since Previous');
    $sheet->setCellValue('F9', 'Daily Average');

    // Style headers
    $headerStyle = [
        'font' => ['bold' => true],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E0E0E0']],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
    ];
    $sheet->getStyle('A9:F9')->applyFromArray($headerStyle);
    
    // Add currency labels
    $sheet->setCellValue('G9', 'TSH');
    $sheet->setCellValue('G10', 'TSH');
    $sheet->getStyle('G9:G10')->getFont()->setSize(8);

    // Data
    $row = 10;
    foreach ($payments as $payment) {
        // Convert date to Excel format
        $payment_date = \DateTime::createFromFormat('d/m/Y', $payment['date']);
        $excel_date = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($payment_date);
        
        $sheet->setCellValue('A' . $row, $excel_date);
        $sheet->setCellValue('B' . $row, $payment['amount']);
        $sheet->setCellValue('C' . $row, $payment['method']);
        $sheet->setCellValue('D' . $row, $payment['remaining']);
        
        // Calculate days since previous payment
        if ($row > 10) {
            $sheet->setCellValue('E' . $row, "=DATEDIF(A" . ($row-1) . ",A" . $row . ",\"D\")");
            $sheet->setCellValue('F' . $row, "=B" . $row . "/E" . $row);
        }
        
        // Style data row
        $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        
        // Format date
        $sheet->getStyle('A' . $row)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        // Format numbers
        $sheet->getStyle('B' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('D' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        
        $row++;
    }

    // Summary formulas
    $row += 2;
    $last_data_row = $row - 3;
    
    $sheet->setCellValue('A' . $row, 'Summary Statistics');
    $sheet->mergeCells('A' . $row . ':F' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    $row++;
    $sheet->setCellValue('A' . $row, 'Total Paid:');
    $sheet->setCellValue('B' . $row, '=SUM(B10:B' . $last_data_row . ')');
    $sheet->setCellValue('C' . $row, 'TSH');
    
    $row++;
    $sheet->setCellValue('A' . $row, 'Remaining Balance:');
    $sheet->setCellValue('B' . $row, '=B7-B' . ($row-1));
    $sheet->setCellValue('C' . $row, 'TSH');
    
    $row++;
    $sheet->setCellValue('A' . $row, 'Total Days:');
    $sheet->setCellValue('B' . $row, '=DATEDIF(F4,A' . $last_data_row . ',"D")');
    $sheet->setCellValue('C' . $row, 'days (since payment start)');
    
    $row++;
    $sheet->setCellValue('A' . $row, 'Average Payment:');
    $sheet->setCellValue('B' . $row, '=AVERAGE(B10:B' . $last_data_row . ')');
    $sheet->setCellValue('C' . $row, 'TSH');
    
    $row++;
    $sheet->setCellValue('A' . $row, 'Average Days Between:');
    $sheet->setCellValue('B' . $row, '=AVERAGE(E11:E' . $last_data_row . ')');
    $sheet->setCellValue('C' . $row, 'days');
    
    // Format summary numbers
    $sheet->getStyle('B' . ($row-4) . ':B' . ($row-3))->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle('B' . ($row-1))->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle('B' . $row)->getNumberFormat()->setFormatCode('#,##0.0');
    
    // Set bold font for summary
    $sheet->getStyle('A' . ($row-5) . ':A' . $row)->getFont()->setBold(true);
    
    // Add a note about calculations
    $row += 2;
    $sheet->setCellValue('A' . $row, 'Note: All amounts are in raw numbers for easy calculations. Use Excel formulas to analyze the data as needed.');
    $sheet->mergeCells('A' . $row . ':F' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setItalic(true);
    $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);

    // Output Excel file
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="payment_history_' . $client['fname'] . '_' . $client['surname'] . '.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
}

exit();
