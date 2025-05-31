<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

if (empty($_SESSION['Admin'])) {
    header("Location: home_loan_dashboard.php");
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
            DATE_ADD(l.application_date, INTERVAL 1 DAY) as payment_start_date,
            COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as amount_paid,
            EXISTS(SELECT 1 FROM payments WHERE client_id = c.Id AND DATE(payment_date) = DATE(?)) as paid_today,
            DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) as days_since_start,
            (SELECT COUNT(*) FROM payments WHERE client_id = c.Id) as total_payments,
            DATEDIFF(CURDATE(), DATE_ADD(l.application_date, INTERVAL 1 DAY)) - (SELECT COUNT(*) FROM payments WHERE client_id = c.Id) as pending_days
        FROM clients1 c
        INNER JOIN loan_applications l ON c.Id = l.client_id
        WHERE (c.fname LIKE ? OR c.surname LIKE ?) AND l.status = 'approved'
        GROUP BY c.Id, c.fname, c.surname, c.phoneNumber, l.client_id, l.amount, l.repayment_period, l.total_repayment, l.daily_payment, l.application_date, l.status";
        
        if ($stmt = mysqli_prepare($conn, $query)) {
            $searchParam = "%$search%";
            mysqli_stmt_bind_param($stmt, 'sss', $today, $searchParam, $searchParam);
            
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($result)) {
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

// Payment processing functionality has been removed - admins can only view payment history
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History Overview</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f6f8fc 0%, #f0f4f8 100%);
            color: #1a1a1a;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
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
        
        .results-section {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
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
            padding: 0.875rem 1.5rem;
            background: #1d4ed8;
            color: white;
            border: 1px solid #1e40af;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
        }

        .search-button i {
            font-size: 0.875rem;
        }

        .search-button:hover {
            background: #1e40af;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(29, 78, 216, 0.2);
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
            min-width: 1100px;
            border-collapse: separate;
            border-spacing: 0 0.75rem;
            margin: 0;
            padding: 0;
            table-layout: fixed;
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

        td, th {
            padding: 1rem;
            text-align: left;
            white-space: nowrap;
        }

        td {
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

        td:nth-child(1) { width: 150px; }  /* Name */
        td:nth-child(2) { width: 120px; }  /* Phone */
        td:nth-child(3) { width: 130px; }  /* Amount */
        td:nth-child(4) { width: 130px; }  /* Total */
        td:nth-child(5) { width: 130px; }  /* Paid */
        td:nth-child(6) { width: 130px; }  /* Remaining */
        td:nth-child(7) { width: 120px; }  /* Daily */
        td:nth-child(8) { width: 120px; }  /* Status */
        td:nth-child(9) { width: 120px; }  /* Actions */

        td.amount, td.total, td.daily {
            text-align: right;
        }
        
        /* Money formatting for all currency cells to prevent wrapping */
        td:nth-child(3), td:nth-child(4), td:nth-child(5), td:nth-child(6), td:nth-child(7) {
            text-align: right;
            font-variant-numeric: tabular-nums;
            font-family: monospace;
            font-size: 0.9rem;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div class="header-content">
                <div>
                    <div class="welcome-text">Payment History Overview</div>
                    <div class="date-text">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo date('l, d M Y'); ?>
                    </div>
                </div>
                <div class="header-buttons">
                 
                    <a href="admin_home_dashboard.php" class="dashboard-button">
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
            <div class="results-section">
                <table>
                    <thead>
                        <tr>
                            <th>Client Name</th>
                            <th>Phone Number</th>
                            <th>Loan Amount</th>
                            <th>Total Repayment</th>
                            <th>Amount Paid</th>
                            <th>Remaining</th>
                            <th>Daily Payment</th>
                            <th>Status</th>
                            <th>View Details</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($searchResults as $client): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?></td>
                            <td><?php echo htmlspecialchars($client['phoneNumber']); ?></td>
                            <td class="amount">TSH <?php echo number_format($client['amount'], 0); ?></td>
                            <td class="total">TSH <?php echo number_format($client['total_repayment'], 0); ?></td>
                            <td>TSH <?php echo number_format($client['amount_paid'], 0); ?></td>
                            <td>TSH <?php echo number_format($client['total_repayment'] - $client['amount_paid'], 0); ?></td>
                            <td class="daily">TSH <?php echo number_format($client['daily_payment'], 0); ?></td>
                            <td>
                                <?php if ($client['amount_paid'] >= $client['total_repayment']): ?>
                                    <span class="status-badge status-paid">Fully Paid</span>
                                <?php elseif ($client['paid_today']): ?>
                                    <span class="status-badge status-paid">Paid Today</span>
                                <?php else: ?>
                                    <span class="status-badge status-pending"><?php echo $client['pending_days']; ?> Days Due</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="payment_history_new.php?client_id=<?php echo $client['Id']; ?>" class="history-button">
                                        <i class="fas fa-history"></i>
                                        View History
                                    </a>
                                </div>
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

        // Payment functionality has been removed - admin view only
    </script>
</body>
</html>