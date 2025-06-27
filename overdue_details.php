<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

if (empty($_SESSION['worker'])) {
    header("Location: home_loan_dashboard.php");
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
    l.repayment_period,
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overdue Payment Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        
        body {
            background-color: #f8fafc;
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .calendar-day {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            width: 120px;
            margin: 5px;
            padding: 8px;
            text-align: center;
        }

        h1 {
            color: #1e40af;
            margin-bottom: 2rem;
            font-size: 1.5rem;
        }

        .client-card {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .client-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .client-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1e293b;
        }

        .payment-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .info-item {
            background: white;
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .info-label {
            font-size: 0.875rem;
            color: #64748b;
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1e293b;
        }

        .payment-calendar {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .calendar-day {
            background: white;
            padding: 0.75rem;
            border-radius: 6px;
            text-align: center;
            border: 1px solid #e2e8f0;
            width: 140px;
        }

        .calendar-date {
            font-size: 0.875rem;
            color: #64748b;
            margin-bottom: 0.5rem;
            white-space: nowrap;
        }

        .payment-status {
            font-size: 1.25rem;
            color: #64748b;
        }

        .paid {
            color: #16a34a;
        }

        .unpaid {
            color: #dc2626;
        }
        
        .rest {
            color: #9333ea;
            font-style: italic;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #1e40af;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-bottom: 2rem;
            transition: background-color 0.2s;
        }

        .back-button:hover {
            background: #1e3a8a;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="generate_report.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Back to Report
        </a>

        <h1>Overdue Payment Details</h1>

        <?php while ($client = mysqli_fetch_assoc($result)): ?>
            <div class="client-card">
                <div class="client-header">
                    <div class="client-name">
                        <?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?>
                    </div>
                </div>

                <div class="payment-info">
                    <div class="info-item">
                        <div class="info-label">Loan Amount</div>
                        <div class="info-value">TSH <?php echo number_format($client['loan_amount'], 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Total Repayment</div>
                        <div class="info-value">TSH <?php echo number_format($client['total_repayment'], 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Total Paid</div>
                        <div class="info-value">TSH <?php echo number_format($client['total_paid'], 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Remaining Balance</div>
                        <div class="info-value">TSH <?php echo number_format($client['remaining_balance'], 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Daily Payment</div>
                        <div class="info-value">TSH <?php echo number_format($client['daily_payment'], 2); ?></div>
                    </div>
                </div>

                <div class="payment-calendar">
                    <?php
                    // Get all payment dates for this client
                    // Get application date first for rest days
                    $app_query = "SELECT application_date FROM loan_applications WHERE client_id = ? AND status = 'approved'";
                    $stmt = mysqli_prepare($conn, $app_query);
                    mysqli_stmt_bind_param($stmt, 'i', $client['Id']);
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
                    mysqli_stmt_bind_param($stmt, 'i', $client['Id']);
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
                        mysqli_stmt_bind_param($stmt, 'i', $client['Id']);
                        mysqli_stmt_execute($stmt);
                        $date_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                        
                        if ($date_result) {
                            $start_date = new DateTime($date_result['start_date']);
                            $days_to_pay = $date_result['days_to_pay'];
                        }
                        
                        // Application date is already fetched above
                    }

                    // Show calendar based on repayment period, but not past today
                    if ($start_date) {
                        $repayment_days = (int)$client['repayment_period'];
                        $loan_end_date = (clone $start_date)->modify('+' . ($repayment_days - 1) . ' days');
                        
                        // The calendar should not extend beyond today's date
                        $today = new DateTime();
                        $calendar_end_date = ($loan_end_date < $today) ? $loan_end_date : $today;

                        $interval = new DateInterval('P1D');
                        // DatePeriod's end date is exclusive, so add one day to include the last day
                        $period_end_date = (clone $calendar_end_date)->modify('+1 day');
                        $date_range = new DatePeriod($start_date, $interval, $period_end_date);
                    }

                    $today = new DateTime();
                    foreach ($date_range as $date) {
                        if ($date > $today) continue; // Skip future dates
                        $date_str = $date->format('Y-m-d');
                        
                        // Check if this is a rest day (application day or next day)
                        $is_rest_day = false;
                        if ($application_date) {
                            $date_str = $date->format('Y-m-d');
                            $app_date_str = $application_date->format('Y-m-d');
                            $app_next_day = (clone $application_date)->modify('+1 day')->format('Y-m-d');
                            $is_rest_day = ($date_str === $app_date_str || $date_str === $app_next_day);
                        }
                        
                        $is_paid = isset($payments[$date_str]);
                        ?>
                        <div class="calendar-day">
                            <div class="calendar-date"><?php echo $date->format('M d, Y'); ?></div>
                            <div class="payment-status <?php echo $is_rest_day ? 'rest' : ($is_paid ? 'paid' : 'unpaid'); ?>">
                                <?php echo $is_rest_day ? 'REST DAY' : ($is_paid ? 'PAID' : 'NOT PAID'); ?>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
</html>
