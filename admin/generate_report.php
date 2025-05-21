<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

if (empty($_SESSION['Admin'])) {
    header("Location: ../home_loan_dashboard.php");
    exit();
}

// Get user info
$worker_id = $_SESSION['Admin'];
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

// Get business metrics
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
    COUNT(p.id) as total_today,
    COALESCE(SUM(p.amount), 0) as amount_today
FROM payments p
INNER JOIN clients1 c ON p.client_id = c.Id
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved' AND DATE(p.payment_date) = ?";

if ($stmt = mysqli_prepare($conn, $query)) {
    mysqli_stmt_bind_param($stmt, 's', $today);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $today_stats = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
} else {
    // If prepare fails, use a default value
    $today_stats = array('total_today' => 0, 'amount_today' => 0);
}

$metrics['payments_today'] = $today_stats['total_today'];
$metrics['amount_today'] = $today_stats['amount_today'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Report</title>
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
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .date-text {
            font-size: 1rem;
            opacity: 0.9;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .metric-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .metric-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-size: 1.25rem;
        }

        .metric-title {
            font-size: 1rem;
            font-weight: 500;
            color: #4b5563;
        }

        .metric-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: #111827;
        }

        .details-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #1e40af;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.875rem;
            margin-top: 1rem;
            transition: background-color 0.2s;
        }

        .details-button:hover {
            background: #1e3a8a;
        }

        .metric-subtitle {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.25rem;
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
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .download-section {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .download-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .download-pdf {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
        }

        .download-excel {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
        }

        .download-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .clients-icon { background-color: #dbeafe; color: #2563eb; }
        .loans-icon { background-color: #dcfce7; color: #16a34a; }
        .payments-icon { background-color: #fef3c7; color: #d97706; }
        .overdue-icon { background-color: #fee2e2; color: #dc2626; }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="header-content">
                <div>
                    <div class="welcome-text">Business Report</div>
                    <div class="date-text"><?php echo date('l, F j, Y'); ?></div>
                </div>
                <a href="admin_home_dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <div class="metrics-grid">
            <!-- Clients Metrics -->
            <div class="metric-card">
                <div class="metric-header">
                    <div class="metric-icon clients-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="metric-title">Total Clients</div>
                </div>
                <div class="metric-value"><?php echo number_format($metrics['total_clients']); ?></div>
                <div class="metric-subtitle">Registered clients in the system</div>
            </div>

            <!-- Loans Metrics -->
            <div class="metric-card">
                <div class="metric-header">
                    <div class="metric-icon loans-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="metric-title">Active Loans</div>
                </div>
                <div class="metric-value"><?php echo number_format($metrics['total_loans']); ?></div>
                <div class="metric-subtitle">
                    Total Amount: TSH <?php echo number_format($metrics['total_loan_amount'], 2); ?>
                </div>
            </div>

            <!-- Payments Metrics -->
            <div class="metric-card">
                <div class="metric-header">
                    <div class="metric-icon payments-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="metric-title">Total Collections</div>
                </div>
                <div class="metric-value">TSH <?php echo number_format($metrics['total_paid'], 2); ?></div>
                <div class="metric-subtitle">
                    <?php echo number_format($metrics['total_payments']); ?> payments received
                </div>
            </div>

            <!-- Overdue Metrics -->
            <div class="metric-card">
                <div class="metric-header">
                    <div class="metric-icon overdue-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="metric-title">Overdue Payments</div>
                </div>
                <div class="metric-value"><?php echo number_format($metrics['total_overdue']); ?> clients</div>
                <div class="metric-subtitle">
                    Amount: TSH <?php echo number_format($metrics['total_overdue_amount'], 2); ?>
                </div>
                <?php if ($metrics['total_overdue'] > 0): ?>
                    <div class="button-group" style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <a href="overdue_pdf.php" class="details-button" style="background: #dc2626;">
                            <i class="fas fa-file-pdf"></i>
                            Download PDF Overdue
                        </a>
                        <a href="overdue_details.php" class="details-button">
                            <i class="fas fa-info-circle"></i>
                            View Payment Details
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Today's Collections -->
            <div class="metric-card">
                <div class="metric-header">
                    <div class="metric-icon payments-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="metric-title">Today's Collections</div>
                </div>
                <div class="metric-value">TSH <?php echo number_format($metrics['amount_today'], 2); ?></div>
                <div class="metric-subtitle">
                    <?php echo number_format($metrics['payments_today']); ?> payments today
                </div>
            </div>

            <!-- Average Metrics -->
            <div class="metric-card">
                <div class="metric-header">
                    <div class="metric-icon loans-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="metric-title">Average Metrics</div>
                </div>
                <div class="metric-value">TSH <?php echo number_format($metrics['avg_daily_payment'], 2); ?></div>
                <div class="metric-subtitle">
                    Average daily payment per client
                </div>
            </div>
        </div>

        <div class="download-section">
            <a href="download_report.php?type=pdf" class="download-button download-pdf">
                <i class="fas fa-file-pdf"></i>
                Download PDF Report
            </a>
            <a href="download_report.php?type=excel" class="download-button download-excel">
                <i class="fas fa-file-excel"></i>
                Download Excel Report
            </a>
        </div>
    </div>
</body>
</html>
