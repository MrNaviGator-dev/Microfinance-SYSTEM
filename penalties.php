<?php
session_start();
$is_modal_view = isset($_GET['view']) && $_GET['view'] === 'modal';
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

if (empty($_SESSION['worker'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}

$worker_id = $_SESSION['worker'];
$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

$client = null;
$error_message = '';
$success_message = '';

if ($client_id > 0) {
    // Updated query to fetch total amount paid for a more accurate pending day calculation
    $query = "SELECT 
        c.Id, c.fname, c.surname, 
        l.daily_payment, l.application_date, l.repayment_period, l.total_repayment,
        COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as total_paid
    FROM clients1 c
    JOIN loan_applications l ON c.Id = l.client_id
    WHERE c.Id = ? AND l.status = 'approved'";

    if ($stmt = mysqli_prepare($conn, $query)) {
        mysqli_stmt_bind_param($stmt, 'i', $client_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $client = $row;

            // Standardized logic for calculating pending days
            $application_date = new DateTime($client['application_date']);
            $payment_start_date = (clone $application_date)->modify('+1 day');
            $repayment_period = (int)$client['repayment_period'];
            $loan_end_date = (clone $payment_start_date)->modify('+' . ($repayment_period - 1) . ' days');
            $today = new DateTime();

            $calculation_end_date = min($today, $loan_end_date);
            
            $days_for_calculation = 0;
            if ($calculation_end_date >= $payment_start_date) {
                $days_for_calculation = $calculation_end_date->diff($payment_start_date)->days + 1;
            }

            $total_due_to_date = $days_for_calculation * $client['daily_payment'];
            $remaining_debt = max(0, $client['total_repayment'] - $client['total_paid']);
            $overdue_amount_calculated = max(0, $total_due_to_date - $client['total_paid']);
            $overdue_amount = min($overdue_amount_calculated, $remaining_debt);
            
            $pending_days = 0;
            if ($client['daily_payment'] > 0) {
                $pending_days = floor($overdue_amount / $client['daily_payment']);
            }
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_message = 'Client not found or loan not approved.';
    }
} else {
    $error_message = 'No client ID provided.';
}

if (isset($_POST['pay_penalty'])) {
    $amount_to_pay = floatval($_POST['amount']);
    if ($amount_to_pay > 0) {
        mysqli_begin_transaction($conn);
        try {
            $today_date = date('Y-m-d');
            $check_query = "SELECT id, amount FROM payments WHERE client_id = ? AND DATE(payment_date) = ?";
            $check_stmt = mysqli_prepare($conn, $check_query);
            mysqli_stmt_bind_param($check_stmt, 'is', $client_id, $today_date);
            mysqli_stmt_execute($check_stmt);
            $existing_payment = mysqli_stmt_get_result($check_stmt)->fetch_assoc();

            if ($existing_payment) {
                // Update existing payment for today
                $new_amount = $existing_payment['amount'] + $amount_to_pay;
                $update_query = "UPDATE payments SET amount = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'di', $new_amount, $existing_payment['id']);
                if (!mysqli_stmt_execute($update_stmt)) {
                    throw new Exception('Failed to update existing payment.');
                }
                $success_message = 'Overdue amount added to today\'s payment successfully.';
            } else {
                // Insert new payment record
                $date_part = date('Ymd');
                $query_last_num = "SELECT MAX(CAST(SUBSTRING_INDEX(receipt_number, '-', -1) AS UNSIGNED)) as last_num FROM payments WHERE receipt_number LIKE ?";
                $stmt_last_num = mysqli_prepare($conn, $query_last_num);
                $like_pattern = "RCP-$date_part-%";
                mysqli_stmt_bind_param($stmt_last_num, 's', $like_pattern);
                mysqli_stmt_execute($stmt_last_num);
                $res_last_num = mysqli_stmt_get_result($stmt_last_num)->fetch_assoc();
                $next_num = ($res_last_num['last_num'] ?? 0) + 1;
                $receipt_number = sprintf("RCP-%s-%04d", $date_part, $next_num);

                $insert_query = "INSERT INTO payments (client_id, amount, payment_date, receipt_number, staff_id) VALUES (?, ?, NOW(), ?, ?)";
                $insert_stmt = mysqli_prepare($conn, $insert_query);
                mysqli_stmt_bind_param($insert_stmt, 'idsi', $client_id, $amount_to_pay, $receipt_number, $worker_id);
                if (!mysqli_stmt_execute($insert_stmt)) {
                    throw new Exception('Failed to record new payment.');
                }
                $success_message = 'Overdue payment recorded successfully. Receipt: ' . $receipt_number;
            }
            mysqli_commit($conn);
            // Refresh client data to show updated status
            // Re-run the initial client query with proper statement handling
            $refresh_query = "SELECT 
                c.Id, c.fname, c.surname, c.phone,
                l.daily_payment, l.application_date, l.repayment_period, l.total_repayment,
                COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as total_paid
            FROM clients1 c
            JOIN loan_applications l ON c.Id = l.client_id
            WHERE c.Id = ? AND l.status = 'approved'";
            
            if ($refresh_stmt = mysqli_prepare($conn, $refresh_query)) {
                mysqli_stmt_bind_param($refresh_stmt, 'i', $client_id);
                mysqli_stmt_execute($refresh_stmt);
                $result = mysqli_stmt_get_result($refresh_stmt);
                if ($refreshed_client = mysqli_fetch_assoc($result)) {
                    $client = $refreshed_client;
                    // Standardized logic for calculating pending days
                    $application_date = new DateTime($client['application_date']);
                    $payment_start_date = (clone $application_date)->modify('+1 day');
                    $repayment_period = (int)$client['repayment_period'];
                    $loan_end_date = (clone $payment_start_date)->modify('+' . ($repayment_period - 1) . ' days');
                    $today = new DateTime();

                    $calculation_end_date = min($today, $loan_end_date);
                    
                    $days_for_calculation = 0;
                    if ($calculation_end_date >= $payment_start_date) {
                        $days_for_calculation = $calculation_end_date->diff($payment_start_date)->days + 1;
                    }

                    $total_due_to_date = $days_for_calculation * $client['daily_payment'];
                    $remaining_debt = max(0, $client['total_repayment'] - $client['total_paid']);
                    $overdue_amount_calculated = max(0, $total_due_to_date - $client['total_paid']);
                    $overdue_amount = min($overdue_amount_calculated, $remaining_debt);
                    
                    $pending_days = 0;
                    if ($client['daily_payment'] > 0) {
                        $pending_days = floor($overdue_amount / $client['daily_payment']);
                    }
                    
                    // Send SMS notification only after successful payment
                    if (isset($amount_to_pay) && isset($receipt_number)) {
                        require_once 'confirmPaymentSms.php';
                        $smsSender = new SmsSender();
                        
                        // Prepare SMS message
                        $client_name = $client['fname'] . ' ' . $client['surname'];
                        $message = "Habari $client_name,\n\n";
                        $message .= "Asante kwa malipo ya mkopo wako ya Tshs. " . number_format($amount_to_pay) . "\n";
                        $message .= "Maelezo ya malipo:\n";
                        $message .= "- Malipo ya leo: Tshs. " . number_format($amount_to_pay) . "\n";
                        $message .= "- Malipo ya kila siku: Tshs. " . number_format($client['daily_payment']) . "\n";
                        $message .= "- Namba ya slipi: $receipt_number\n";
                        $message .= "\nAsante kwa malipo yako!";
                        
                        // Send SMS
                        $smsResponse = $smsSender->sendSms($client['phone'], $message);
                        $smsResponseData = json_decode($smsResponse, true);
                        
                        // Log SMS status
                        $log_query = "INSERT INTO payment_confirmations (client_id, payment_id, payment_amount, sms_status, sms_response) 
                                     VALUES (?, ?, ?, ?, ?)";
                        
                        $stmt = mysqli_prepare($conn, $log_query);
                        $payment_id = mysqli_insert_id($conn);
                        $sms_status = isset($smsResponseData['success']) && $smsResponseData['success'] === true ? 'success' : 'failed';
                        mysqli_stmt_bind_param($stmt, "iidss", $client_id, $payment_id, $amount_to_pay, $sms_status, $smsResponse);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                }
                mysqli_stmt_close($refresh_stmt);
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error_message = 'Error processing payment: ' . $e->getMessage();
        }
        
        // Close statements only if they were initialized
        if (isset($check_stmt)) mysqli_stmt_close($check_stmt);
        if (isset($update_stmt)) mysqli_stmt_close($update_stmt);
        if (isset($stmt_last_num)) mysqli_stmt_close($stmt_last_num);
        if (isset($insert_stmt)) mysqli_stmt_close($insert_stmt);
    } else {
        $error_message = 'Amount must be greater than 0.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Overdue Amount</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #f0f4f8;
            color: #333;
            margin: 0;
            padding: 2rem;

            <?php if ($is_modal_view): ?>
            background-color: #fff; /* White background for modal view */
            padding: 1rem;
            <?php endif; ?>
        }
        .container {
            <?php if ($is_modal_view): ?>
            box-shadow: none;
            border-radius: 0;
            padding: 0;
            margin: 0;
            <?php endif; ?>
            max-width: 700px;
            margin: auto;
            background: #fff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            border-left: 5px solid #3b82f6;
        }
        .header {
            text-align: center;
            margin-bottom: 2rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 1rem;
        }
        .header h1 {
            color: #1e3a8a;
            font-size: 2rem;
            margin: 0;
        }
        .header p {
            color: #475569;
            font-size: 1.1rem;
        }
        .info-card {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .info-item h3 {
            color: #1d4ed8;
            font-size: 0.9rem;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        .info-item p {
            font-size: 1.2rem;
            font-weight: bold;
            color: #1e40af;
            margin: 0;
        }
        .amount-due p {
            color: #dc2626; /* Red for emphasis */
            font-size: 1.5rem;
        }
        .payment-form .form-group {
            margin-bottom: 1.5rem;
        }
        .payment-form label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #334155;
        }
        .payment-form input[type="number"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 1.1rem;
            box-sizing: border-box;
        }
        .pay-button {
            background-color: #2563eb;
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: background-color 0.3s ease;
        }
        .pay-button:hover {
            background-color: #1d4ed8;
        }
        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
            padding: 0.75rem 1.5rem;
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .back-button:hover {
            background-color: #dbeafe;
            transform: translateY(-1px);
        }
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .message.success {
            background-color: #dcfce7;
            color: #166534;
        }
        .message.error {
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Overdue Payment</h1>
            <?php if ($client): ?>
                <p>Client: <?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?></p>
            <?php endif; ?>
        </div>

        <?php if ($success_message): ?><div class="message success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="message error"><?php echo $error_message; ?></div><?php endif; ?>

        <?php if ($client && !$error_message): ?>
            <div class="info-card">
                <div class="info-item">
                    <h3>Pending Days</h3>
                    <p><?php echo $pending_days; ?> Day(s)</p>
                </div>
                <div class="info-item">
                    <h3>Daily Payment</h3>
                    <p>TSH <?php echo number_format($client['daily_payment'], 2); ?></p>
                </div>
                <div class="info-item amount-due" style="grid-column: 1 / -1;">
                    <h3>Total Amount Overdue</h3>
                    <p>TSH <?php echo number_format($overdue_amount, 2); ?></p>
                </div>
            </div>

            <?php if ($overdue_amount > 0): ?>
            <form class="payment-form" method="POST" action="">
                <input type="hidden" name="client_id" value="<?php echo $client_id; ?>">
                <div class="form-group">
                    <label for="amount">Amount to Pay</label>
                    <input type="number" id="amount" name="amount" value="<?php echo round($overdue_amount, 2); ?>" step="0.01" required>
                </div>
                <button type="submit" name="pay_penalty" class="pay-button">
                    <i class="fas fa-shield-alt"></i> Pay Overdue Amount
                </button>
            </form>
            <?php else: ?>
                <div class="message success">No overdue amount to be paid.</div>
            <?php endif; ?>

        <?php endif; ?>

        <?php if (!$is_modal_view): ?>
        <a href="payment_schedule.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Payment Schedule</a>
        <?php endif; ?>
    </div>
</body>
</html>
