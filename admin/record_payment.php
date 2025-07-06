<?php
$conn = new mysqli("localhost", "root", "", "2025");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $control_number = $_POST['control_number'];
    $amount_paid = $_POST['amount_paid'];

    if (empty($control_number) || empty($amount_paid) || !is_numeric($amount_paid) || $amount_paid <= 0) {
        $message = "<div class='alert alert-danger text-center'>Please provide a valid control number and a positive payment amount.</div>";
    } else {
        // Find the loan application by control number
        $stmt_find = $conn->prepare("SELECT client_id FROM loan_applications WHERE control_number = ? AND status = 'Approved'");
        $stmt_find->bind_param("s", $control_number);
        $stmt_find->execute();
        $result = $stmt_find->get_result();

        if ($loan = $result->fetch_assoc()) {
            $loan_application_id = $loan['client_id'];

            // Insert the payment record
            // Get the control number
            $stmt_control = $conn->prepare("SELECT control_number FROM loan_applications WHERE client_id = ?");
            $stmt_control->bind_param("i", $loan_application_id);
            $stmt_control->execute();
            $result_control = $stmt_control->get_result();
            $control_data = $result_control->fetch_assoc();
            $control_number = $control_data['control_number'];
            
            // Insert the payment record with control number
            $stmt_insert = $conn->prepare("INSERT INTO loan_payments (control_number, amount_paid) VALUES (?, ?)");
            $stmt_insert->bind_param("sd", $control_number, $amount_paid);

            if ($stmt_insert->execute()) {
                $message = "<div class='alert alert-success text-center'>Payment of <strong>" . number_format($amount_paid, 2) . "</strong> recorded successfully for control number <strong>{$control_number}</strong>.</div>";
            } else {
                $message = "<div class='alert alert-danger text-center'>Failed to record payment. Please try again.</div>";
            }
            $stmt_insert->close();
        } else {
            $message = "<div class='alert alert-danger text-center'>No approved loan found with the control number <strong>{$control_number}</strong>.</div>";
        }
        $stmt_find->close();
    }
}

// Fetch recent payments to display
$recent_payments_query = "
    SELECT p.amount_paid, p.payment_date, la.control_number, c.fname, c.lname
    FROM loan_payments p
    JOIN loan_applications la ON p.loan_application_id = la.client_id
    JOIN clients1 c ON la.client_id = c.id
    ORDER BY p.payment_date DESC
    LIMIT 10;
";
$recent_payments_result = $conn->query($recent_payments_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Record Loan Payment</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --light: #f8f9fa;
        }
        body {
            background-color: var(--light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 800px;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .card-header {
            background-color: var(--primary);
            color: white;
            font-weight: 600;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
        }
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        .alert {
            border-radius: 8px;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="card">
        <div class="card-header text-center">
            <h4><i class="bi bi-cash-coin"></i> Record Loan Payment</h4>
        </div>
        <div class="card-body p-4">
            <?php echo $message; ?>
            <form method="POST">
                <div class="mb-3">
                    <label for="control_number" class="form-label">Control Number</label>
                    <input type="text" class="form-control" id="control_number" name="control_number" placeholder="Enter client's control number" required>
                </div>
                <div class="mb-3">
                    <label for="amount_paid" class="form-label">Amount Paid</label>
                    <input type="number" step="0.01" class="form-control" id="amount_paid" name="amount_paid" placeholder="Enter amount paid" required>
                </div>
                <div class="d-grid">
                    <button type="submit" name="record_payment" class="btn btn-primary btn-lg">Record Payment</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mt-5">
        <div class="card-header text-center">
            <h5><i class="bi bi-clock-history"></i> Recent Payments</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Client Name</th>
                            <th>Control Number</th>
                            <th>Amount Paid</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_payments_result && $recent_payments_result->num_rows > 0): ?>
                            <?php while($row = $recent_payments_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['fname'] . ' ' . $row['lname']) ?></td>
                                <td><?= htmlspecialchars($row['control_number']) ?></td>
                                <td><?= number_format($row['amount_paid'], 2) ?></td>
                                <td><?= date('d-M-Y H:i', strtotime($row['payment_date'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No recent payments found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
