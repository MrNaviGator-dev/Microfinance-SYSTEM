<?php
require_once("connect.php");

// Initialize error message variable
$error_message = '';

// Fetch all approved clients from clients1 table
$query = "SELECT id, fname, surname FROM clients1 WHERE status = 'Approved' ORDER BY fname, surname";
$result = mysqli_query($conn, $query);
$clients = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $clients[] = $row;
    }
} else {
    $error_message = "Error fetching clients: " . mysqli_error($conn);
}

// Get selected client details if any
$selectedClient = null;
if (isset($_GET['client_id']) && !empty($_GET['client_id'])) {
    $client_id = mysqli_real_escape_string($conn, $_GET['client_id']);
    $query = "SELECT * FROM clients1 WHERE id = '$client_id' AND status = 'Approved'";
    $result = mysqli_query($conn, $query);
    
    if ($result) {
        $selectedClient = mysqli_fetch_assoc($result);
        if (!$selectedClient) {
            $error_message = "Client not found.";
        }
    } else {
        $error_message = "Error fetching client details: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Apply for Loan</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --primary-color: #000080;
      --primary-light: rgba(0, 0, 139, 0.1);
      --text-dark: #2c3e50;
      --text-light: #6c757d;
      --success: #28a745;
      --border-color: #e1e5ea;
    }

    body {
      background: linear-gradient(135deg, #f6f9fc 0%, #ecf3f9 100%);
      color: var(--text-dark);
      font-family: 'Times New Roman', Times, serif;
      min-height: 100vh;
      padding: 40px 0;
    }

    .card {
      background: white;
      border: none;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 139, 0.1);
    }

    .card-header {
      background: var(--primary-color);
      color: white;
      padding: 20px;
      border-radius: 16px 16px 0 0 !important;
      text-align: center;
    }

    .card-header h4 {
      font-size: 28px;
      font-weight: 600;
      margin: 0;
    }

    .card-body {
      padding: 40px;
    }

    .form-label {
      font-weight: 700;
      color: var(--text-dark);
      margin-bottom: 0.5rem;
      font-size: 1.1rem;
    }

    .form-control, .form-select {
      border: 1px solid var(--border-color);
      border-radius: 12px;
      padding: 12px 16px;
      font-size: 1rem;
      transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
      border-color: var(--primary-color);
      box-shadow: 0 0 0 3px rgba(0, 0, 139, 0.1);
    }

    .readonly-input {
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      cursor: not-allowed;
    }

    .btn {
      padding: 12px 24px;
      border-radius: 12px;
      font-weight: 700;
      font-family: 'Times New Roman', Times, serif;
      transition: all 0.3s ease;
      font-size: 1.1rem;
    }

    .btn-success {
      background-color: var(--primary-color);
      border: none;
      box-shadow: 0 4px 15px rgba(0, 0, 139, 0.2);
    }

    .btn-success:hover {
      background-color: #000066;
      transform: translateY(-1px);
    }

    .btn-danger {
      background-color: #dc3545;
      border: none;
    }

    .btn-danger:hover {
      background-color: #bb2d3b;
      transform: translateY(-1px);
    }

    .result-section {
      background: #f8fafc;
      border-radius: 12px;
      padding: 20px;
      margin-top: 20px;
      border: 1px solid var(--border-color);
    }

    .input-group-text {
      background-color: #f8fafc;
      border: 1px solid var(--border-color);
      border-radius: 12px 0 0 12px;
      padding: 0 16px;
    }

    .input-group .form-control {
      border-radius: 0 12px 12px 0;
    }

    .client-select {
      background: white;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 30px;
      box-shadow: 0 4px 15px rgba(0, 0, 139, 0.1);
    }

    .client-info {
      background: var(--primary-light);
      border-radius: 12px;
      padding: 15px;
      margin-top: 15px;
    }

    .client-info p {
      margin: 0;
      color: var(--text-dark);
      font-size: 1.1rem;
      font-family: 'Times New Roman', Times, serif;
    }

    .client-info strong {
      color: var(--primary-color);
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header">
            <h4><i class="fas fa-hand-holding-usd me-2"></i>Apply for a Loan</h4>
          </div>
          <div class="card-body">
            <?php if ($error_message): ?>
            <div class="alert alert-danger mb-4">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <!-- Client Selection Section -->
            <div class="client-select">
              <h5 class="mb-3"><i class="fas fa-user me-2"></i>Select Client</h5>
              <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-8">
                  <label for="client_id" class="form-label">Choose Client</label>
                  <select name="client_id" id="client_id" class="form-select" required>
                    <option value="">-- Select Client --</option>
                    <?php foreach ($clients as $client): ?>
                      <option value="<?php echo htmlspecialchars($client['id']); ?>" 
                        <?php echo (isset($_GET['client_id']) && $_GET['client_id'] == $client['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-check me-2"></i>Select Client
                  </button>
                </div>
              </form>

              <?php if ($selectedClient): ?>
              <div class="client-info mt-3">
                <div class="row">
                  <div class="col-md-6">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($selectedClient['fname'] . ' ' . $selectedClient['surname']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($selectedClient['phoneNumber']); ?></p>
                  </div>
                  <div class="col-md-6">
                    <p><strong>Street:</strong> <?php echo htmlspecialchars($selectedClient['street'] ?? 'Not specified'); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($selectedClient['email'] ?? 'Not specified'); ?></p>
                  </div>
                </div>
              </div>
              <?php endif; ?>
            </div>

            <?php if ($selectedClient): ?>
            <!-- Loan Application Form -->
            <form id="loanForm" method="POST" action="submit_loan.php">
              <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($selectedClient['id']); ?>">


              <div class="mb-4">
                <label for="loan_type" class="form-label">Loan Type</label>
                <select class="form-select" id="loan_type" name="loan_type" required>
                  <option value="" disabled selected>-- Select Loan Type --</option>
                  <option value="Business"><i class="fas fa-briefcase"></i> Business Loan</option>
                  <option value="Education"><i class="fas fa-graduation-cap"></i> Education loan</option>
                  <option value="Personal"><i class="fas fa-user"></i> Personal loan</option>
                  <option value="Agriculture"><i class="fas fa-user"></i> Agricultural Loan</option>
                  <option value="Emergency"><i class="fas fa-user"></i> Emergency Loan</option>

                </select>
              </div>

              <div class="mb-4">
                <label for="amount" class="form-label">Amount Requested</label>
                <div class="input-group">
                  <span class="input-group-text">TZS</span>
                  <input type="number" class="form-control" id="amount" name="amount" min="50000" placeholder="Minimum: 50,000" required>
                </div>
                <small class="text-muted">Minimum loan amount: TZS 50,000</small>
              </div>

              <div class="mb-4">
                <label for="repayment_period" class="form-label">Repayment Period</label>
                <div class="input-group">
                  <input type="number" class="form-control" id="repayment_period" name="repayment_period" min="1" max="28" placeholder="1-28 days" required>
                  <span class="input-group-text">Days</span>
                </div>
                <small class="text-muted">Maximum period: 28 days</small>
              </div>

              <div class="mb-4">
                <label for="purpose" class="form-label">Loan Purpose</label>
                <textarea class="form-control" id="purpose" name="purpose" rows="3" placeholder="Please describe why you need this loan..." required></textarea>
              </div>

              <div class="result-section">
                <h5 class="mb-3">Loan Summary</h5>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label for="total_repayment" class="form-label">Total Repayment</label>
                    <div class="input-group">
                      <span class="input-group-text">TZS</span>
                      <input type="text" class="form-control readonly-input" id="total_repayment" name="total_repayment" readonly>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <label for="daily_payment" class="form-label">Daily Payment</label>
                    <div class="input-group">
                      <span class="input-group-text">TZS</span>
                      <input type="text" class="form-control readonly-input" id="daily_payment" name="daily_payment" readonly>
                    </div>
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-between mt-4">
                <button type="reset" class="btn btn-danger">
                  <i class="fas fa-undo me-2"></i>Reset Form
                </button>
                <button type="submit" class="btn btn-success">
                  <i class="fas fa-paper-plane me-2"></i>Submit Application
                </button>
              </div>
            </form>
            <?php else: ?>
            <div class="alert alert-info text-center">
              <i class="fas fa-info-circle me-2"></i>Please select a client to proceed with the loan application.
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.getElementById("loanForm").addEventListener("submit", function(event) {
      const amount = parseFloat(document.getElementById("amount").value);
      const period = parseInt(document.getElementById("repayment_period").value);

      if (amount < 50000) {
        alert("Minimum loan amount is TZS 50,000.");
        event.preventDefault();
        return;
      }

      if (period < 1 || period > 28) {
        alert("Repayment period must be between 1 and 28 days.");
        event.preventDefault();
        return;
      }

      // Calculate total repayment with 1.5% interest
      const totalRepayment = amount * 1.015; // amount plus 1.5% interest
      
      // Calculate daily payment by dividing total repayment by number of days
      const dailyPayment = totalRepayment / period; // Divide by actual days
      
      // Update form fields
      document.getElementById("total_repayment").value = totalRepayment.toFixed(2);
      document.getElementById("daily_payment").value = dailyPayment.toFixed(2);
    });

    // JavaScript code to calculate total repayment and daily payment
    document.getElementById("amount").addEventListener("input", calculateRepayment);
    document.getElementById("repayment_period").addEventListener("input", calculateRepayment);

    function calculateRepayment() {
      const amount = parseFloat(document.getElementById("amount").value);
      const period = parseInt(document.getElementById("repayment_period").value);

      if (!isNaN(amount) && !isNaN(period) && amount >= 50000 && period >= 1 && period <= 28) {
        // Calculate total repayment with 1.5% interest
        const totalRepayment = amount * 1.015; // amount plus 1.5% interest

        // Calculate daily payment by dividing total repayment by number of days
        const dailyPayment = totalRepayment / period; // Divide by actual days

        document.getElementById("total_repayment").value = totalRepayment.toFixed(2);
        document.getElementById("daily_payment").value = dailyPayment.toFixed(2);
      }
    }
  </script>

</body>
</html>
