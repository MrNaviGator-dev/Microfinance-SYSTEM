<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

if (empty($_SESSION['worker'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}

$worker_id = $_SESSION['worker'];
$query = "SELECT fname, lname FROM team_members WHERE id = '$worker_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    $first_name = $user['fname'];
    $last_name = $user['lname'];
} else {
    $first_name = "User";
    $last_name = "Not Found";
}

// Handle Search
$searchResults = [];
$error_message = '';

if (isset($_POST['search'])) {
    $search = trim($_POST['search']);
    
    if (empty($search)) {
        $error_message = 'Please enter a name to search';
    } else {
        $search = mysqli_real_escape_string($conn, $search);
        
        $today = date('Y-m-d H:i:s');
        $query = "SELECT 
            c.Id,
            c.fname,
            c.surname,
            c.phoneNumber,
            l.client_id,
            l.amount,
            l.repayment_period,
            l.total_repayment,
            l.daily_payment,
            l.application_date,
            l.status,
            l.control_number,
            DATE_ADD(l.application_date, INTERVAL 1 DAY) as payment_start_date,
            COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as amount_paid,
            GREATEST(0, l.total_repayment - COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0)) as remaining_debt,
            EXISTS(SELECT 1 FROM payments WHERE client_id = c.Id AND DATE(payment_date) = DATE(?)) as paid_today
        FROM clients1 c
        INNER JOIN loan_applications l ON c.Id = l.client_id
        WHERE (c.fname LIKE ? OR c.surname LIKE ?) AND l.status = 'approved'
        GROUP BY c.Id, c.fname, c.surname, c.phoneNumber, l.client_id, l.amount, l.repayment_period, l.total_repayment, l.daily_payment, l.application_date, l.status, l.control_number";
        
        if ($stmt = mysqli_prepare($conn, $query)) {
            $searchParam = "%$search%";
            mysqli_stmt_bind_param($stmt, 'sss', $today, $searchParam, $searchParam);
            
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($result)) {
                    // Correctly calculate pending days using logic from penalties.php
                    $application_date = new DateTime($row['application_date']);
                    // Payments start the day after application
                    $payment_start_date = (clone $application_date)->modify('+1 day');
                    $repayment_period = (int)$row['repayment_period'];
                    // The last day of the loan term
                    $loan_end_date = (clone $payment_start_date)->modify('+' . ($repayment_period - 1) . ' days');
                    $today = new DateTime();

                    // We calculate dues up to today or the end of the loan, whichever is earlier.
                    $calculation_end_date = min($today, $loan_end_date);
                    
                    $days_for_calculation = 0;
                    if ($calculation_end_date >= $payment_start_date) {
                        // Calculate the number of days from the start date to the calculation end date
                        $days_for_calculation = $calculation_end_date->diff($payment_start_date)->days + 1;
                    }

                    $total_due_to_date = $days_for_calculation * $row['daily_payment'];
                    $remaining_debt = $row['remaining_debt']; // Already calculated in SQL
                    $amount_paid = $row['amount_paid']; // Already calculated in SQL

                    $overdue_amount_calculated = max(0, $total_due_to_date - $amount_paid);
                    $amount_overdue = min($overdue_amount_calculated, $remaining_debt);
                    
                    $pending_days = 0;
                    if ($row['daily_payment'] > 0) {
                        $pending_days = floor($amount_overdue / $row['daily_payment']);
                    }
                    
                    $row['pending_days'] = $pending_days;
                    $searchResults[] = $row;
                }
            } else {
                $error_message = "Error executing search: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "Error preparing search query: " . mysqli_error($conn);
        }
    }
}

// Handle Payment
if (isset($_POST['make_payment'])) {
    $client_id = intval($_POST['client_id']); 
    $amount = floatval($_POST['amount']); 
    $payment_date = date('Y-m-d H:i:s');
    $today_date = date('Y-m-d');
    
    // Get client and loan details
    $client_query = "SELECT c.fname, c.surname, c.phoneNumber, 
                           l.amount as loan_amount,
                           l.daily_payment,
                           l.repayment_period,
                           l.application_date
                    FROM clients1 c 
                    JOIN loan_applications l ON c.Id = l.client_id 
                    WHERE c.Id = ?";
    $client_stmt = mysqli_prepare($conn, $client_query);
    mysqli_stmt_bind_param($client_stmt, 'i', $client_id);
    mysqli_stmt_execute($client_stmt);
    $client_result = mysqli_stmt_get_result($client_stmt);
    $client_data = mysqli_fetch_assoc($client_result);
    
    if (!$client_data) {
        $error_message = "Client not found";
        exit;
    }
    
    // Check if payment already exists for this date
    $check_query = "SELECT COUNT(*) as payment_count FROM payments 
                    WHERE client_id = ? AND DATE(payment_date) = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'is', $client_id, $today_date);
    mysqli_stmt_execute($check_stmt);
    $result = mysqli_stmt_get_result($check_stmt);
    $row = mysqli_fetch_assoc($result);
    
    if ($row['payment_count'] > 0) {
        $error_message = "Payment for today's date (" . date('d/m/Y') . ") already exists. Please wait until tomorrow to make another payment.";
    } else {
        mysqli_begin_transaction($conn);
    
    try {
        // Generate receipt number (format: RCP-YYYYMMDD-XXXX)
        $date_part = date('Ymd');
        $query = "SELECT MAX(CAST(SUBSTRING_INDEX(receipt_number, '-', -1) AS UNSIGNED)) as last_num 
                 FROM payments 
                 WHERE receipt_number LIKE 'RCP-$date_part-%'";
        $result = mysqli_query($conn, $query);
        if (!$result) {
            throw new Exception("Error checking receipt numbers: " . mysqli_error($conn));
        }
        
        $row = mysqli_fetch_assoc($result);
        $last_num = $row['last_num'] ?? 0;
        $next_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        $receipt_number = "RCP-$date_part-$next_num";
        
        // Insert the payment with receipt number and payment method
        $insert_query = "INSERT INTO payments (client_id, amount, payment_date, payment_method, receipt_number) 
                         VALUES (?, ?, ?, 'At Office', ?)";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, 'idss', $client_id, $amount, $payment_date, $receipt_number);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error executing statement: " . mysqli_stmt_error($stmt));
        }
        
        $payment_id = mysqli_insert_id($conn);
        if (!$payment_id) {
            throw new Exception("Error: Payment was not inserted properly");
        }
        
        // Send SMS notification
        require_once 'confirmPaymentSms.php';
        $smsSender = new SmsSender();
        
        // Prepare SMS message
        $client_name = $client_data['fname'] . ' ' . $client_data['surname'];
        $message = "Habari $client_name,\n\n";
        $message .= "Asante kwa malipo ya mkopo wako ya Tshs. " . number_format($amount) . "\n";
        $message .= "Maelezo ya malipo:\n";
        $message .= "- Malipo ya leo: Tshs. " . number_format($amount) . "\n";
        $message .= "- Malipo ya kila siku: Tshs. " . number_format($client_data['daily_payment']) . "\n";
        $message .= "- Namba ya slipi: $receipt_number\n";
        $message .= "\nAsante kwa malipo yako!";
        
        // Send SMS using SmsSender class
        $smsResponse = $smsSender->sendSms($client_data['phoneNumber'], $message);
        $smsResponseData = json_decode($smsResponse, true);
        
        // Check if SMS was sent successfully
        $smsStatus = isset($smsResponseData['success']) && $smsResponseData['success'] === true ? 'success' : 'failed';
        
        // Log SMS status
        $log_query = "INSERT INTO payment_confirmations (client_id, payment_id, payment_amount, sms_status, sms_response) 
                     VALUES (?, ?, ?, ?, ?)";
        
        if (!$stmt = mysqli_prepare($conn, $log_query)) {
            throw new Exception("Error preparing statement: " . mysqli_error($conn));
        }
        
        if (!mysqli_stmt_bind_param($stmt, "iidss", $client_id, $payment_id, $amount, 
                                   $smsStatus, 
                                   $smsResponse)) {
            throw new Exception("Error binding parameters: " . mysqli_stmt_error($stmt));
        }
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error executing statement: " . mysqli_stmt_error($stmt));
        }
        
        mysqli_commit($conn);
        $_SESSION['last_payment_id'] = $payment_id;
        $success_message = "Payment processed successfully! Receipt number: " . $receipt_number . 
                           "\nSMS notification sent to client.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_message = "Error processing payment: " . $e->getMessage();
    }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Schedule</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Times New Roman', Times, serif;
        }

        body {
            background: linear-gradient(135deg, #f6f8fc 0%, #f0f4f8 100%);
            color: #1a1a1a;
            min-height: 100vh;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }

        .dashboard-header {
            background: #fff;
            padding: 2rem;
            border-radius: 24px;
            margin-bottom: 2rem;
            color: #1e293b;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 10px 15px -3px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
            border: 2px solid #3b82f6;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0) 100%);
            pointer-events: none;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .welcome-text {
            font-size: 1.875rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.025em;
        }

        .date-text {
            font-size: 1rem;
            font-weight: 500;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .date-text i {
            color: #60a5fa;
        }

        .header-buttons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .back-button {
            background: #eff6ff;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            color: #1d4ed8;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            border: 1px solid #93c5fd;
        }

        .back-button:hover {
            background: #dbeafe;
            color: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(29, 78, 216, 0.1);
        }

        .dashboard-button {
            background: #1d4ed8;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            border: 1px solid #1e40af;
        }

        .dashboard-button:hover {
            background: #1e40af;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(29, 78, 216, 0.2);
        }

        .back-button i {
            font-size: 1rem;
            transition: transform 0.3s ease;
        }

        .back-button:hover i {
            transform: translateX(-3px);
        }

        .search-section {
            background: white;
            padding: 1.25rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .search-form {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .search-form:focus-within {
            background: white;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        .search-input {
            flex: 1;
            padding: 0.875rem 1.25rem;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 0.875rem;
            color: #1e293b;
            outline: none;
            border-radius: 12px;
            transition: all 0.2s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .search-input:focus {
            border-color: #94a3b8;
            background: white;
            box-shadow: 0 2px 4px rgba(148, 163, 184, 0.1);
        }

        .search-input::placeholder {
            color: #94a3b8;
        }

        .search-button {
            padding: 1rem 1.75rem;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 700;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            font-family: 'Times New Roman', Times, serif;
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.2);
        }

        .search-button i {
            font-size: 0.875rem;
        }

        .search-button:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 7px 10px rgba(37, 99, 235, 0.3);
        }

        .results-section {
            background: white;
            padding: 1rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 1rem 0;
        }

        table {
            width: 100%;
            min-width: 1400px;
            border-collapse: separate;
            border-spacing: 0 0.75rem;
            margin: 0;
            padding: 0;
            table-layout: auto;
        }

        th {
            padding: 0 1.5rem 0.75rem 1.5rem;
            text-align: left;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            font-weight: 600;
            background: transparent;
        }

        td {
            padding: 1.25rem 1.5rem;
            text-align: left;
            background: white;
            position: relative;
        }

        tr td:first-child {
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
        }

        tr td:last-child {
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
        }

        tbody tr {
            transition: all 0.2s ease;
        }

        tbody tr:hover td {
            background: #f8fafc;
            transform: translateY(-1px);
        }



        td.amount, td.total, td.daily {
            text-align: right;
            font-family: monospace;
        }

        th {
            background-color: #f8fafc;
            font-weight: 600;
            color: #4b5563;
            position: sticky;
            top: 0;
        }

        tr:hover {
            background-color: #f9fafb;
        }

        td {
            vertical-align: middle;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-paid {
            background-color: #f0fdf4;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .status-pending {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fcd34d;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .back-button i {
            font-size: 1.1rem;
        }

        .action-buttons {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .pay-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #86efac;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .pay-button:hover {
            background: #dcfce7;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.1);
        }

        .pay-button i {
            font-size: 0.875rem;
            color: #22c55e;
        }

        .print-receipt-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #93c5fd;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .print-receipt-btn:hover {
            background: #dbeafe;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(29, 78, 216, 0.1);
        }

        .print-receipt-btn i {
            font-size: 0.875rem;
            color: #3b82f6;
        }
        .pay-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .history-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .history-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .print-receipt-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-left: 0.75rem;
        }

        .print-receipt-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .message {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .message.success {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .message.error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .btn-receipt {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-left: 0.75rem;
        }

        .btn-receipt:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .btn-penalty-custom {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.3rem 0.6rem; /* Further adjusted padding */
            background: #fffbeb;       /* Light yellow background (like .status-pending) */
            color: #b45309;          /* Dark amber text (like .status-pending) */
            border: 1px solid #fcd34d; /* Amber border (like .status-pending) */
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            text-decoration: none; /* Ensure it doesn't look like a plain link */
        }

        .btn-penalty-custom:hover {
            background: #fff3cd;       /* Slightly darker light yellow on hover */
            color: #b45309;
            border-color: #fbc531;   /* Slightly darker amber border on hover */
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(180, 83, 9, 0.15); /* Subtle shadow with amber tint */
        }

        .btn-penalty-custom i {
            font-size: 0.75rem;
            color: #f59e0b;          /* Brighter amber for icon (like btn-warning background) */
        }

        .btn-penalties {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #c82333 0%, #a71d2a 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-left: 0.75rem;
        }

        .btn-penalties:hover {
            background: linear-gradient(135deg, #a71d2a 0%, #7f142e 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.6);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 4% auto;
            border: 1px solid #888;
            width: 90%;
            max-width: 850px;
            height: 90%;
            position: relative;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            padding: 0; /* Remove padding from container */
        }
        .modal-body {
            flex-grow: 1;
            overflow-y: auto;
            padding: 20px;
            padding-top: 40px; /* Space for the close button */
        }
        .modal-body iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        .modal-footer {
            padding: 1rem;
            text-align: right;
            border-top: 1px solid #e5e7eb;
            background-color: #f9fafb;
            border-bottom-left-radius: 10px;
            border-bottom-right-radius: 10px;
        }
        .btn-close-bottom {
            padding: 0.6rem 1.2rem;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .btn-close-bottom:hover {
            background-color: #5a6268;
        }
        .close-button {
            color: #aaa;
            position: absolute;
            top: 10px;
            right: 25px;
            font-size: 35px;
            font-weight: bold;
            cursor: pointer;
        }
        .close-button:hover,
        .close-button:focus {
            color: black;
            text-decoration: none;
        }
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 2rem;
            border: 1px solid #e2e8f0;
            width: 80%;
            max-width: 500px;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
            position: relative;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        .modal-header h2 {
            font-size: 1.5rem;
            color: #1e293b;
        }

        .modal-header .close-button {
            color: #aaa;
            background: transparent;
            border: none;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .modal-body p {
            margin-bottom: 1rem;
            font-size: 1.1rem;
            color: #475569;
        }

        .modal-body p strong {
            color: #1e293b;
        }

        .modal-body .form-group {
            margin-bottom: 1.5rem;
        }

        .modal-body .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #334155;
        }

        .modal-body .form-control {
            width: 100%;
            padding: 0.875rem 1.25rem;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        .modal-body .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        .modal-footer {
            text-align: right;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .modal-footer .btn-submit {
            padding: 0.875rem 2rem;
            background: #1d4ed8;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        .modal-footer .btn-submit:hover {
            background: #1e40af;
            transform: translateY(-1px);
        }
        .client-name { white-space: nowrap; }

        /* Penalty Modal Specific Styles */
        #penalty-modal .modal-content {
            width: 90%;
            max-width: 950px; /* Adjusted width */
            height: 90%; /* Increased height */
        }

        #penalty-modal .modal-body {
            height: calc(100% - 120px); /* Adjust based on header/footer height */
            padding: 0;
            overflow: hidden;
        }

        #penalty-iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="header-content">
                <div>
                    <div class="welcome-text">Payment Schedule</div>
                    <div class="date-text">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo date('l, d M Y'); ?>
                    </div>
                </div>
                <div class="header-buttons">
                    
                    
                    <a href="main_dashboard.php" class="dashboard-button">
                        <i class="fas fa-th-large"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
            </div>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
                <?php if (isset($_SESSION['last_payment_id'])): ?>
                    <a href="generate_receipt.php?payment_id=<?php echo $_SESSION['last_payment_id']; ?>&action=print" target="_blank" class="print-receipt-btn">
                        <i class="fas fa-print"></i>
                        <span>Print Receipt</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="search-section">
            <form method="POST" class="search-form" onsubmit="return validateSearch(this);">
                <input type="text" name="search" class="search-input" placeholder="Search by client name..." value="<?php echo isset($_POST['search']) ? htmlspecialchars(trim($_POST['search'])) : ''; ?>" required>
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </form>
        </div>
        
        <?php if (!empty($searchResults)): ?>
    <?php
    // Check if any client has an outstanding balance to determine if the penalty column should be shown.
    $showPenaltyColumn = false;
    foreach ($searchResults as $client) {
        if (($client['total_repayment'] - $client['amount_paid']) > 0) {
            $showPenaltyColumn = true;
            break;
        }
    }
    ?>
            <div class="results-section">
                <table>
                    <thead>
                        <tr>
                            <th>Client Name</th>
                            <th>PHONE NUMBER</th>
                            <th>CONTROL NUMBER</th>
                            <th>Loan Amount</th>
                            <th>Total Repayment</th>
                            <th>Amount Paid</th>
                            <th>Remaining</th>
                            <th>Daily Payment</th>
                            <?php if ($showPenaltyColumn): ?><th>Pay Fine</th><?php endif; ?>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($searchResults as $client): ?>
                        <tr>
                            <td class="client-name"><?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?></td>
                            <td><?php echo htmlspecialchars($client['phoneNumber']); ?></td>
                            <td><?php echo htmlspecialchars($client['control_number'] ?? ''); ?></td>
                            <td class="amount">TSH <?php echo number_format($client['amount'], 2); ?></td>
                            <td class="total">TSH <?php echo number_format($client['total_repayment'], 2); ?></td>
                            <td>TSH <?php echo number_format($client['amount_paid'], 2); ?></td>
                            <td>TSH <?php echo number_format(max($client['total_repayment'] - $client['amount_paid'], 0), 2); ?></td>
                            <td class="daily">TSH <?php echo number_format($client['daily_payment'], 2); ?></td>
                            <?php if ($showPenaltyColumn): ?>
                            <td>
                                <?php if ($client['total_repayment'] - $client['amount_paid'] > 0): ?>
                                    <button data-url="penalties.php?client_id=<?php echo htmlspecialchars($client['Id']); ?>" class="btn-penalties">Penalties</button>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td>
                                <?php if ($client['amount_paid'] >= $client['total_repayment']): ?>
                                    <span class="status-badge status-paid">Fully Paid</span>
                                <?php elseif ($client['paid_today']): ?>
                                    <span class="status-badge status-paid">Paid Today</span>
                                <?php else: ?>
                                    <?php if ($client['pending_days'] > 0 && $client['total_repayment'] - $client['amount_paid'] > 0): ?>
                                        <span class="status-badge status-pending"><?php echo $client['pending_days']; ?> Days Due</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (round($client['remaining_debt'], 2) > 0): ?>
                                <div class="action-buttons">
                                    <?php if (!$client['paid_today']): ?>
                                        <button type="button" class="pay-button open-payment-modal" 
                                            data-client-id="<?php echo $client['Id']; ?>" 
                                            data-client-name="<?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?>"
                                            data-daily-payment="<?php echo $client['daily_payment']; ?>"
                                            data-remaining-debt="<?php echo $client['remaining_debt']; ?>">
                                            <i class="fas fa-dollar-sign"></i>
                                            <span>Make Payment</span>
                                        </button>
                                    <?php endif; ?>
                                    <!-- <a href="payment_history.php?client_id=<?php echo $client['Id']; ?>" class="history-button"> -->
                                        <!-- <i class="fas fa-history"></i> -->
                                        <!-- View History -->
                                    <!-- </a> -->
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif (isset($_POST['search'])): ?>
            <p>No results found.</p>
        <?php endif; ?>
    </div>
    <script>
        function validateSearch(form) {
            const searchInput = form.search.value.trim();
            if (searchInput === '') {
                alert('Please enter a name to search');
                return false;
            }
            return true;
        }
    </script>

<!-- Payment Modal -->
<div id="payment-modal" class="modal">
    <div class="modal-content">
        <form method="POST" action="">
            <div class="modal-header">
                <h2>Make a Payment</h2>
                <button type="button" class="close-button">&times;</button>
            </div>
            <div class="modal-body">
                <p>Client: <strong id="modal-client-name"></strong></p>
                <p>Remaining Debt: <strong id="modal-remaining-debt"></strong></p>
                <input type="hidden" name="client_id" id="modal-client-id">
                <div class="form-group">
                    <label for="modal-amount">Payment Amount</label>
                    <input type="number" name="amount" id="modal-amount" class="form-control" step="0.01" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="make_payment" class="btn-submit">Record Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- Penalty Modal -->
<div id="penalty-modal" class="modal">
    <div class="modal-content">
        <span class="close-button">&times;</span>
        <div class="modal-body">
            <iframe id="penalty-iframe" src=""></iframe>
        </div>
        <div class="modal-footer">
            <button class="btn-close-bottom">Close</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Penalty Modal Logic
    const penaltyModal = document.getElementById('penalty-modal');
    if (penaltyModal) {
        const iframe = document.getElementById('penalty-iframe');
        const closeButton = penaltyModal.querySelector('.close-button');
        const closeButtonBottom = penaltyModal.querySelector('.btn-close-bottom');

        document.querySelectorAll('.btn-penalties').forEach(button => {
            button.addEventListener('click', function() {
                const url = this.getAttribute('data-url');
                iframe.src = url + '&view=modal';
                penaltyModal.style.display = 'block';
            });
        });

        function closePenaltyModal() {
            penaltyModal.style.display = 'none';
            iframe.src = '';
            location.reload();
        }

        closeButton.addEventListener('click', closePenaltyModal);
        closeButtonBottom.addEventListener('click', closePenaltyModal);

        window.addEventListener('click', function(event) {
            if (event.target == penaltyModal) {
                closePenaltyModal();
            }
        });
    }

    // Payment Modal Logic
    const paymentModal = document.getElementById('payment-modal');
    if (paymentModal) {
        const closePaymentButton = paymentModal.querySelector('.close-button');
        const openModalButtons = document.querySelectorAll('.open-payment-modal');

        openModalButtons.forEach(button => {
            button.addEventListener('click', function() {
                const clientId = this.dataset.clientId;
                const clientName = this.dataset.clientName;
                const dailyPayment = this.dataset.dailyPayment;
                const remainingDebt = parseFloat(this.dataset.remainingDebt);

                document.getElementById('modal-client-id').value = clientId;
                document.getElementById('modal-client-name').textContent = clientName;
                document.getElementById('modal-remaining-debt').textContent = 'TSH ' + remainingDebt.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                
                const amountInput = document.getElementById('modal-amount');
                amountInput.value = dailyPayment;
                amountInput.placeholder = dailyPayment;
                amountInput.max = remainingDebt;

                paymentModal.style.display = 'block';
            });
        });

        function closePaymentModal() {
            paymentModal.style.display = 'none';
        }

        closePaymentButton.addEventListener('click', closePaymentModal);

        window.addEventListener('click', function(event) {
            if (event.target == paymentModal) {
                closePaymentModal();
            }
        });
    }
});
</script>

</body>
</html>