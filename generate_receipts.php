<?php
session_start();
require('fpdf186/fpdf.php'); // Adjust path as needed
include 'connect.php';

if (!isset($_SESSION['worker'])) {
    echo "<script>alert('Please log in first.'); window.location.href='index.php';</script>";
    exit;
}

$client_id = $_SESSION['worker'];

// Fetch loan data
$query = "SELECT loan_type, amount, repayment_period, purpose, status, application_date, total_repayment, daily_payment 
          FROM loan_applications WHERE staff_registrar_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $client_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

// Fetch client name for receipt
$query2 = "SELECT fname, lname FROM team_members WHERE id = ?";
$stmt2 = $conn->prepare($query2);
$stmt2->bind_param("i", $client_id);
$stmt2->execute();
$client_name = $stmt2->get_result()->fetch_assoc();
$full_name = $client_name['fname'] . ' ' . $client_name['lname'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Loan Payment Receipt</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-family: Arial, sans-serif;
    }
    .receipt-container {
      max-width: 600px;
      margin: 50px auto;
      padding: 20px;
      border: 2px solid #1e90ff;
      border-radius: 10px;
      background-color: #f9f9f9;
    }
    .receipt-header {
      text-align: center;
      background-color: #1e90ff;
      color: white;
      padding: 20px;
      border-radius: 10px;
    }
    .receipt-header h2 {
      margin: 0;
    }
    .receipt-details {
      margin-top: 20px;
    }
    .receipt-details td {
      padding: 10px;
    }
    .receipt-footer {
      margin-top: 30px;
      text-align: center;
      font-size: 14px;
      color: #888;
    }
    .btn-print {
      background-color: #28a745;
      color: white;
    }
    .btn-print:hover {
      background-color: #218838;
    }
    .btn-back {
      background-color: #dc3545;
      color: white;
    }
    .btn-back:hover {
      background-color: #c82333;
    }
  </style>
</head>
<body>

  <div class="receipt-container">
    <div class="receipt-header">
      <h2>Loan Payment Receipt</h2>
      <p>Receipt ID: <?php echo uniqid(); ?></p>
    </div>

    <div class="receipt-details">
      <table class="table">
        <tr>
          <td><strong>Client Name:</strong></td>
          <td><?php echo $full_name; ?></td>
        </tr>
        <tr>
          <td><strong>Loan Type:</strong></td>
          <td><?php echo $row['loan_type']; ?></td>
        </tr>
        <tr>
          <td><strong>Loan Amount:</strong></td>
          <td><?php echo number_format($row['amount'], 2); ?> TZS</td>
        </tr>
        <tr>
          <td><strong>Repayment Period (Days):</strong></td>
          <td><?php echo $row['repayment_period']; ?> days</td>
        </tr>
        <tr>
          <td><strong>Total Repayment:</strong></td>
          <td><?php echo number_format($row['total_repayment'], 2); ?> TZS</td>
        </tr>
        <tr>
          <td><strong>Daily Payment:</strong></td>
          <td><?php echo number_format($row['daily_payment'], 2); ?> TZS</td>
        </tr>
        <tr>
          <td><strong>Status:</strong></td>
          <td><?php echo $row['status']; ?></td>
        </tr>
        <tr>
          <td><strong>Application Date:</strong></td>
          <td><?php echo date('d M Y', strtotime($row['application_date'])); ?></td>
        </tr>
      </table>
    </div>

    <div class="receipt-footer">
      <p>Thank you for choosing our loan services!</p>
      <button class="btn btn-print" onclick="window.print()">Print Receipt</button>
      <a href="main_dashboard.php" class="btn btn-back">Back to Dashboard</a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
