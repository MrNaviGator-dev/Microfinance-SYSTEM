<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

if (empty($_SESSION['Admin'])) {
    header("Location: ../home_loan_dashboard.php");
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

// Fetch all loans and their balances
$query = "SELECT 
    c.Id,
    c.fname,
    c.surname,
    c.phoneNumber,
    l.amount as loan_amount,
    l.total_repayment,
    l.daily_payment,
    l.application_date,
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as total_paid,
    GREATEST(0, l.total_repayment - COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0)) as remaining_balance,
    (SELECT MAX(payment_date) FROM payments WHERE client_id = c.Id) as last_payment_date,
    DATEDIFF(CURDATE(), l.application_date) as days_since_start
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved'

ORDER BY remaining_balance DESC";

$result = mysqli_query($conn, $query);
$balances = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['progress_percentage'] = ($row['total_paid'] / $row['total_repayment']) * 100;
    $balances[] = $row;
}

// Calculate summary statistics
$total_remaining = array_sum(array_column($balances, 'remaining_balance'));
$total_loan_amount = array_sum(array_column($balances, 'loan_amount'));
$total_paid = array_sum(array_column($balances, 'total_paid'));
$overall_progress = ($total_paid / ($total_paid + $total_remaining)) * 100;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Balances</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c5282; /* Deep Blue */
            --primary-hover: #1e3a8a; /* Darker Blue */
            --secondary-color: #f8fafc; /* Light Grey Background */
            --card-bg: #ffffff;
            --text-dark: #1a202c;
            --text-light: #4a5568;
            --border-color: #e2e8f0;
            --font-family: 'Times New Roman', Times, serif;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: var(--font-family);
        }

        body {
            background-color: var(--secondary-color);
            color: var(--text-dark);
            font-size: 16px;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .welcome-text {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background-color: var(--primary-color);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.2s ease;
        }

        .back-button:hover {
            background-color: var(--primary-hover);
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .summary-card .icon {
            font-size: 2rem;
            color: var(--primary-color);
            background-color: #edf2f7;
            padding: 0.75rem;
            border-radius: 50%;
        }

        .summary-card .info h3 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 0.25rem;
        }

        .summary-card .info p {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .progress-container {
            width: 100%;
            background-color: var(--border-color);
            border-radius: 8px;
            height: 8px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-bar {
            height: 100%;
            background: var(--primary-color);
            border-radius: 8px;
        }

        .table-container {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem 1.25rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background-color: #f7fafc;
        }

        .amount {
            font-weight: 600;
            text-align: right;
        }

        .progress-cell {
            width: 180px;
        }

        .progress-bar-small {
            width: 100%;
            height: 8px;
            background-color: var(--border-color);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary-color);
            border-radius: 4px;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.2rem;
            background-color: var(--primary-color);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.2s ease;
            white-space: nowrap;
        }

        .action-button:hover {
            background-color: var(--primary-hover);
        }

        .no-loans {
            text-align: center;
            padding: 4rem 2rem;
            background-color: var(--card-bg);
            border-radius: 12px;
        }

        .no-loans i {
            font-size: 3rem;
            color: #34d399; /* Green */
        }

        .no-loans p {
            margin-top: 1rem;
            font-size: 1.25rem;
            color: var(--text-light);
        }
    </style>

</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="welcome-text">Client Balances</div>
            <a href="admin_home_dashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <i class="fas fa-users icon"></i>
                <div class="info">
                    <h3>All Clients</h3>
                    <p><?php echo count($balances); ?></p>
                </div>
            </div>
            <div class="summary-card">
                <i class="fas fa-coins icon"></i>
                <div class="info">
                    <h3>Total Loan Amount</h3>
                    <p>TSH <?php echo number_format($total_loan_amount, 2); ?></p>
                </div>
            </div>
            <div class="summary-card">
                <i class="fas fa-hand-holding-usd icon"></i>
                <div class="info">
                    <h3>Total Paid</h3>
                    <p>TSH <?php echo number_format($total_paid, 2); ?></p>
                </div>
            </div>
            <div class="summary-card">
                <i class="fas fa-balance-scale-right icon"></i>
                <div class="info">
                    <h3>Total Remaining</h3>
                    <p>TSH <?php echo number_format($total_remaining, 2); ?></p>
                </div>
            </div>
        </div>

        <div class="table-container">
            <?php if (!empty($balances)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Client Name</th>
                        <th>Phone</th>
                        <th class="amount">Loan Amount</th>
                        <th class="amount">Paid</th>
                        <th class="amount">Remaining</th>
                        <th class="progress-cell">Progress</th>
                        <th>Last Payment</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($balances as $client): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?></td>
                            <td><?php echo htmlspecialchars($client['phoneNumber']); ?></td>
                            <td class="amount">TSH <?php echo number_format($client['loan_amount'], 2); ?></td>
                            <td class="amount">TSH <?php echo number_format($client['total_paid'], 2); ?></td>
                            <td class="amount">TSH <?php echo number_format($client['remaining_balance'], 2); ?></td>
                            <td class="progress-cell">
                                <div class="progress-bar-small">
                                    <div class="progress-fill" style="width: <?php echo $client['progress_percentage']; ?>%"></div>
                                </div>
                            </td>
                            <td>
                                <?php 
                                echo $client['last_payment_date'] 
                                    ? date('d M Y', strtotime($client['last_payment_date']))
                                    : 'No payments';
                                ?>
                            </td>
                            <td>
                                <a href="download_payments.php?client_id=<?php echo $client['Id']; ?>&format=pdf" class="action-button">
                                    <i class="fas fa-file-pdf"></i>
                                    <span>Download</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="no-loans">
                    <i class="fas fa-check-circle"></i>
                    <p>No clients with approved loans found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
