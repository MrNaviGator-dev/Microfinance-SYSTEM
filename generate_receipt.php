<?php
require_once 'connect.php';
date_default_timezone_set('Africa/Dar_es_Salaam');

$payment_id = isset($_GET['payment_id']) ? intval($_GET['payment_id']) : 0;

if (!$payment_id) {
    die("Payment ID not provided.");
}

// Fetch payment, client, and loan details
$query = "SELECT 
    p.id as payment_id,
    p.amount as payment_amount,
    p.payment_date,
    p.receipt_number,
    p.payment_method,
    c.Id as client_id,
    c.fname,
    c.surname,
    c.phoneNumber,
    l.loan_type,
    l.amount as loan_amount,
    l.repayment_period,
    l.total_repayment,
    l.daily_payment,
    l.application_date,
    (SELECT CONCAT(t.fname, ' ', t.lname) FROM team_members t WHERE t.id = l.staff_registrar_id) as loan_registrar
FROM payments p
INNER JOIN clients1 c ON p.client_id = c.Id
INNER JOIN loan_applications l ON c.Id = l.client_id
WHERE p.id = ?";

$stmt = mysqli_prepare($conn, $query);
if (!$stmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, 'i', $payment_id);
if (!mysqli_stmt_execute($stmt)) {
    die('Error executing statement: ' . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    die("Could not retrieve receipt data for payment ID: " . htmlspecialchars($payment_id));
}

// Calculate total paid and remaining debt
$client_id = $data['client_id'];
$query_total_paid = "SELECT SUM(amount) as total_paid FROM payments WHERE client_id = ?";
$stmt_total = mysqli_prepare($conn, $query_total_paid);
mysqli_stmt_bind_param($stmt_total, 'i', $client_id);
mysqli_stmt_execute($stmt_total);
$result_total = mysqli_stmt_get_result($stmt_total);
$total_data = mysqli_fetch_assoc($result_total);
$total_paid = $total_data['total_paid'] ?? 0;
$remaining_debt = $data['total_repayment'] - $total_paid;

// Prepare data for display
$client_name = $data['fname'] . ' ' . $data['surname'];
$receipt_display_date = date('d/m/Y H:i', strtotime($data['payment_date']));
$loan_app_date = date('d M, Y', strtotime($data['application_date']));

// Add header to force download
$receipt_filename = "Receipt-" . htmlspecialchars($data['receipt_number']) . ".html";
header('Content-Disposition: attachment; filename="' . $receipt_filename . '"');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - <?php echo htmlspecialchars($data['receipt_number']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 10px;
            background-color: #f0f2f5;
            -webkit-print-color-adjust: exact;
        }
        .receipt-container {
            max-width: 300px; /* Final width reduction */
            margin: 0 auto;
            background: #fff;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .receipt-header {
            background-color: #2c3e50;
            color: #fff;
            padding: 12px 10px;
            text-align: center;
        }
        .receipt-header h1 {
            margin: 0;
            font-size: 16px; /* Fine-tuned size */
            font-weight: 600;
        }
        .receipt-header p {
            margin: 2px 0 0;
            font-size: 11px; /* Fine-tuned size */
            opacity: 0.9;
        }
        .receipt-body {
            padding: 10px;
        }
        .section-header {
            background-color: #34495e;
            color: #fff;
            padding: 4px 8px;
            font-size: 10px; /* Fine-tuned size */
            font-weight: bold;
            border-radius: 3px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-table tr {
            border-bottom: 1px solid #f2f2f2;
        }
        .info-table tr:last-child {
            border-bottom: none;
        }
        .info-table td {
            padding: 6px 2px;
            font-size: 12px; /* Fine-tuned size */
        }
        .info-table td:first-child {
            font-weight: normal;
            color: #555;
            width: 100px;
        }
        .info-table td:last-child {
            font-weight: 500;
            text-align: right;
        }
        .summary-table .highlight {
            color: #2980b9;
            font-size: 13px; /* Fine-tuned size */
            font-weight: bold;
        }
        .summary-table .final-balance {
            font-size: 13px; /* Fine-tuned size */
            color: #c0392b;
            font-weight: bold;
        }
        .footer-note {
            text-align: center;
            margin-top: 15px;
            font-size: 10px; /* Fine-tuned size */
            color: #777;
        }
        .signature-area {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #ecf0f1;
        }
        .signature-box {
            width: 48%;
            text-align: center;
        }
        .signature-line {
            border-bottom: 1px solid #999;
            height: 25px;
            margin-bottom: 5px;
        }
        .signature-box p {
            margin: 0;
            font-size: 10px; /* Fine-tuned size */
            font-weight: 500;
        }
        @media print {
            body {
                background-color: #fff;
                padding: 0;
                font-size: 10px;
            }
            .receipt-container {
                box-shadow: none;
                border: none;
                margin: 0;
                max-width: 100%;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <h1>PAYMENT RECEIPT</h1>
            <p>Receipt #: <?php echo htmlspecialchars($data['receipt_number']); ?></p>
            <p>Date: <?php echo htmlspecialchars($receipt_display_date); ?></p>
        </div>
        <div class="receipt-body">
            <div class="section-header">Client & Loan Details</div>
            <table class="info-table">
                <tr>
                    <td>Client Name:</td>
                    <td><?php echo htmlspecialchars($client_name); ?></td>
                </tr>
                <tr>
                    <td>Phone Number:</td>
                    <td><?php echo htmlspecialchars($data['phoneNumber']); ?></td>
                </tr>
                <tr>
                    <td>Loan Type:</td>
                    <td><?php echo htmlspecialchars($data['loan_type']); ?></td>
                </tr>
                <tr>
                    <td>Application Date:</td>
                    <td><?php echo htmlspecialchars($loan_app_date); ?></td>
                </tr>
            </table>

            <div class="section-header">Payment Summary</div>
            <table class="info-table summary-table">
                <tr>
                    <td>Amount Paid:</td>
                    <td class="highlight">TSH <?php echo number_format($data['payment_amount'], 2); ?></td>
                </tr>
                <tr>
                    <td>Payment Method:</td>
                    <td><?php echo htmlspecialchars($data['payment_method']); ?></td>
                </tr>
                 <tr>
                    <td>Total Loan Amount:</td>
                    <td>TSH <?php echo number_format($data['total_repayment'], 2); ?></td>
                </tr>
                <tr>
                    <td>Total Paid to Date:</td>
                    <td>TSH <?php echo number_format($total_paid, 2); ?></td>
                </tr>
                <tr>
                    <td>Remaining Debt:</td>
                    <td class="final-balance">TSH <?php echo number_format($remaining_debt, 2); ?></td>
                </tr>
            </table>

            <div class="signature-area">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <p><?php echo htmlspecialchars($data['loan_registrar'] ?? 'Authorized Officer'); ?></p>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <p>Client Signature</p>
                </div>
            </div>

            <div class="footer-note">
                Thank you for your timely payment.
            </div>
        </div>
    </div>
</body>
</html>
