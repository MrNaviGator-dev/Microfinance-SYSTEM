<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';
require('fpdf186/fpdf.php');

if (empty($_SESSION['Admin'])) {
    header("Location: ../home_loan_dashboard.php");
    exit();
}

// Get overdue clients with their payment details
$query = "SELECT 
    c.Id,
    c.fname,
    c.surname,
    l.amount as loan_amount,
    l.daily_payment,
    l.application_date,
    l.total_repayment,
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as total_paid,
    l.total_repayment - COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as remaining_balance,
    DATEDIFF(CURDATE(), l.application_date) as days_since_start
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved'
AND (DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) * l.daily_payment) - 
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) > 0
ORDER BY days_since_start DESC
LIMIT 5";

$result = mysqli_query($conn, $query);

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'Overdue Payments Report', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 10, 'Generated on: ' . date('F j, Y'), 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }

    function ClientHeader($name) {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(230, 230, 230);
        $this->Cell(0, 8, $name, 0, 1, 'L', true);
        $this->Ln(2);
    }

    function PaymentInfo($label, $value) {
        $this->SetFont('Arial', '', 8);
        $this->Cell(30, 6, $label . ':', 0);
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(0, 6, $value, 0, 1);
    }

    function PaymentCalendar($client_id, $start_date, $conn) {
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 10, 'Payment History:', 0, 1);
        
        // Get all payment dates for this client
        // Get application date first
        $app_query = "SELECT application_date FROM loan_applications WHERE client_id = ? AND status = 'approved'";
        $stmt = mysqli_prepare($conn, $app_query);
        mysqli_stmt_bind_param($stmt, 'i', $client_id);
        mysqli_stmt_execute($stmt);
        $app_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $application_date = $app_result ? new DateTime($app_result['application_date']) : null;

        $payment_query = "SELECT 
            DATE(p.payment_date) as payment_date,
            SUM(p.amount) as amount_paid,
            DATE_ADD(l.application_date, INTERVAL 2 DAY) as start_date,
            DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 2 DAY)) + 1 as days_to_pay
        FROM loan_applications l
        LEFT JOIN payments p ON p.client_id = l.client_id AND DATE(p.payment_date) <= CURDATE()
        WHERE l.client_id = ? AND l.status = 'approved'
        GROUP BY DATE(p.payment_date)";
        
        $stmt = mysqli_prepare($conn, $payment_query);
        mysqli_stmt_bind_param($stmt, 'i', $client_id);
        mysqli_stmt_execute($stmt);
        $payment_result = mysqli_stmt_get_result($stmt);
        
        $payments = [];
        $start_date = null;
        $days_to_pay = 0;
        
        while ($payment = mysqli_fetch_assoc($payment_result)) {
            if ($start_date === null) {
                $start_date = new DateTime($payment['start_date']);
                $days_to_pay = $payment['days_to_pay'];
            }
            if ($payment['payment_date']) {
                $payments[$payment['payment_date']] = $payment['amount_paid'];
            }
        }
        
        if ($start_date === null) {
            // If no payments found, get start date from loan application
            $date_query = "SELECT 
                DATE_ADD(application_date, INTERVAL 1 DAY) as start_date,
                DATEDIFF(CURDATE(), DATE_ADD(application_date, INTERVAL 1 DAY)) + 1 as days_to_pay
            FROM loan_applications 
            WHERE client_id = ? AND status = 'approved'";
            
            $stmt = mysqli_prepare($conn, $date_query);
            mysqli_stmt_bind_param($stmt, 'i', $client_id);
            mysqli_stmt_execute($stmt);
            $date_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            
            if ($date_result) {
                $start_date = new DateTime($date_result['start_date']);
                $days_to_pay = $date_result['days_to_pay'];
            }
        }

        // Create calendar grid
        $this->SetFont('Arial', '', 9);
        $cellWidth = 25;
        $cellHeight = 10;
        $cols = 7;
        $col = 0;

        // Set smaller column widths
        $dateWidth = 25;
        $statusWidth = 25;
        $amountWidth = 25;
        $cellHeight = 5; // Smaller height
        
        // Headers
        $this->SetFillColor(230, 230, 230);
        $this->SetFont('Arial', 'B', 8); // Smaller font for headers
        $this->Cell($dateWidth, $cellHeight, 'Date', 1, 0, 'C', true);
        $this->Cell($statusWidth, $cellHeight, 'Status', 1, 0, 'C', true);
        $this->Cell($amountWidth, $cellHeight, 'Amount', 1, 1, 'C', true);

        // Payment dates - start from one day after loan application
        if ($start_date) {
            $current_date = clone $start_date;
            $end_date = new DateTime(); // Only up to today
        }

        while ($current_date <= $end_date) {
            $date_str = $current_date->format('Y-m-d');
            
            // Check if this is a rest day (application day or next day)
            $is_rest_day = false;
            if ($application_date) {
                $date_str = $current_date->format('Y-m-d');
                $app_date_str = $application_date->format('Y-m-d');
                $app_next_day = (clone $application_date)->modify('+1 day')->format('Y-m-d');
                $is_rest_day = ($date_str === $app_date_str || $date_str === $app_next_day);
            }
            
            $is_paid = isset($payments[$date_str]);
            
            $this->Cell($dateWidth, $cellHeight, $current_date->format('M d, Y'), 1, 0, 'C');
            
            // Set color based on status
            if ($is_rest_day) {
                $this->SetTextColor(147, 51, 234); // Purple for rest days
            } else if ($is_paid) {
                $this->SetTextColor(22, 163, 74); // Green for paid
            } else {
                $this->SetTextColor(220, 38, 38); // Red for not paid
            }
            
            $this->Cell($statusWidth, $cellHeight, $is_rest_day ? 'REST DAY' : ($is_paid ? 'PAID' : 'NOT PAID'), 1, 0, 'C');
            $this->Cell($amountWidth, $cellHeight, $is_rest_day ? '-' : ($is_paid ? number_format($payments[$date_str], 2) : '-'), 1, 1, 'C');
            
            // Reset text color and font
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 8);
            
            $current_date->modify('+1 day');
        }
        
        $this->Ln(10);
    }
}

// Create PDF
$pdf = new PDF();
$pdf->AddPage();

while ($client = mysqli_fetch_assoc($result)) {
    $pdf->ClientHeader($client['fname'] . ' ' . $client['surname']);
    
    $pdf->PaymentInfo('Loan Amount', 'TSH ' . number_format($client['loan_amount'], 2));
    $pdf->PaymentInfo('Total Repayment', 'TSH ' . number_format($client['total_repayment'], 2));
    $pdf->PaymentInfo('Total Paid', 'TSH ' . number_format($client['total_paid'], 2));
    $pdf->PaymentInfo('Remaining Balance', 'TSH ' . number_format($client['remaining_balance'], 2));
    $pdf->PaymentInfo('Daily Payment', 'TSH ' . number_format($client['daily_payment'], 2));
    
    $pdf->Ln(5);
    $pdf->PaymentCalendar($client['Id'], $client['application_date'], $conn);
    $pdf->AddPage();
}

// Output PDF
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="overdue_payments.pdf"');
$pdf->Output('D', 'overdue_payments.pdf');
$pdf->Output('D', 'overdue_payments.pdf');
