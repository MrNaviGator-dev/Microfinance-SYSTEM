<?php
require_once '../config.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'track_payment') {
    try {
        $loan_id = $_POST['loan_id']; // Changed from control_number to loan_id
        
        if (empty($loan_id)) {
            throw new Exception('Please enter a loan ID.');
        }

        // Get loan details using client_id
        $sql_loan = "SELECT la.*, c.fname, c.phoneNumber 
                                    FROM loan_applications la 
                                    JOIN clients1 c ON la.client_id = c.id 
                                    WHERE la.client_id = ?";
        
        $stmt_loan = $conn->prepare($sql_loan);
        if ($stmt_loan === false) {
            throw new Exception('Database error preparing loan query: ' . $conn->error);
        }
        
        $stmt_loan->bind_param("i", $loan_id);
        $stmt_loan->execute();
        $loan_result = $stmt_loan->get_result();
        
        if ($loan_result === false) {
            throw new Exception('Error executing loan query: ' . $conn->error);
        }
        
        if ($loan_result->num_rows == 0) {
            throw new Exception('No loan found with client ID: ' . $loan_id);
        }
        
        $loan = $loan_result->fetch_assoc();
        
        if ($loan['status'] != 'Approved') {
            throw new Exception('This loan is not approved. Current status: ' . $loan['status']);
        }

        // Get payment history using control_number
        $sql_payments = "SELECT 
                                            lp.*, 
                                            (SELECT SUM(amount_paid) FROM loan_payments WHERE control_number = ?) as total_paid,
                                            (SELECT SUM(amount_paid) FROM loan_payments WHERE control_number = ? AND payment_status = 'completed') as total_completed
                                            FROM loan_payments lp 
                                            WHERE lp.control_number = ?
                                            ORDER BY lp.payment_date DESC";
        
        $stmt_payments = $conn->prepare($sql_payments);
        if ($stmt_payments === false) {
            throw new Exception('Database error preparing payment query: ' . $conn->error);
        }
        
        $stmt_payments->bind_param("sss", $loan['control_number'], $loan['control_number'], $loan['control_number']);
        $stmt_payments->execute();
        $payments_result = $stmt_payments->get_result();
        
        if ($payments_result === false) {
            throw new Exception('Error executing payment query: ' . $conn->error);
        }

        $total_paid = 0;
        $total_completed = 0;
        $total_pending = 0;
        $total_failed = 0;
        $progress = 0;
        
        while ($payment = $payments_result->fetch_assoc()) {
            $total_paid += $payment['amount_paid'];
            if ($payment['payment_status'] == 'completed') {
                $total_completed += $payment['amount_paid'];
            } elseif ($payment['payment_status'] == 'pending') {
                $total_pending += $payment['amount_paid'];
            } elseif ($payment['payment_status'] == 'failed') {
                $total_failed += $payment['amount_paid'];
            }
        }

        // Calculate progress
        if ($loan['amount'] > 0) {
            $progress = ($total_completed / $loan['amount']) * 100;
        }

        $remaining = $loan['amount'] - $total_completed;

        $payment_history = '';
        $payments_result->data_seek(0);
        while ($payment = $payments_result->fetch_assoc()) {
            $payment_history .= "<tr>
                                    <td>" . date('d/m/Y H:i', strtotime($payment['payment_date'])) . "</td>
                                    <td>TSh " . number_format($payment['amount_paid'], 2) . "</td>
                                    <td><span class='badge bg-" . ($payment['payment_status'] == 'completed' ? 'success' : ($payment['payment_status'] == 'failed' ? 'danger' : 'warning')) . "'>" . ucfirst($payment['payment_status']) . "</span></td>
                                    <td>" . $payment['payment_method'] . "</td>
                                    <td>" . $payment['payment_reference'] . "</td>
                                </tr>";
        }

        $response = [
            'success' => true,
            'data' => [
                'control_number' => $control_number,
                'client_name' => $loan['fname'] . ' ' . $loan['phoneNumber'],
                'loan_amount' => number_format($loan['amount'], 2),
                'total_paid' => number_format($total_paid, 2),
                'total_completed' => number_format($total_completed, 2),
                'total_pending' => number_format($total_pending, 2),
                'total_failed' => number_format($total_failed, 2),
                'progress' => number_format($progress, 1),
                'remaining' => number_format($remaining, 2),
                'payment_history' => $payment_history
            ]
        ];

        echo json_encode($response);
        exit;
    } catch (Exception $e) {
        // Log the error for debugging
        error_log('Error in track_payments.php: ' . $e->getMessage());
        
        // Return error response
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Payments - Loan Portal</title>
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
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        .loading.show {
            display: block;
        }
        .payment-details {
            display: none;
        }
        .payment-details.show {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-primary">Track Loan Payments</h2>
            <a href="admin_home_dashboard.php" class="btn btn-primary px-4">
                <i class="bi bi-arrow-left me-2"></i> Back to Dashboard
            </a>
        </div>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Track Loan Payments</h5>
                <div class="text-end">
                    <a href="admin_home_dashboard.php" class="btn btn-link text-decoration-none">
                        <i class="bi bi-arrow-left me-2"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div id="error-message" class="alert alert-danger d-none"></div>
                <form id="track-form" class="mb-4">
                    <div class="mb-3">
                        <label for="control_number" class="form-label">Control Number</label>
                        <input type="text" class="form-control" id="control_number" name="control_number" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Track Payments</button>
                </form>
                
                <div id="loading" class="loading">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p>Loading payment details...</p>
                </div>

                <div id="payment-details" class="payment-details">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Payment Details</h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <p><strong>Control Number:</strong> <span id="control-number-display"></span></p>
                                    <p><strong>Client Name:</strong> <span id="client-name"></span></p>
                                    <p><strong>Loan Amount:</strong> TSh <span id="loan-amount"></span></p>
                                    <p><strong>Total Paid:</strong> TSh <span id="total-paid"></span></p>
                                    <p><strong>Completed Payments:</strong> TSh <span id="total-completed"></span></p>
                                    <p><strong>Pending Payments:</strong> TSh <span id="total-pending"></span></p>
                                    <p><strong>Failed Payments:</strong> TSh <span id="total-failed"></span></p>
                                    <p><strong>Progress:</strong> <span id="progress"></span>%</p>
                                    <p><strong>Remaining Balance:</strong> TSh <span id="remaining"></span></p>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Method</th>
                                            <th>Reference</th>
                                        </tr>
                                    </thead>
                                    <tbody id="payment-history">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Initialize elements
    const trackForm = document.getElementById('track-form');
    const loanIdInput = document.getElementById('control_number'); 
    const loading = document.getElementById('loading');
    const errorMessage = document.getElementById('error-message');
    const paymentDetails = document.getElementById('payment-details');

    // Add event listener for form submission
    trackForm.addEventListener('submit', async function(e) {
        e.preventDefault(); 
        
        // Get loan ID and validate
        const loanId = loanIdInput.value.trim();
        if (!loanId) {
            showError('Please enter a loan ID.');
            return;
        }

        // Show loading state
        showLoading();
        
        try {
            // Prepare and send AJAX request
            const formData = new FormData();
            formData.append('action', 'track_payment');
            formData.append('loan_id', loanId); 

            const response = await fetch('track_payments.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            
            // Hide loading
            hideLoading();
            
            // Handle response
            if (!data.success) {
                showError(data.message || 'An error occurred.');
                return;
            }

            // Update payment details
            showPaymentDetails(data.data);

        } catch (error) {
            hideLoading();
            showError('An error occurred while processing your request.');
        }
    });

    // Helper functions
    function showLoading() {
        loading.classList.add('show');
        errorMessage.classList.add('d-none');
        paymentDetails.classList.add('d-none');
    }

    function hideLoading() {
        loading.classList.remove('show');
    }

    function showError(message) {
        errorMessage.textContent = message;
        errorMessage.classList.remove('d-none');
    }

    function showPaymentDetails(data) {
        paymentDetails.classList.remove('d-none');
        document.getElementById('control-number-display').textContent = data.loan_id; 
        document.getElementById('client-name').textContent = data.client_name;
        document.getElementById('loan-amount').textContent = data.loan_amount;
        document.getElementById('total-paid').textContent = data.total_paid;
        document.getElementById('total-completed').textContent = data.total_completed;
        document.getElementById('total-pending').textContent = data.total_pending;
        document.getElementById('total-failed').textContent = data.total_failed;
        document.getElementById('progress').textContent = data.progress;
        document.getElementById('remaining').textContent = data.remaining;
        document.getElementById('payment-history').innerHTML = data.payment_history;
    }
</script>
</body>
</html>
