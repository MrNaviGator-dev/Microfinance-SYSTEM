<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

// Check admin session
if (empty($_SESSION['Admin'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}

// Get client ID from URL
$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
if ($client_id <= 0) {
    die("Invalid client ID");
}

// Fetch client information
$client_query = "SELECT 
    c.Id,
    c.fname,
    c.surname,
    l.amount as loan_amount,
    l.total_repayment,
    l.daily_payment,
    l.repayment_period,
    l.application_date as registration_date,
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as total_paid
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE c.Id = ?";

$client_stmt = mysqli_prepare($conn, $client_query);
if (!$client_stmt) {
    die("Error preparing client query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($client_stmt, 'i', $client_id);
if (!mysqli_stmt_execute($client_stmt)) {
    die("Error executing client query: " . mysqli_stmt_error($client_stmt));
}

$client_result = mysqli_stmt_get_result($client_stmt);
if (!$client_result) {
    die("Error getting client result: " . mysqli_error($conn));
}

$client_info = mysqli_fetch_assoc($client_result);
if (!$client_info) {
    die("Client not found");
}

// Get payment history with registrar information using subquery approach
$payment_sql = "SELECT p.id, p.amount, p.payment_date, p.receipt_number, 
    COALESCE((SELECT CONCAT(t.fname, ' ', t.lname) 
     FROM loan_applications l 
     LEFT JOIN team_members t ON l.staff_registrar_id = t.id 
     WHERE l.client_id = p.client_id 
     LIMIT 1), 'Not Available') as staff_name
FROM payments p 
WHERE p.client_id = ? 
ORDER BY p.payment_date DESC";
$payment_stmt = mysqli_prepare($conn, $payment_sql);
if (!$payment_stmt) {
    die("Error preparing payment query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($payment_stmt, 'i', $client_id);
if (!mysqli_stmt_execute($payment_stmt)) {
    die("Error executing payment query: " . mysqli_stmt_error($payment_stmt));
}

$payment_result = mysqli_stmt_get_result($payment_stmt);
if (!$payment_result) {
    die("Error getting payment result: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        }
        
        body {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f7fa;
            min-height: 100vh;
            color: #334155;
            line-height: 1.5;
        }

        .page-header {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 10% 0%, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 60%);
            pointer-events: none;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 1rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .breadcrumb a {
            color: white;
            text-decoration: none;
        }

        .breadcrumb i {
            font-size: 12px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            padding: 1rem;
            border-radius: 12px;
            background: white;
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .info-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        .info-item.loan-amount {
            background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
            border-left: 3px solid #3b82f6;
        }

        .info-item.total-paid {
            background: linear-gradient(135deg, #dcfce7 0%, #f0fdf4 100%);
            border-left: 3px solid #22c55e;
        }

        .info-item.remaining-balance {
            background: linear-gradient(135deg, #fef3c7 0%, #fffbeb 100%);
            border-left: 3px solid #f59e0b;
        }

        .info-item.active-days {
            background: linear-gradient(135deg, #e0e7ff 0%, #eef2ff 100%);
            border-left: 3px solid #6366f1;
        }

        .info-item.remaining-days {
            background: linear-gradient(135deg, #fee2e2 0%, #fef2f2 100%);
            border-left: 3px solid #ef4444;
        }

        .progress-section {
            background: white;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .progress-title {
            font-size: 0.875rem;
            color: #64748b;
        }

        .progress-percentage {
            font-weight: 600;
            color: #1e293b;
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background-color: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .progress {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6 0%, #2563eb 100%);
            border-radius: 10px;
            transition: width 0.5s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        
        .progress::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0));
        }

        .payment-history {
            background: white;
            padding: 1rem;
            border-radius: 12px;
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .info-label {
            font-size: 0.8rem;
            color: #64748b;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.2;
        }

        .section-title {
            font-size: 1.25rem;
            color: #1e293b;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title i {
            color: #3b82f6;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            margin-top: 1rem;
        }

        th, td {
            padding: 0.8rem 1rem;
            text-align: left;
            font-size: 0.9rem;
        }

        th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 600;
            font-size: 0.875rem;
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            background-color: white;
            color: #334155;
            border: none;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }
        
        tr td:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }
        
        tr td:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        .date-cell {
            color: #64748b;
            font-weight: 500;
        }

        .amount-cell {
            font-weight: 600;
            color: #059669;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-weight: 500;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .back-button i {
            font-size: 1rem;
            transition: transform 0.3s ease;
        }

        .back-button:hover i {
            transform: translateX(-3px);
        }

        .btn-receipt {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.9rem;
            background-color: #eff6ff;
            color: #2563eb;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 5px rgba(37, 99, 235, 0.15);
        }

        .btn-receipt:hover {
            background-color: #2563eb;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.25);
        }
    </style>
</head>
<body>
    <div class="page-header">
        <div class="header-content">
            <div class="breadcrumb">
                <a href="payment_schedule1.php" class="back-button"><i class="fas fa-chevron-left"></i> Back to Payment History Overview</a>
                <i class="fas fa-chevron-right"></i>
                <span>Payment History</span>
            </div>
            <h1>Payment History</h1>
        </div>
    </div>

    <div class="container">
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Client Name</span>
                <span class="info-value"><?php echo htmlspecialchars($client_info['fname'] . ' ' . $client_info['surname']); ?></span>
            </div>
            <div class="info-item loan-amount">
                <span class="info-label">Loan Amount</span>
                <span class="info-value">TSH <?php echo number_format($client_info['loan_amount'], 2); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Daily Payment</span>
                <span class="info-value">TSH <?php echo number_format($client_info['daily_payment'], 2); ?></span>
            </div>
            <div class="info-item repayment-period">
                <span class="info-label">Repayment Period</span>
                <span class="info-value"><?php echo $client_info['repayment_period']; ?> Days</span>
            </div>
            <div class="info-item total-paid">
                <span class="info-label">Total Paid</span>
                <span class="info-value">TSH <?php echo number_format($client_info['total_paid'], 2); ?></span>
            </div>
            <div class="info-item remaining-balance">
                <span class="info-label">Remaining Balance</span>
                <span class="info-value">TSH <?php echo number_format($client_info['total_repayment'] - $client_info['total_paid'], 2); ?></span>
            </div>
            <?php
            // Count days paid
            $days_paid_query = "SELECT COUNT(DISTINCT DATE(payment_date)) as days_paid FROM payments WHERE client_id = ?";
            $days_stmt = mysqli_prepare($conn, $days_paid_query);
            mysqli_stmt_bind_param($days_stmt, 'i', $client_id);
            mysqli_stmt_execute($days_stmt);
            $days_result = mysqli_stmt_get_result($days_stmt);
            $days_data = mysqli_fetch_assoc($days_result);
            $remaining_days = max(0, $client_info['repayment_period'] - $days_data['days_paid']);
            ?>
            <div class="info-item active-days">
                <span class="info-label">Active Days</span>
                <span class="info-value"><?php echo $days_data['days_paid']; ?> Days</span>
            </div>
            <div class="info-item remaining-days">
                <span class="info-label">Remaining Days</span>
                <span class="info-value"><?php echo $remaining_days; ?> Days</span>
            </div>
        </div>
        
        <div class="progress-section">
            <div class="progress-header">
                <span class="progress-title">Repayment Progress</span>
                <span class="progress-percentage">
                    <?php echo number_format(min(100, ($client_info['total_paid'] / $client_info['total_repayment']) * 100), 1); ?>%
                </span>
            </div>
            <div class="progress-bar">
                <div class="progress" style="width: <?php echo min(100, ($client_info['total_paid'] / $client_info['total_repayment']) * 100); ?>%"></div>
            </div>
        </div>
        
        <div class="payment-history">
            <h2 class="section-title">
                <i class="fas fa-history"></i>
                Transaction History
            </h2>
            
            <?php if (mysqli_num_rows($payment_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Transaction Date</th>
                            <th>Amount Paid</th>
                            <th>Receipt Number</th>
                            <th>Staff Member</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($payment = mysqli_fetch_assoc($payment_result)): ?>
                            <tr>
                                <td class="date-cell"><?php echo date('d M Y, h:i A', strtotime($payment['payment_date'])); ?></td>
                                <td class="amount-cell">TSH <?php echo number_format($payment['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($payment['receipt_number'] ?? 'N/A'); ?></td>
                                <td class="staff-cell"><?php echo htmlspecialchars($payment['staff_name']); ?></td>
                                <td>
                                    <a href="generate_receipt.php?payment_id=<?php echo $payment['id']; ?>" target="_blank" class="btn-receipt">
                                        <i class="fas fa-print"></i> Print Receipt
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No payment history found for this client.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
