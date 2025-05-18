<?php
session_start();
if (empty($_SESSION['admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");
require_once('../vendor/tcpdf/tcpdf.php'); // Make sure to install TCPDF via composer

// Function to get client details
function getClientDetails($conn, $client_id) {
    $query = "SELECT * FROM clients1 WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $client_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

// Function to get loan details
function getLoanDetails($conn, $client_id) {
    $query = "SELECT * FROM loan_applications WHERE client_id = ? ORDER BY application_date DESC LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $client_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipts Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .receipt {
            border: 1px solid #ddd;
            padding: 20px;
            margin-bottom: 20px;
            background-color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .receipt-body {
            margin-bottom: 15px;
        }
        .receipt-footer {
            border-top: 1px solid #ddd;
            padding-top: 10px;
            text-align: center;
            font-size: 0.9em;
        }
        .action-buttons {
            float: right;
            margin: 10px;
        }
        .action-buttons .btn {
            margin-left: 10px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-4">
        <h2 class="mb-4 text-center">Receipts Dashboard</h2>
        
        <!-- Search Form -->
        <div class="row mb-4">
            <div class="col-md-6 mx-auto">
                <form method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control me-2" placeholder="Search by name, phone, or email..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </div>
        </div>

        <?php
        // Search functionality
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = mysqli_real_escape_string($conn, $_GET['search']);
            $query = "SELECT DISTINCT c.id, c.fname, c.mname, c.surname 
                     FROM clients1 c 
                     INNER JOIN loan_applications l ON c.id = l.client_id 
                     WHERE c.fname LIKE '%$search%' 
                     OR c.mname LIKE '%$search%' 
                     OR c.surname LIKE '%$search%' 
                     OR c.phoneNumber LIKE '%$search%' 
                     OR c.email LIKE '%$search%' 
                     ORDER BY l.application_date DESC";
        } else {
            $query = "SELECT DISTINCT c.id, c.fname, c.mname, c.surname 
                     FROM clients1 c 
                     INNER JOIN loan_applications l ON c.id = l.client_id 
                     ORDER BY l.application_date DESC";
        }
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $client = getClientDetails($conn, $row['id']);
                $loan = getLoanDetails($conn, $row['id']);

                if ($client && $loan) {
                    ?>
                    <div class="receipt">
                        <div class="action-buttons">
                            <button class="btn btn-primary print-btn" onclick="window.print();">Print Receipt</button>
                            <a href="generate_pdf.php?client_id=<?php echo $row['id']; ?>" class="btn btn-success" target="_blank">Download PDF</a>
                        </div>
                        <div class="receipt-header">
                            <h3>Loan Receipt</h3>
                            <p>Receipt Date: <?php echo date('Y-m-d H:i:s'); ?></p>
                        </div>
                        <div class="receipt-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Client Information</h5>
                                    <p><strong>Name:</strong> <?php echo $client['fname'] . ' ' . $client['mname'] . ' ' . $client['surname']; ?></p>
                                    <p><strong>Phone:</strong> <?php echo $client['phoneNumber']; ?></p>
                                    <p><strong>Email:</strong> <?php echo $client['email']; ?></p>
                                    <p><strong>Location:</strong> <?php echo $client['district'] . ', ' . $client['region']; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h5>Loan Information</h5>
                                    <p><strong>Loan Type:</strong> <?php echo $loan['loan_type']; ?></p>
                                    <p><strong>Amount Requested:</strong> TZS <?php echo number_format($loan['amount'], 2); ?></p>
                                    <p><strong>Repayment Period:</strong> <?php echo $loan['repayment_period']; ?> days</p>
                                    <p><strong>Purpose:</strong> <?php echo $loan['purpose']; ?></p>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h5>Payment Details</h5>
                                    <p><strong>Total Repayment Amount:</strong> TZS <?php echo number_format($loan['total_repayment'], 2); ?></p>
                                    <p><strong>Daily Payment:</strong> TZS <?php echo number_format($loan['daily_payment'], 2); ?></p>
                                    <p><strong>Status:</strong> <span class="badge bg-<?php echo ($loan['status'] == 'Approved' ? 'success' : ($loan['status'] == 'Pending' ? 'warning' : 'danger')); ?>"><?php echo $loan['status']; ?></span></p>
                                </div>
                            </div>
                        </div>
                        <div class="receipt-footer">
                            <p>Thank you for choosing our services!</p>
                            <small>This is a computer-generated receipt. No signature required.</small>
                        </div>
                    </div>
                    <?php
                }
            }
        } else {
            if (isset($_GET['search'])) {
                echo '<div class="alert alert-warning">Client not found with those credentials.</div>';
            } else {
                echo '<div class="alert alert-info">No receipts available.</div>';
            }
        }
        ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
