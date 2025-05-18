<?php
session_start();
require_once 'connect.php';
require 'vendor/autoload.php'; // For TCPDF and PhpSpreadsheet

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

// Get client details
$client_query = "SELECT fname, surname FROM clients1 WHERE Id = ?";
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

    // Set margins
    $pdf->SetMargins(15, 15, 15);

    // Add a page
    $pdf->AddPage();

    // Set font
    $pdf->SetFont('helvetica', '', 12);

    // Title
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Payment History', 0, 1, 'C');
    $pdf->Ln(5);

    // Client and Loan Information
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'Client Information:', 0, 1);
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 8, 'Name: ' . $client['fname'] . ' ' . $client['surname'], 0, 1);
    $pdf->Cell(0, 8, 'Loan Amount: TSH ' . number_format($loan['amount'], 2), 0, 1);
    $pdf->Cell(0, 8, 'Daily Payment: TSH ' . number_format($loan['daily_payment'], 2), 0, 1);
    $pdf->Cell(0, 8, 'Loan Date: ' . date('d/m/Y', strtotime($loan['application_date'])), 0, 1);
    $pdf->Cell(0, 8, 'Total Repayment: TSH ' . number_format($loan['total_repayment'], 2), 0, 1);
    $pdf->Ln(5);

    // Payments Table Header
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(45, 8, 'Payment Date', 1, 0, 'C', true);
    $pdf->Cell(45, 8, 'Amount (TSH)', 1, 0, 'C', true);
    $pdf->Cell(45, 8, 'Method', 1, 0, 'C', true);
    $pdf->Cell(45, 8, 'Balance (TSH)', 1, 1, 'C', true);

    // Payments Table Content
    $pdf->SetFont('helvetica', '', 12);
    foreach ($payments as $payment) {
        $pdf->Cell(45, 8, $payment['date'], 1, 0, 'C');
        $pdf->Cell(45, 8, number_format($payment['amount'], 2), 1, 0, 'R');
        $pdf->Cell(45, 8, $payment['method'], 1, 0, 'C');
        $pdf->Cell(45, 8, number_format($payment['remaining'], 2), 1, 1, 'R');
    }

    // Summary
    $pdf->Ln(5);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(90, 8, 'Total Paid:', 0, 0);
    $pdf->Cell(90, 8, 'TSH ' . number_format($total_paid, 2), 0, 1);
    $pdf->Cell(90, 8, 'Remaining Balance:', 0, 0);
    $pdf->Cell(90, 8, 'TSH ' . number_format($loan['total_repayment'] - $total_paid, 2), 0, 1);

    // Output PDF
    $pdf->Output('payment_history_' . $client['fname'] . '_' . $client['surname'] . '.pdf', 'D');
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
