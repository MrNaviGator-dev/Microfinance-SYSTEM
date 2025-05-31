<?php
session_start();
require_once 'connect.php';

if (empty($_SESSION['worker'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

// Fetch client and loan details
$query = "SELECT 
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

$stmt = mysqli_prepare($conn, $query);
if ($stmt === false) {
    die('Error preparing statement: ' . mysqli_error($conn));
}

if (!mysqli_stmt_bind_param($stmt, 'i', $client_id)) {
    die('Error binding parameters: ' . mysqli_stmt_error($stmt));
}

if (!mysqli_stmt_execute($stmt)) {
    die('Error executing statement: ' . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);
if ($result === false) {
    die('Error getting result: ' . mysqli_stmt_error($stmt));
}

$client_info = mysqli_fetch_assoc($result);

// Fetch payment history
$payments_query = "SELECT 
    p.id,
    p.amount,
    p.payment_date,
    t.fname as staff_fname,
    t.lname as staff_lname
FROM payments p
INNER JOIN team_members t ON t.id = ?
WHERE p.client_id = ?
ORDER BY p.payment_date DESC";

$stmt = mysqli_prepare($conn, $payments_query);
mysqli_stmt_bind_param($stmt, 'si', $_SESSION['worker'], $client_id);
mysqli_stmt_execute($stmt);
$payments_result = mysqli_stmt_get_result($stmt);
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
            gap: 0.5rem;
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            background: white;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #3b82f6;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }

        .info-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
        }

        .info-item.loan-amount {
            background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
            border-left: 3px solid #2563eb;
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
            background: linear-gradient(135deg, #fef9c3 0%, #fefce8 100%);
            border-left: 3px solid #ca8a04;
        }

        .info-item.repayment-period {
            background: linear-gradient(135deg, #f3e8ff 0%, #faf5ff 100%);
            border-color: #e9d5ff;
        }

        .info-item.registration-date {
            background: linear-gradient(135deg, #fee2e2 0%, #fff1f2 100%);
            border-color: #fecaca;
        }

        .progress-section {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            border: 1px solid #e2e8f0;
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
            font-weight: 500;
        }

        .progress-percentage {
            font-size: 1rem;
            color: #2563eb;
            font-weight: 600;
        }

        .progress-bar {
            height: 10px;
            background-color: #e2e8f0;
            border-radius: 10px;
            margin-top: 0.5rem;
            overflow: hidden;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.08);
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
            background: linear-gradient(
                -45deg,
                rgba(255, 255, 255, 0.2) 25%,
                transparent 25%,
                transparent 50%,
                rgba(255, 255, 255, 0.2) 50%,
                rgba(255, 255, 255, 0.2) 75%,
                transparent 75%
            );
            background-size: 15px 15px;
            animation: progressAnimation 1s linear infinite;
        }
        
        @keyframes progressAnimation {
            0% {
                background-position: 0 0;
            }
            100% {
                background-position: 15px 0;
            }
        }

        .info-label {
            font-size: 0.875rem;
            color: #64748b;
            font-weight: 500;
        }

        .info-value {
            font-size: 1.125rem;
            color: #1e293b;
            font-weight: 600;
        }

        .payment-history {
            margin-top: 2rem;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: #1e40af;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e5e7eb;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .section-title i {
            color: #3b82f6;
            font-size: 1.25rem;
            vertical-align: middle;
            background-color: #eff6ff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .table-responsive {
            overflow-x: auto;
            margin-top: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        }

        .transaction-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }

        .transaction-table th {
            padding: 0.8rem 1rem;
            text-align: left;
            font-size: 0.9rem;
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 600;
            font-size: 0.875rem;
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .transaction-table td {
            padding: 0.8rem 1rem;
            text-align: left;
            font-size: 0.9rem;
            border: none;
            background: white;
        }

        .transaction-table tbody tr {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .transaction-table tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
            background-color: #f8fafc;
        }

        .transaction-table td:first-child {
            border-radius: 8px 0 0 8px;
        }

        .transaction-table td:last-child {
            border-radius: 0 8px 8px 0;
        }

        .amount-cell {
            font-family: 'Segoe UI', monospace;
            font-weight: 500;
            color: #008000;
        }

        .date-cell {
            color: #64748b;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            background-color: rgba(255, 255, 255, 0.15);
            border-radius: 6px;
            transition: all 0.3s ease;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-weight: 500;
            color: white;
            text-decoration: none;
            font-size: 0.85rem;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .back-button i {
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            padding: 3px;
        }

        .btn-receipt {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background-color: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .btn-receipt:hover {
            background-color: #2563eb;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.25);
            border-color: #2563eb;
        }
        
        .btn-receipt:hover i {
            color: white;
        }
        
        .btn-receipt i {
            font-size: 0.9rem;
            color: #2563eb;
            transition: color 0.2s ease;
        }
    </style>
</head>
<body>
    <div class="page-header">
        <div class="header-content">
            <div class="breadcrumb">
                <a href="payment_schedule.php" class="back-button"><i class="fas fa-chevron-left"></i> Back to Payment Schedule</a>
                <i class="fas fa-chevron-right"></i>
                <span>Payment History</span>
            </div>
            <h1>Payment History</h1>
        </div>
    </div>

    <div class="container">
        <?php if ($client_info): ?>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Client Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($client_info['fname'] . ' ' . $client_info['surname']); ?></span>
                </div>
                <div class="info-item registration-date">
                    <span class="info-label">Registration Date</span>
                    <span class="info-value"><?php echo date('d M Y H:i', strtotime($client_info['registration_date'])); ?></span>
                </div>
                <div class="info-item loan-amount">
                    <span class="info-label">Loan Amount</span>
                    <span class="info-value">TSH <?php echo number_format($client_info['loan_amount'], 2); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Total Repayment</span>
                    <span class="info-value">TSH <?php echo number_format($client_info['total_repayment'], 2); ?></span>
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
                $days_paid_query = "SELECT COUNT(DISTINCT DATE(payment_date)) as days_paid FROM payments WHERE client_id = ?";
                $stmt = mysqli_prepare($conn, $days_paid_query);
                mysqli_stmt_bind_param($stmt, 'i', $client_info['Id']);
                mysqli_stmt_execute($stmt);
                $days_result = mysqli_stmt_get_result($stmt);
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
                <div class="table-responsive">
                    <table class="transaction-table">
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
                            <?php while ($payment = mysqli_fetch_assoc($payments_result)): ?>
                                <tr>
                                    <td class="date-cell"><?php echo date('d M Y, h:i A', strtotime($payment['payment_date'])); ?></td>
                                    <td class="amount-cell">TSH <?php echo number_format($payment['amount'], 2); ?></td>
                                    <td><?php echo !empty($payment['receipt_number']) ? $payment['receipt_number'] : 'RCP-' . date('Ymd', strtotime($payment['payment_date'])) . '-' . str_pad($payment['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($payment['staff_fname'] . ' ' . $payment['staff_lname']); ?></td>
                                    <td>
                                        <a href="generate_receipt.php?payment_id=<?php echo $payment['id']; ?>" target="_blank" class="btn-receipt">
                                            <i class="fas fa-print"></i> Print Receipt
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <p>Client not found.</p>
        <?php endif; ?>
    </div>
</body>
</html>


