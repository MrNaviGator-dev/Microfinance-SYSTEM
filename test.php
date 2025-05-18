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
    COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as total_paid
FROM clients1 c
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE c.Id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $client_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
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
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .back-button {
            display: inline-block;
            padding: 8px 15px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .back-button:hover {
            background-color: #5a6268;
            color: white;
        }
        
        .client-info {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .client-info h2 {
            color: #333;
            margin-bottom: 15px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            padding: 10px;
            background: white;
            border-radius: 4px;
            border: 1px solid #dee2e6;
        }
        
        .info-item .label {
            color: #666;
            font-size: 0.9em;
            margin-bottom: 5px;
        }
        
        .info-item .value {
            color: #333;
            font-size: 1.1em;
            font-weight: bold;
        }
        
        .payments-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .payments-table th,
        .payments-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #dee2e6;
        }
        
        .payments-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        
        .payments-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .amount {
            font-family: monospace;
            text-align: right;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background-color: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 10px;
        }
        
        .progress {
            height: 100%;
            background-color: #28a745;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="payment_schedule.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Back to Payment Schedule
        </a>
        
        <?php if ($client_info): ?>
            <div class="client-info">
                <h2><?php echo htmlspecialchars($client_info['fname'] . ' ' . $client_info['surname']); ?>'s Loan Details</h2>
                
         <div class="info-grid">
    <div class="info-item">
        <div class="label">Loan Amount</div>
        <div class="value">TSH <?php echo number_format($client_info['loan_amount'], 2); ?></div>
    </div>

    <div class="info-item">
        <div class="label">Total Repayment (with interest)</div>
        <div class="value">TSH <?php echo number_format($client_info['total_repayment'], 2); ?></div>
    </div>

    <div class="info-item">
        <div class="label">Daily Payment</div>
        <div class="value">TSH <?php echo number_format($client_info['daily_payment'], 2); ?></div>
    </div>

    <div class="info-item">
        <div class="label">Repayment Period</div>
        <div class="value"><?php echo number_format($client_info['repayment_period']); ?> Days</div>
    </div>

    <div class="info-item">
        <div class="label">Total Paid</div>
        <div class="value">TSH <?php echo number_format($client_info['total_paid'], 2); ?></div>
    </div>

    <div class="info-item">
        <div class="label">Remaining Balance</div>
        <div class="value">TSH <?php echo number_format($client_info['total_repayment'] - $client_info['total_paid'], 2); ?></div>
    </div>
</div>
                
                <div class="progress-bar">
                    <div class="progress" style="width: <?php echo min(100, ($client_info['total_paid'] / $client_info['total_repayment']) * 100); ?>%"></div>
                </div>
            </div>
            
            <h3>Payment History</h3>
            <table class="payments-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Received By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($payment = mysqli_fetch_assoc($payments_result)): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?></td>
                            <td class="amount">TSH <?php echo number_format($payment['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($payment['staff_fname'] . ' ' . $payment['staff_lname']); ?></td>
                            <td>
                                <a href="print_receipt.php?payment_id=<?php echo $payment['id']; ?>" target="_blank" class="print-receipt-btn">
                                    <i class="fas fa-print"></i> Print Receipt
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Client not found.</p>
        <?php endif; ?>
    </div>
</body>
</html>




payment schudule
<?php
session_start();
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

// Handle Search
$searchResults = [];
if (isset($_POST['search'])) {
    $search = mysqli_real_escape_string($conn, $_POST['search']);
    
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
        COALESCE((SELECT SUM(amount) FROM payments WHERE client_id = c.Id), 0) as amount_paid
    FROM clients1 c
    INNER JOIN loan_applications l ON c.Id = l.client_id
    WHERE (c.fname LIKE ? OR c.surname LIKE ?)
    GROUP BY c.Id, c.fname, c.surname, c.phoneNumber, l.client_id, l.amount, l.repayment_period, l.total_repayment, l.daily_payment";
    
    if ($stmt = mysqli_prepare($conn, $query)) {
        $searchParam = "%$search%";
        mysqli_stmt_bind_param($stmt, 'ss', $searchParam, $searchParam);
        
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

// Handle Payment
if (isset($_POST['make_payment'])) {
    $client_id = intval($_POST['client_id']); // Convert to integer since it's an ID
    $amount = floatval($_POST['amount']); // Convert to float since it's a money value
    $payment_date = date('Y-m-d');
    
    mysqli_begin_transaction($conn);
    
    try {
        // Insert payment record
        $insert_query = "INSERT INTO payments (client_id, amount, payment_date) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insert_query);
        
        if (!$stmt) {
            throw new Exception("Error preparing payment insert: " . mysqli_error($conn));
        }
        
        mysqli_stmt_bind_param($stmt, 'ids', $client_id, $amount, $payment_date);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error inserting payment: " . mysqli_stmt_error($stmt));
        }
        
        $payment_id = mysqli_insert_id($conn);
        
        if (!$payment_id) {
            throw new Exception("Error getting payment ID");
        }
        
        mysqli_commit($conn);
        $success_message = "Payment processed successfully!";
        $_SESSION['last_payment_id'] = $payment_id; // This will be the 'id' from payments table
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_message = "Error processing payment: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Schedule</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #333;
            margin-bottom: 20px;
        }
        
        .search-section {
            margin-bottom: 20px;
        }
        
        .search-section input {
            padding: 8px;
            width: 300px;
            margin-right: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .search-section button {
            padding: 8px 15px;
            background-color: #1e90ff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .search-section button:hover {
            background-color: #187bcd;
        }
        
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .results-table th,
        .results-table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        
        .results-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        
        .results-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .pay-button {
            padding: 6px 12px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .pay-button:hover {
            background-color: #218838;
        }
        
        .history-button {
            display: inline-block;
            padding: 6px 12px;
            background-color: #17a2b8;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-left: 5px;
        }
        
        .history-button:hover {
            background-color: #138496;
            color: white;
        }
        
        .action-buttons {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .print-receipt-btn {
            display: inline-block;
            margin-left: 10px;
            padding: 5px 10px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        
        .print-receipt-btn:hover {
            background-color: #218838;
            color: white;
        }
        
        .back-button {
            display: inline-block;
            padding: 8px 15px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .back-button:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="main_dashboard.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        
        <h1>Payment Schedule</h1>
        
        <?php if (isset($success_message)): ?>
            <div class="message success">
                <?php echo $success_message; ?>
                <?php if (isset($_SESSION['last_payment_id'])): ?>
                    <a href="print_receipt.php?payment_id=<?php echo $_SESSION['last_payment_id']; ?>" target="_blank" class="print-receipt-btn">
                        <i class="fas fa-print"></i> Print Receipt
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="search-section">
            <form method="POST" action="">
                <input type="text" name="search" placeholder="Search client by name..." value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                <button type="submit">Search</button>
            </form>
        </div>
        
        <?php if (!empty($searchResults)): ?>
            <table class="results-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone Number</th>
                        <th>Loan Amount</th>
                        <th>Repayment Period</th>
                        <th>Total Repayment</th>
                        <th>Daily Payment</th>
                        <th>Amount Paid</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($searchResults as $client): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?></td>
                            <td><?php echo htmlspecialchars($client['phoneNumber']); ?></td>
                            <td><?php echo number_format($client['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($client['repayment_period']); ?></td>
                            <td><?php echo number_format($client['total_repayment'], 2); ?></td>
                            <td><?php echo number_format($client['daily_payment'], 2); ?></td>
                            <td><?php echo number_format($client['amount_paid'] ?? 0, 2); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirmPayment(<?php echo htmlspecialchars($client['daily_payment']); ?>)">
                                        <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($client['Id']); ?>">
                                        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($client['daily_payment']); ?>">
                                        <button type="submit" name="make_payment" class="pay-button">Pay</button>
                                    </form>
                                    <a href="payment_history.php?client_id=<?php echo htmlspecialchars($client['Id']); ?>" class="history-button">
                                        <i class="fas fa-history"></i> History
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
        function confirmPayment(amount) {
            return confirm('You are paying TSH ' + amount.toLocaleString() + ' according to the daily payment schedule.\n\nIs this OK?');
        }
    </script>
</body>
</html>