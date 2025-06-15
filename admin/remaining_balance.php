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
    l.total_repayment - COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as remaining_balance,
    (SELECT MAX(payment_date) FROM payments WHERE client_id = c.Id) as last_payment_date,
    DATEDIFF(CURDATE(), l.application_date) as days_since_start
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE l.status = 'approved'
HAVING remaining_balance > 0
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
    <title>Remaining Balance</title>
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
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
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
            border: 1px solid rgba(255, 255, 255, 0.2);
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
            border-left: 3px solid #1e3a8a;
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

        .progress-container {
            margin-top: 0.5rem;
            background: #e2e8f0;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: #1e3a8a;
            border-radius: 4px;
            transition: width 0.3s ease;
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
            color: #1e293b;
        }

        .download-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #1e3a8a;
            border: none;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
        }

        .download-btn:hover {
            background: #1e40af;
            transform: translateY(-1px);
        }

        .progress-cell {
            width: 200px;
        }

        .progress-bar-small {
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #1e3a8a;
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #0ea5e9;
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .action-button:hover {
            background: #0369a1;
        }

        .dropdown-content a:hover {
            background: #f1f5f9;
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

            .progress-cell {
                width: 150px;
            }
        }
    </style>
    <script>
        function toggleDropdown(clientId) {
            const dropdown = document.getElementById(`dropdown-${clientId}`);
            const allDropdowns = document.querySelectorAll('.dropdown-content');
            
            // Close all other dropdowns
            allDropdowns.forEach(d => {
                if (d.id !== `dropdown-${clientId}`) {
                    d.style.display = 'none';
                }
            });
            
            // Toggle current dropdown
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown-content').forEach(d => {
                    d.style.display = 'none';
                });
            }
        });
    </script>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="header-content">
                <div>
                    <div class="welcome-text">Remaining Balance</div>
                </div>
                <a href="admin_home_dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h3>Total Active Loans</h3>
                <p><?php echo count($balances); ?> clients</p>
            </div>
            <div class="summary-card">
                <h3>Total Loan Amount</h3>
                <p>TSH <?php echo number_format($total_loan_amount, 2); ?></p>
            </div>
            <div class="summary-card">
                <h3>Total Amount Paid</h3>
                <p>TSH <?php echo number_format($total_paid, 2); ?></p>
                <div class="progress-container">
                    <div class="progress-bar" style="width: <?php echo $overall_progress; ?>%"></div>
                </div>
            </div>
            <div class="summary-card">
                <h3>Total Remaining Balance</h3>
                <p>TSH <?php echo number_format($total_remaining, 2); ?></p>
            </div>
        </div>

        <?php if (!empty($balances)): ?>
        <table>
            <thead>
                <tr>
                    <th>Client Name</th>
                    <th>Phone Number</th>
                    <th>Loan Amount</th>
                    <th>Amount Paid</th>
                    <th>Remaining Balance</th>
                    <th>Progress</th>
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
                            <?php echo round($client['progress_percentage']); ?>%
                        </td>
                        <td>
                            <?php 
                            echo $client['last_payment_date'] 
                                ? date('d M Y', strtotime($client['last_payment_date']))
                                : 'No payments';
                            ?>
                        </td>
                        <td>
                            <div class="dropdown" style="position: relative; display: inline-block;">
                                <button class="action-button" onclick="toggleDropdown(<?php echo $client['Id']; ?>)" style="background: #1e3a8a; color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 500;">
                                    <i class="fas fa-download" style="color: white;"></i>
                                    Download Payments
                                    <i class="fas fa-caret-down" style="margin-left: 5px; color: white;"></i>
                                </button>
                                <div id="dropdown-<?php echo $client['Id']; ?>" class="dropdown-content" style="display: none; position: absolute; background: white; min-width: 160px; box-shadow: 0 2px 5px rgba(0,0,0,0.2); border-radius: 4px; z-index: 1;">
                                    <a href="download_payments.php?client_id=<?php echo $client['Id']; ?>&format=excel" style="display: block; padding: 8px 16px; text-decoration: none; color: #1e293b; transition: background 0.2s;">
                                        <i class="fas fa-file-excel" style="color: #059669; margin-right: 8px;"></i> Excel
                                    </a>
                                    <a href="download_payments.php?client_id=<?php echo $client['Id']; ?>&format=pdf" style="display: block; padding: 8px 16px; text-decoration: none; color: #1e293b; border-top: 1px solid #e2e8f0; transition: background 0.2s;">
                                        <i class="fas fa-file-pdf" style="color: #dc2626; margin-right: 8px;"></i> PDF
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <div style="text-align: center; margin-top: 2rem; color: #64748b;">
                <i class="fas fa-check-circle" style="font-size: 3rem; color: #16a34a;"></i>
                <p style="margin-top: 1rem; font-size: 1.25rem;">No active loans found!</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
