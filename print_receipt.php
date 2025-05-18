<?php
session_start();
require_once 'connect.php';

if (empty($_SESSION['worker']) || !isset($_GET['payment_id'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}

$payment_id = mysqli_real_escape_string($conn, $_GET['payment_id']);

// Fetch payment details with client and loan information
try {
    // Check if payment exists first
    $check_query = "SELECT id FROM payments WHERE id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    
    if (!$check_stmt) {
        throw new Exception("Error preparing check query: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($check_stmt, 'i', $payment_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) === 0) {
        die("Receipt not found - Invalid payment ID");
    }
    
    // Now fetch the full receipt details
    $main_query = "SELECT 
        p.id as payment_id,
        p.amount as paid_amount,
        p.payment_date,
        c.fname,
        c.surname,
        c.phoneNumber,
        l.amount as loan_amount,
        l.repayment_period,
        l.daily_payment,
        t.fname as staff_fname,
        t.lname as staff_lname
    FROM payments p
    INNER JOIN clients1 c ON p.client_id = c.Id
    INNER JOIN loan_applications l ON c.Id = l.client_id
    INNER JOIN team_members t ON t.id = ?
    WHERE p.id = ?";
    
    $stmt = mysqli_prepare($conn, $main_query);
    if (!$stmt) {
        throw new Exception("Error preparing main query: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, 'si', $_SESSION['worker'], $payment_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Error executing query: " . mysqli_stmt_error($stmt));
    }
    
    $result = mysqli_stmt_get_result($stmt);
    $receipt = mysqli_fetch_assoc($result);
    
    if (!$receipt) {
        throw new Exception("Error fetching receipt details");
    }
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .receipt {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #333;
        }
        .receipt-header h1 {
            margin: 0;
            color: #333;
        }
        .receipt-body {
            margin-bottom: 20px;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 5px 0;
            border-bottom: 1px dotted #ccc;
        }
        .receipt-label {
            font-weight: bold;
            color: #555;
        }
        .receipt-footer {
            margin-top: 40px;
            text-align: center;
            font-size: 0.9em;
            color: #666;
        }
        .print-button {
            display: block;
            margin: 20px auto;
            padding: 10px 20px;
            background: #1e90ff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .print-button:hover {
            background: #187bcd;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .receipt {
                box-shadow: none;
            }
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="receipt-header">
            <h1>PAYMENT RECEIPT</h1>
            <p>Receipt No: <?php echo str_pad($receipt['payment_id'], 6, '0', STR_PAD_LEFT); ?></p>
            <p>Date: <?php echo date('d/m/Y', strtotime($receipt['payment_date'])); ?></p>
        </div>
        
        <div class="receipt-body">
            <div class="receipt-row">
                <span class="receipt-label">Client Name:</span>
                <span><?php echo htmlspecialchars($receipt['fname'] . ' ' . $receipt['surname']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Phone Number:</span>
                <span><?php echo htmlspecialchars($receipt['phoneNumber']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Loan Amount:</span>
                <span>TSH <?php echo number_format($receipt['loan_amount'], 2); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Daily Payment:</span>
                <span>TSH <?php echo number_format($receipt['daily_payment'], 2); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Amount Paid:</span>
                <span>TSH <?php echo number_format($receipt['paid_amount'], 2); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Received By:</span>
                <span><?php echo htmlspecialchars($receipt['staff_fname'] . ' ' . $receipt['staff_lname']); ?></span>
            </div>
        </div>
        
        <div class="receipt-footer">
            <p>Thank you for your payment!</p>
            <p>For any queries, please contact our office.</p>
        </div>
    </div>
    
    <button onclick="window.print()" class="print-button">Print Receipt</button>
</body>
</html>
