<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

if (empty($_SESSION['Admin'])) {
    header("Location: ../home_loan_dashboard.php");
    exit();
}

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

// Kuchukua wateja wote wenye malipo yaliyochelewa
// 1. Tunapata idadi ya siku tangu mkopo ulipotolewa (DATEDIFF)
// 2. Tunahesabu kiasi kinachotakiwa kulipwa mpaka leo (siku * malipo_ya_kila_siku)
// 3. Tunaangalia kiasi kilicholipwa mpaka sasa
// 4. Tukipata tofauti kati ya kinachotakiwa na kilicholipwa
$query = "SELECT 
    c.Id,
    c.fname,
    c.surname,
    c.phoneNumber,
    l.amount as loan_amount,
    l.daily_payment,
    l.application_date,
    DATE_ADD(l.application_date, INTERVAL 1 DAY) as payment_start_date,
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as total_paid,
    DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) as days_since_start,
    (DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) * l.daily_payment) - COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as amount_overdue,
    -- Tunaangalia malipo ya siku ya mwisho
    (SELECT payment_date 
     FROM payments 
     WHERE client_id = c.Id 
     ORDER BY payment_date DESC 
     LIMIT 1) as last_payment_date,
    -- Tunaangalia siku zilizopita tangu malipo ya mwisho
    DATEDIFF(CURDATE(), 
        COALESCE((SELECT payment_date 
                  FROM payments 
                  WHERE client_id = c.Id 
                  ORDER BY payment_date DESC 
                  LIMIT 1), 
        DATE_ADD(l.application_date, INTERVAL 1 DAY))
    ) as days_since_last_payment
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved'
-- Tunaonyesha tu wateja ambao:
-- 1. Wana deni (amount_overdue > 0)
-- 2. Hawajalipa kwa siku moja au zaidi
HAVING amount_overdue > 0 AND days_since_last_payment >= 1
-- Tupange kwa kuanza na wenye madeni makubwa
ORDER BY amount_overdue DESC";

$result = mysqli_query($conn, $query);
$delayed_payments = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['days_overdue'] = floor($row['amount_overdue'] / $row['daily_payment']);
    $delayed_payments[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Delays Tracking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Times New Roman', Times, serif;
        }
        
        body {
            background-color: #f8fafc;
            min-height: 100vh;
            font-family: 'Times New Roman', Times, serif;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text {
            font-size: 1.5rem;
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.2s;
            font-family: 'Times New Roman', Times, serif;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .summary-card h3 {
            color: #64748b;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .summary-card p {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            font-family: 'Times New Roman', Times, serif;
        }

        .summary-card.warning {
            border-left: 4px solid #dc2626;
        }

        table {
            width: 100%;
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-collapse: collapse;
            margin-top: 2rem;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 900;
            font-size: 0.875rem;
            font-family: 'Times New Roman', Times, serif;
            letter-spacing: 0.5px;
        }

        td {
            color: #1e293b;
            font-family: 'Times New Roman', Times, serif;
        }

        .amount {
            font-family: 'Times New Roman', monospace;
            font-weight: 700;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
            background-color: #fee2e2;
            color: #dc2626;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .action-button:hover {
            background: #1d4ed8;
        }

        .action-button.alert {
            background: #dc2626;
        }

        .action-button.alert:hover {
            background: #991b1b;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .summary-cards {
                grid-template-columns: 1fr;
            }

            th, td {
                padding: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="header-content">
                <div>
                    <div class="welcome-text">Payment Delays Tracking</div>
                </div>
                <a href="admin_home_dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <div class="summary-cards">
            <div class="summary-card warning">
                <h3>Total Delayed Payments</h3>
                <p><?php echo count($delayed_payments); ?> clients</p>
            </div>
            <div class="summary-card warning">
                <h3>Total Amount Overdue</h3>
                <p>TSH <?php echo number_format(array_sum(array_column($delayed_payments, 'amount_overdue')), 2); ?></p>
            </div>
            <div class="summary-card">
                <h3>Average Days Delayed</h3>
                <p><?php 
                    $total_days = array_sum(array_column($delayed_payments, 'days_overdue'));
                    echo count($delayed_payments) > 0 ? round($total_days / count($delayed_payments)) : 0;
                ?> days</p>
            </div>
        </div>

        <?php if (!empty($delayed_payments)): ?>
        <table>
            <thead>
                <tr>
                    <th>Client Name</th>
                    <th>Phone Number</th>
                    <th>Loan Amount</th>
                    <th>Amount Paid</th>
                    <th>Amount Overdue</th>
                    <th>Days Overdue</th>
                    <th>Last Payment</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($delayed_payments as $client): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?></td>
                        <td><?php echo htmlspecialchars($client['phoneNumber']); ?></td>
                        <td class="amount">TSH <?php echo number_format($client['loan_amount'], 2); ?></td>
                        <td class="amount">TSH <?php echo number_format($client['total_paid'], 2); ?></td>
                        <td class="amount">TSH <?php echo number_format($client['amount_overdue'], 2); ?></td>
                        <td>
                            <span class="status-badge">
                                <?php echo $client['days_overdue']; ?> days
                            </span>
                        </td>
                        <td>
                            <?php 
                            echo $client['last_payment_date'] 
                                ? date('d M Y', strtotime($client['last_payment_date']))
                                : 'No payments';
                            ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="tracking_history.php?client_id=<?php echo $client['Id']; ?>" class="action-button">
                                    <i class="fas fa-history"></i>
                                    View History
                                </a>
                                <a href="send_sms_alert.php?client_id=<?php echo $client['Id']; ?>&days=<?php echo $client['days_overdue']; ?>&amount=<?php echo $client['amount_overdue']; ?>" class="action-button alert">
                                    <i class="fas fa-sms"></i>
                                    Send SMS
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <div style="text-align: center; margin-top: 2rem; color: #64748b;">
                <i class="fas fa-check-circle" style="font-size: 3rem; color: #16a34a;"></i>
                <p style="margin-top: 1rem; font-size: 1.25rem;">No delayed payments found!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
