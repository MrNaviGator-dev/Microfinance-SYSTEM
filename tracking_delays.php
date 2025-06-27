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

// Kuchukua wateja wote wenye malipo yaliyochelewa
// 1. Tunapata idadi ya siku tangu mkopo ulipotolewa (DATEDIFF)
// 2. Tunahesabu kiasi kinachotakiwa kulipwa mpaka leo (siku * malipo_ya_kila_siku)
// 3. Tunaangalia kiasi kilicholipwa mpaka sasa
// 4. Tukipata tofauti kati ya kinachotakiwa na kilicholipwa
// New, corrected query to find clients with delayed payments.
// This query correctly calculates overdue amounts only within the loan's repayment period
// and strictly excludes clients who have already paid their loan in full.
$query = "SELECT
    c.Id,
    c.fname,
    c.surname,
    c.phoneNumber,
    l.amount as loan_amount,
    l.total_repayment,
    l.daily_payment,
    l.repayment_period,
    l.application_date,
    COALESCE(p.total_paid, 0) as total_paid,
    -- Correctly calculate days passed within the loan term up to today
    GREATEST(0, DATEDIFF(
        LEAST(CURDATE(), DATE_ADD(DATE_ADD(l.application_date, INTERVAL 1 DAY), INTERVAL l.repayment_period - 1 DAY)),
        DATE_ADD(l.application_date, INTERVAL 1 DAY)
    ) + 1) as days_for_calculation,
    -- Get the last payment date
    (SELECT payment_date FROM payments WHERE client_id = c.Id ORDER BY payment_date DESC LIMIT 1) as last_payment_date
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
LEFT JOIN (
    SELECT client_id, SUM(amount) as total_paid
    FROM payments
    GROUP BY client_id
) p ON c.Id = p.client_id
WHERE
    l.status = 'approved'
    -- CRITICAL: Exclude clients who have already fully paid their loan.
    AND l.total_repayment > COALESCE(p.total_paid, 0)
";

$result = mysqli_query($conn, $query);
$delayed_payments = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // This logic is borrowed from penalties.php for accuracy
        // Total amount that should have been paid up to today, within the loan term.
        $total_due_to_date = $row['days_for_calculation'] * $row['daily_payment'];

        // The actual remaining debt on the entire loan.
        $remaining_debt = max(0, $row['total_repayment'] - $row['total_paid']);

        // Calculate the overdue amount based on what's due to date vs what's paid.
        $overdue_amount_calculated = max(0, $total_due_to_date - $row['total_paid']);

        // The final overdue amount cannot exceed the total remaining debt.
        $amount_overdue = min($overdue_amount_calculated, $remaining_debt);

        // Only consider clients with a meaningful overdue amount
        if ($amount_overdue > 0.01) { // Using a small epsilon for float comparison
            $row['amount_overdue'] = $amount_overdue;
            // Calculate how many full daily payments are missing
            $row['days_overdue'] = ($row['daily_payment'] > 0) ? floor($amount_overdue / $row['daily_payment']) : 0;

            // Only add them to the list if they have missed at least one full day's payment
            if ($row['days_overdue'] >= 1) {
                $delayed_payments[] = $row;
            }
        }
    }
}

// Sort the results by the amount overdue in descending order
usort($delayed_payments, function($a, $b) {
    return $b['amount_overdue'] <=> $a['amount_overdue'];
});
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
            background-color: #f0f5ff;
            color: #4a5568;
            min-height: 100vh;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);
            color: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text {
            font-size: 1.75rem;
            font-weight: 600;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.15);
            border: none;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            border-left: 5px solid transparent;
            transition: all 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .summary-card .icon {
            font-size: 2rem;
            padding: 1rem;
            border-radius: 50%;
            color: white;
        }

        .card-clients .icon { background-color: #ef4444; }
        .card-amount .icon { background-color: #f97316; }
        .card-days .icon { background-color: #84cc16; }

        .summary-card .info h3 {
            font-size: 0.9rem;
            color: #64748b;
            font-weight: 500;
            text-transform: uppercase;
            margin-bottom: 0.25rem;
        }

        .summary-card .info p {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e293b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        th, td {
            padding: 1rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background-color: #f9fafb;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
            font-weight: 600;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover {
            background-color: #f9fafb;
        }

        .amount {
            font-weight: 600;
            color: #1e293b;
        }

        .status-badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 600;
            background-color: #fee2e2;
            color: #b91c1c;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border: 1px solid transparent;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .action-button.alert {
            background-color: #fef2f2;
            color: #ef4444;
            border-color: #fecaca;
        }

        .action-button.alert:hover {
            background-color: #fee2e2;
            border-color: #fca5a5;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            .summary-cards {
                grid-template-columns: 1fr;
            }
        }
        .fa-spin {
            animation: fa-spin 1s infinite linear;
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
                <a href="main_dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>

        <div class="summary-cards">
            <div class="summary-card card-clients">
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="info">
                    <h3>Total Delayed Payments</h3>
                    <p><?php echo count($delayed_payments); ?> clients</p>
                </div>
            </div>
            <div class="summary-card card-amount">
                <div class="icon">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div class="info">
                    <h3>Total Amount Overdue</h3>
                    <p>TSH <?php echo number_format(array_sum(array_column($delayed_payments, 'amount_overdue')), 2); ?></p>
                </div>
            </div>
            <div class="summary-card card-days">
                <div class="icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="info">
                    <h3>Average Days Delayed</h3>
                    <p><?php 
                        $total_days = array_sum(array_column($delayed_payments, 'days_overdue'));
                        echo count($delayed_payments) > 0 ? round($total_days / count($delayed_payments)) : 0;
                    ?> days</p>
                </div>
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
                                <button class="action-button alert send-sms-btn" data-client-id="<?php echo $client['Id']; ?>" data-days="<?php echo $client['days_overdue']; ?>" data-amount="<?php echo $client['amount_overdue']; ?>">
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
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sendSmsButtons = document.querySelectorAll('.send-sms-btn');

    sendSmsButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();

            const clientId = this.dataset.clientId;
            const days = this.dataset.days;
            const amount = this.dataset.amount;
            const originalButtonContent = this.innerHTML;
            const buttonElement = this;

            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            buttonElement.disabled = true;

            const url = `send_sms_alert.php?client_id=${clientId}&days=${days}&amount=${amount}`;

            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => { throw new Error('Network response was not ok: ' + text) });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        buttonElement.innerHTML = '<i class="fas fa-check"></i> Sent!';
                        buttonElement.classList.remove('alert');
                        buttonElement.style.backgroundColor = '#28a745';
                    } else {
                        buttonElement.innerHTML = '<i class="fas fa-times"></i> Failed';
                        buttonElement.style.backgroundColor = '#c82333';
                        console.error('Failed to send SMS:', data.error || 'Unknown error');
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    buttonElement.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error';
                    buttonElement.style.backgroundColor = '#c82333';
                })
                .finally(() => {
                    setTimeout(() => {
                        buttonElement.innerHTML = originalButtonContent;
                        buttonElement.disabled = false;
                        buttonElement.style.backgroundColor = '';
                        if (!buttonElement.classList.contains('alert')) {
                           buttonElement.classList.add('alert');
                        }
                    }, 3000);
                });
        });
    });
});
</script>
</body>
</html>
