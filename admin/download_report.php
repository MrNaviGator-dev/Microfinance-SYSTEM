<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');

// Start output buffering
ob_start();

// Clear any previous output buffers
while (ob_get_level() > 1) {
    ob_end_clean();
}

require('fpdf186/fpdf.php');
require_once 'connect.php';
ob_clean();

if (empty($_SESSION['Admin'])) {
    header("Location: ../home_loan_dashboard.php");
    exit();
}

// Get metrics data (same as in generate_report.php)
$metrics = [];

// 1. Total number of clients
$query = "SELECT COUNT(*) as total FROM clients1";
$result = mysqli_query($conn, $query);
$metrics['total_clients'] = mysqli_fetch_assoc($result)['total'];

// 2. Total active loans
$query = "SELECT 
    COUNT(*) as total,
    SUM(amount) as total_amount,
    SUM(total_repayment) as total_repayment,
    AVG(daily_payment) as avg_daily_payment
FROM loan_applications
WHERE status = 'approved'";
$result = mysqli_query($conn, $query);
$loan_stats = mysqli_fetch_assoc($result);
$metrics['total_loans'] = $loan_stats['total'];
$metrics['total_loan_amount'] = $loan_stats['total_amount'];
$metrics['total_repayment_amount'] = $loan_stats['total_repayment'];
$metrics['avg_daily_payment'] = $loan_stats['avg_daily_payment'];

// 3. Total payments received
$query = "SELECT 
    COUNT(p.id) as total_payments,
    SUM(p.amount) as total_amount,
    AVG(p.amount) as avg_payment
FROM payments p
INNER JOIN clients1 c ON p.client_id = c.Id
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved'";
$result = mysqli_query($conn, $query);
$payment_stats = mysqli_fetch_assoc($result);
$metrics['total_payments'] = $payment_stats['total_payments'];
$metrics['total_paid'] = $payment_stats['total_amount'];
$metrics['avg_payment'] = $payment_stats['avg_payment'];

// 4. Overdue payments
$query = "SELECT 
    COUNT(DISTINCT c.Id) as total_overdue,
    SUM(
        CASE WHEN 
            (DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) * l.daily_payment) - 
            COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) > 0
        THEN
            (DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) * l.daily_payment) - 
            COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0)
        ELSE 0
        END
    ) as total_overdue_amount
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved'
AND (DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) * l.daily_payment) - 
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) > 0";
$result = mysqli_query($conn, $query);
$overdue_stats = mysqli_fetch_assoc($result);
$metrics['total_overdue'] = $overdue_stats['total_overdue'];
$metrics['total_overdue_amount'] = $overdue_stats['total_overdue_amount'];

// 5. Today's collections
$today = date('Y-m-d');
$query = "SELECT 
    COUNT(*) as total_today,
    COALESCE(SUM(p.amount), 0) as amount_today
FROM payments p
INNER JOIN clients1 c ON p.client_id = c.Id
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved' AND DATE(p.payment_date) = '" . $today . "'";
$result = mysqli_query($conn, $query);
if (!$result) {
    die('Error executing query: ' . mysqli_error($conn));
}
$today_stats = mysqli_fetch_assoc($result);
$metrics['payments_today'] = $today_stats['total_today'];
$metrics['amount_today'] = $today_stats['amount_today'];

$type = $_GET['type'] ?? '';

if ($type === 'pdf') {
    // Generate PDF using FPDF
    class PDF extends FPDF {
        protected $headerLogo = null;
        protected $companyName = 'LOAN MANAGEMENT SYSTEM';
        
        function Header() {
            // Modern header with background color
            $this->SetFillColor(51, 51, 153); // Dark blue background
            $this->Rect(0, 0, $this->GetPageWidth(), 30, 'F');
            
            // White text for header
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('Arial', 'B', 20);
            $this->Cell(0, 20, $this->companyName, 0, 1, 'C');
            
            // Subtitle with date
            $this->SetFont('Arial', '', 11);
            $this->Cell(0, 8, 'Business Report - ' . date('F j, Y'), 0, 1, 'C');
            
            // Reset text color
            $this->SetTextColor(0, 0, 0);
            $this->Ln(10);
        }

        function Footer() {
            $this->SetY(-20);
            
            // Line above footer
            $this->SetDrawColor(51, 51, 153);
            $this->Line(10, $this->GetY(), $this->GetPageWidth()-10, $this->GetY());
            
            // Footer text
            $this->SetY(-15);
            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(128, 128, 128); // Gray text
            $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' | Generated on ' . date('Y-m-d H:i:s'), 0, 0, 'C');
        }

        function ChapterTitle($title) {
            // Modern section title with accent line
            $this->SetFont('Arial', 'B', 14);
            $this->SetTextColor(51, 51, 153); // Dark blue text
            $this->Cell(0, 8, $title, 0, 1, 'L');
            
            // Accent line under title
            $this->SetDrawColor(51, 51, 153);
            $this->Line($this->GetX(), $this->GetY(), $this->GetX() + 50, $this->GetY());
            
            // Reset text color
            $this->SetTextColor(0, 0, 0);
            $this->Ln(8);
        }

        function SectionTitle($title) {
            $this->SetFont('Arial', 'B', 12);
            $this->SetTextColor(51, 51, 153); // Dark blue text
            $this->Cell(0, 8, $title, 0, 1, 'L');
            $this->SetTextColor(0, 0, 0); // Reset text color
            $this->Ln(4);
        }

        function CreateTable($headers, $data) {
            // Table Header
            $this->SetFillColor(220, 220, 220);
            $this->SetFont('Arial', 'B', 10);
            $w = array(40, 30, 50);
            for($i = 0; $i < count($headers); $i++) {
                $this->Cell($w[$i], 7, $headers[$i], 1, 0, 'C', true);
            }
            $this->Ln();

            // Table Data
            $this->SetFont('Arial', '', 10);
            $this->SetFillColor(245, 245, 245);
            $fill = false;
            foreach($data as $row) {
                $this->Cell($w[0], 6, $row[0], 1, 0, 'L', $fill);
                $this->Cell($w[1], 6, $row[1], 1, 0, 'C', $fill);
                $this->Cell($w[2], 6, $row[2], 1, 0, 'R', $fill);
                $this->Ln();
                $fill = !$fill;
            }
        }

        function CreateClientTable($data) {
            // Column widths (total 190mm)
            $w = array(25, 50, 35, 80);
            
            // Modern header with gradient-like effect
            $this->SetFillColor(51, 51, 153); // Dark blue for header
            $this->SetFont('Arial', 'B', 10);
            $this->SetTextColor(255, 255, 255); // White text
            
            $headers = array('Photo', 'Client Details', 'Phone', 'Loan Information');
            foreach($headers as $i => $header) {
                $this->Cell($w[$i], 10, $header, 1, 0, 'C', true);
            }
            $this->Ln();
            
            // Reset text color for data
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 9);
            $rowHeight = 45; // Increased height for more info
            $fill = false;
            
            foreach($data as $row) {
                // Alternate row colors
                $this->SetFillColor($fill ? 240 : 255, $fill ? 240 : 255, $fill ? 245 : 255);
                
                $x = $this->GetX();
                $y = $this->GetY();
                
                // Photo cell
                if (!empty($row['passport_photo']) && file_exists($row['passport_photo'])) {
                    $this->Cell($w[0], $rowHeight, '', 'LR', 0, 'C', $fill);
                    $this->Image($row['passport_photo'], $x + 1, $y + 1, 23);
                } else {
                    $this->Cell($w[0], $rowHeight, 'No Photo', 'LR', 0, 'C', $fill);
                }
                
                // Client and Guarantor details
                $this->SetFont('Arial', 'B', 9);
                $this->Cell($w[1], 10, $row['fname'] . ' ' . $row['surname'], 'LRT', 0, 'L', $fill);
                $this->SetFont('Arial', '', 8);
                $x2 = $this->GetX();
                $y2 = $this->GetY();
                $this->SetXY($x + $w[0], $y2 + 10);
                $this->Cell($w[1], 10, 'Guarantor:', 'LR', 0, 'L', $fill);
                $this->SetXY($x + $w[0], $y2 + 20);
                $this->Cell($w[1], 10, (!empty($row['guarantor_fname']) ? $row['guarantor_fname'] . ' ' . $row['guarantor_lname'] : 'Not Assigned'), 'LR', 0, 'L', $fill);
                $this->SetXY($x + $w[0], $y2 + 30);
                $this->Cell($w[1], 10, (!empty($row['guarantor_phone']) ? $row['guarantor_phone'] : ''), 'LRB', 0, 'L', $fill);
                $this->SetXY($x2, $y2);
                
                // Phone number
                $this->Cell($w[2], $rowHeight, $row['phoneNumber'], 'LR', 0, 'C', $fill);
                
                // Loan details with better formatting
                $this->SetFont('Arial', 'B', 9);
                // Calculate remaining days
                $remaining = $row['total_duration_days'] - $row['active_days'];
                $remaining = max(0, $remaining); // Ensure it's not negative

                // Format loan information in a compact way
                $loan_info = sprintf("%d Active Loans\n", $row['total_loans']);
                $loan_info .= sprintf("Total: TSH %s\n", number_format($row['total_with_interest']));
                $loan_info .= sprintf("Paid: TSH %s\n", number_format($row['total_paid']));
                $loan_info .= sprintf("Daily: TSH %s\n", number_format($row['daily_payment']));
                $loan_info .= sprintf("Days Paid: %d / %d\n", $row['active_days'], $row['total_duration_days']);
                $loan_info .= sprintf("Remaining: %d days", $remaining);
                
                $this->SetFont('Arial', '', 8);
                $this->MultiCell($w[3], $rowHeight/6, $loan_info, 'LR', 'R', $fill);
                
                // Move to next row
                $this->SetXY($x, $y + $rowHeight);
                
                $fill = !$fill;
            }
            
            // Bottom border for the table
            $this->Cell(array_sum($w), 0, '', 'T');
            $this->Ln(10);
        }
    }

    $pdf = new PDF();
    $pdf->AddPage();

    // Summary Statistics
    $pdf->ChapterTitle('Summary Statistics');
    
    // Create table headers and data
    $headers = array('Metric', 'Count', 'Amount (TSH)');
    $data = array(
        array('Total Clients', number_format($metrics['total_clients']), '-'),
        array('Active Loans', number_format($metrics['total_loans']), number_format($metrics['total_loan_amount'])),
        array('Total Payments', number_format($metrics['total_payments']), number_format($metrics['total_paid'])),
        array('Overdue Loans', number_format($metrics['total_overdue']), number_format($metrics['total_overdue_amount']))
    );
    
    // Create the table
    $pdf->CreateTable($headers, $data);
    $pdf->Ln(10);
    $pdf->Ln(2);

    // Loan Statistics
    $pdf->SectionTitle('Loan Statistics');
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 6, 'Active Loans: ' . number_format($metrics['total_loans']), 0, 1);
    $pdf->Cell(0, 6, 'Total Loan Amount: TSH ' . number_format($metrics['total_loan_amount'], 2), 0, 1);
    $pdf->Ln(2);


    // Overdue Statistics
    $pdf->SectionTitle('Overdue Statistics');
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 6, 'Overdue Clients: ' . number_format($metrics['total_overdue']), 0, 1);
    $pdf->Cell(0, 6, 'Total Overdue Amount: TSH ' . number_format($metrics['total_overdue_amount'], 2), 0, 1);
    $pdf->Ln(5);

    // Add a new page for detailed client information
    $pdf->AddPage();
    $pdf->ChapterTitle('Detailed Client Information');

    // Get clients with active loans
    $client_query = "SELECT 
        c1.fname,
        c1.surname,
        c1.phoneNumber,
        c2.passport_photo,
        g.kin1_first_name as guarantor_fname,
        g.kin1_last_name as guarantor_lname,
        g.kin1_phone_number as guarantor_phone,
        COUNT(DISTINCT la.client_id) as total_loans,
        SUM(CASE 
            WHEN (
                DATEDIFF(CURDATE(), la.application_date) * la.daily_payment > 
                COALESCE((SELECT SUM(amount) FROM payments p WHERE p.client_id = c1.Id AND p.payment_date <= CURDATE() AND p.payment_date >= la.application_date), 0)
            )
            THEN 1 ELSE 0 
        END) as overdue_payments,
        COALESCE(SUM(la.total_repayment), 0) as total_with_interest,
        COALESCE(SUM(la.daily_payment), 0) as daily_payment,
        COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c1.Id), 0) as total_paid,
        MIN(la.application_date) as first_loan_date,
        (SELECT COUNT(DISTINCT DATE(payment_date)) 
         FROM payments 
         WHERE client_id = c1.Id AND payment_date >= MIN(la.application_date)
        ) as active_days,
        COALESCE(SUM(la.repayment_period), 0) as total_duration_days,
        COALESCE(SUM(CASE 
            WHEN DATEDIFF(CURDATE(), la.application_date) <= la.repayment_period 
            THEN la.total_repayment 
            ELSE 0 
        END), 0) as active_loan_amount
    FROM clients1 c1
    LEFT JOIN clients2 c2 ON c1.Id = c2.id
    LEFT JOIN loan_applications la ON c1.Id = la.client_id 
    LEFT JOIN (
        SELECT client_id, guarantor_id 
        FROM collateral 
        WHERE id IN (SELECT MAX(id) FROM collateral GROUP BY client_id)
    ) col ON col.client_id = c1.Id
    LEFT JOIN guarantor g ON g.id = col.guarantor_id
    WHERE la.status = 'approved'
    AND DATEDIFF(CURDATE(), la.application_date) <= la.repayment_period
    GROUP BY c1.Id, c1.fname, c1.surname, c1.phoneNumber, c2.passport_photo, g.kin1_first_name, g.kin1_last_name, g.kin1_phone_number
    HAVING active_loan_amount > 0
    ORDER BY overdue_payments DESC, active_loan_amount DESC
    LIMIT 10";
    
    // Execute query
    $result = mysqli_query($conn, $client_query);
    if (!$result) {
        die('Error executing query: ' . mysqli_error($conn));
    }

    $clients = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $clients[] = $row;
    }

    // Create client table with photos
    if (!empty($clients)) {
        $pdf->CreateClientTable($clients);
    } else {
        $pdf->Cell(0, 10, 'No client records found.', 0, 1, 'C');
    }
    
    // Add some space after the table
    $pdf->Ln(10);
    
    // Close PDF and output
    $pdf->Output();

    // Clean any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }

    // Output the PDF
    $pdf->Output('D', 'Business_Report_' . date('Y-m-d') . '.pdf');
    exit;

} elseif ($type === 'excel') {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Business_Report_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    // Create Excel content
    echo "Business Report - " . date('F j, Y') . "\n\n";
    
    // Client Statistics
    echo "Client Statistics\n";
    echo "Total Clients\t" . number_format($metrics['total_clients']) . "\n\n";
    
    // Loan Statistics
    echo "Loan Statistics\n";
    echo "Active Loans\t" . number_format($metrics['total_loans']) . "\n";
    echo "Total Loan Amount\tTSH " . number_format($metrics['total_loan_amount'], 2) . "\n";
    echo "Average Daily Payment\tTSH " . number_format($metrics['avg_daily_payment'], 2) . "\n\n";
    
    // Payment Statistics
    echo "Payment Statistics\n";
    echo "Total Collections\tTSH " . number_format($metrics['total_paid'], 2) . "\n";
    echo "Total Payments\t" . number_format($metrics['total_payments']) . "\n";
    echo "Average Payment\tTSH " . number_format($metrics['avg_payment'], 2) . "\n\n";
    
    // Overdue Statistics
    echo "Overdue Statistics\n";
    echo "Overdue Clients\t" . number_format($metrics['total_overdue']) . "\n";
    echo "Total Overdue Amount\tTSH " . number_format($metrics['total_overdue_amount'], 2) . "\n\n";
    
    // Today's Collections
    echo "Today's Collections\n";
    echo "Payments Today\t" . number_format($metrics['payments_today']) . "\n";
    echo "Amount Collected Today\tTSH " . number_format($metrics['amount_today'], 2) . "\n";
    
    exit;
} else {
    // Invalid type
    header("Location: generate_report.php");
    exit;
}
?>
