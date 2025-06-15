<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Loan Calculator</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link href="https://cdn.jsdelivr.net/npm/animate.css@4.1.1/animate.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body {
      background: linear-gradient(135deg, #f6f9fc 0%, #ecf3f9 100%);
      font-family: 'Times New Roman', Times, serif;
      min-height: 100vh;
      color: #2c3e50;
      display: flex;
      align-items: center;
      padding: 30px 0;
    }

    .container {
      max-width: 650px;
      margin-top: 20px;
      padding: 15px;
    }

    .card {
      border: none;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 139, 0.1);
      background: white;
      transform: translateY(0);
      transition: all 0.3s ease;
      margin-bottom: 30px;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    }

    .card-header {
      background: #000080;
      color: white;
      border-top-left-radius: 16px;
      border-top-right-radius: 16px;
      padding: 15px;
      text-align: center;
      border: none;
    }

    .card-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      animation: shimmer 3s infinite;
    }

    @keyframes shimmer {
      100% { left: 100%; }
    }

    .card-header h4 {
      margin: 0;
      font-size: 20px;
      font-weight: 600;
    }

    .card-body {
      padding: 20px;
    }

    .form-label {
      font-weight: 700;
      color: #2C3E50;
      margin-bottom: 8px;
      font-size: 16px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-family: 'Times New Roman', Times, serif;
    }

    .form-control {
      border: 1px solid #E0E6ED;
      border-radius: 8px;
      padding: 8px 12px;
      font-size: 16px;
      transition: all 0.3s;
      background: rgba(255, 255, 255, 0.9);
      font-family: 'Times New Roman', Times, serif;
    }

    .input-group {
      box-shadow: 0 3px 15px rgba(0,0,0,0.05);
      border-radius: 12px;
      transition: all 0.3s ease;
    }

    .input-group:focus-within {
      box-shadow: 0 5px 20px rgba(26,41,128,0.15);
    }

    .input-group-text {
      background: #f8f9fa;
      color: #000080;
      border: 1px solid #dee2e6;
      min-width: 46px;
      display: flex;
      justify-content: center;
    }

    .input-group-text:first-child {
      border-top-left-radius: 10px;
      border-bottom-left-radius: 10px;
    }

    .input-group-text:last-child {
      border-top-right-radius: 10px;
      border-bottom-right-radius: 10px;
    }

    .form-control:focus {
      border-color: #33B5E5;
      box-shadow: 0 0 0 0.2rem rgba(51, 181, 229, 0.25);
    }

    .form-control:disabled {
      background-color: #F8F9FA;
      border-color: #E0E6ED;
      color: #2C3E50;
      font-weight: 600;
    }

    .btn {
      border: none;
      border-radius: 8px;
      padding: 8px 12px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      transition: all 0.3s;
      font-size: 16px;
      font-family: 'Times New Roman', Times, serif;
    }

    .btn-calculate {
      background: #000080;
      color: white;
      margin-bottom: 10px;
      position: relative;
      overflow: hidden;
      z-index: 1;
      transition: all 0.3s ease;
    }

    .btn-calculate::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      animation: shimmer 2s infinite;
      z-index: -1;
    }

    .btn-calculate:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(51, 181, 229, 0.4);
    }

    .btn-refresh {
      background: #f8f9fa;
      color: #333;
      margin-bottom: 10px;
      border: 1px solid #dee2e6;
    }

    .btn-refresh:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(255, 75, 43, 0.4);
    }

    .btn-back {
      background: #f8f9fa;
      color: #333;
      border: 1px solid #dee2e6;
    }

    .btn-back:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(117, 127, 154, 0.4);
    }

    .card-footer {
      background-color: rgba(248, 249, 250, 0.5);
      border-bottom-left-radius: 20px;
      border-bottom-right-radius: 20px;
      padding: 20px;
      border-top: 1px solid #E0E6ED;
      font-family: 'Times New Roman', Times, serif;
    }

    .result-value {
      font-size: 28px;
      font-weight: 700;
      color: #000080;
      font-family: 'Times New Roman', Times, serif;
    }

    .loading {
      position: relative;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    .loading::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(255,255,255,0.9);
      display: flex;
      justify-content: center;
      align-items: center;
      border-radius: 10px;
    }

    .loading::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 24px;
      height: 24px;
      border: 3px solid #1a2980;
      border-top-color: transparent;
      border-radius: 50%;
      z-index: 1;
      animation: spin 1s linear infinite;
    }

    .tooltip-icon {
      color: #1a2980;
      margin-left: 5px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .tooltip-icon:hover {
      transform: scale(1.2);
    }

    .animate__animated {
      animation-duration: 0.5s;
    }

  </style>
</head>
<body>

  <div class="container">
    <div class="card">
      <div class="card-header">
        <h4><i class="fas fa-calculator me-2"></i>Loan Calculator</h4>
      </div>
      <div class="card-body">
        <form id="loanCalculatorForm">
          <div class="row g-4 animate__animated animate__fadeIn">
            <div class="col-md-12">
              <label for="amount" class="form-label">Loan Amount</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-money-bill-wave"></i></span>
                <input type="number" class="form-control" id="amount" placeholder="Enter amount in TZS" required>
                <span class="input-group-text">TZS</span>
              </div>
            </div>
            
            <div class="col-md-6">
              <label for="repayment_period" class="form-label">Repayment Period</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                <input type="number" class="form-control" id="repayment_period" placeholder="Number of days" required>
                <span class="input-group-text">Days</span>
              </div>
            </div>
            
            <div class="col-md-6">
              <label for="interest_rate" class="form-label">Interest Rate</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-percent"></i></span>
                <input type="number" class="form-control" id="interest_rate" value="1.5" step="0.1" required>
                <span class="input-group-text">%</span>
              </div>
            </div>

            <div class="col-md-6">
              <label for="total_repayment" class="form-label">Total Repayment</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-coins"></i></span>
                <input type="text" class="form-control" id="total_repayment" disabled>
                <span class="input-group-text">TZS</span>
              </div>
            </div>
            
            <div class="col-md-6">
              <label for="daily_payment" class="form-label">Daily Payment</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-hand-holding-usd"></i></span>
                <input type="text" class="form-control" id="daily_payment" disabled>
                <span class="input-group-text">TZS</span>
              </div>
            </div>
          </div>
          <div class="row g-3 mt-4">
            <div class="col-12">
              <button type="button" class="btn btn-calculate w-100" onclick="calculateLoan()">
                <i class="fas fa-calculator me-2"></i>Calculate Loan
              </button>
            </div>
            <div class="col-md-6">
              <button type="button" class="btn btn-refresh w-100" onclick="refreshForm()">
                <i class="fas fa-sync-alt me-2"></i>Reset
              </button>
            </div>
            <div class="col-md-6">
              <button type="button" class="btn btn-back w-100" onclick="goBack()">
                <i class="fas fa-home me-2"></i>Dashboard
              </button>
            </div>
          </div>
        </form>
      </div>
      <div class="card-footer">
        <p>&copy; 2025 Loan System</p>
      </div>
    </div>
  </div>

  <script>
    async function calculateLoan() {
      const amountInput = document.getElementById("amount");
      const periodInput = document.getElementById("repayment_period");
      const rateInput = document.getElementById("interest_rate");
      const totalOutput = document.getElementById("total_repayment");
      const dailyOutput = document.getElementById("daily_payment");

      const amount = parseFloat(amountInput.value);
      const period = parseInt(periodInput.value);
      const interestRate = parseFloat(rateInput.value) / 100;

      // Validate inputs
      if (isNaN(amount) || isNaN(period) || isNaN(interestRate) || amount <= 0 || period <= 0) {
        showError("Please enter valid values for all fields.");
        return;
      }

      // Show loading state
      totalOutput.parentElement.classList.add('loading');
      dailyOutput.parentElement.classList.add('loading');

      try {
        // Simulate calculation delay
        await new Promise(resolve => setTimeout(resolve, 500));

        // Calculate loan details
        const interest = amount * interestRate;
        const totalRepayment = amount + interest;
        const dailyPayment = totalRepayment / period;

        // Format currency
        const formatter = new Intl.NumberFormat('en-TZ', {
          style: 'currency',
          currency: 'TZS',
          minimumFractionDigits: 2
        });

        // Animate and display results
        totalOutput.parentElement.classList.remove('loading');
        dailyOutput.parentElement.classList.remove('loading');

        totalOutput.value = formatter.format(totalRepayment);
        dailyOutput.value = formatter.format(dailyPayment);

        // Add animation class
        totalOutput.classList.add('animate__animated', 'animate__fadeInUp');
        dailyOutput.classList.add('animate__animated', 'animate__fadeInUp');

        // Show success message
        showSuccess("Calculation completed successfully!");
      } catch (error) {
        showError("An error occurred during calculation.");
      }
    }

    function showError(message) {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: message,
        confirmButtonColor: '#1a2980'
      });
    }

    function showSuccess(message) {
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: message,
        confirmButtonColor: '#1a2980',
        timer: 2000,
        timerProgressBar: true
      });
    }

    // Refresh the form to reset values
    function refreshForm() {
      const form = document.getElementById("loanCalculatorForm");
      const totalOutput = document.getElementById("total_repayment");
      const dailyOutput = document.getElementById("daily_payment");

      // Add fade out animation
      totalOutput.classList.add('animate__animated', 'animate__fadeOut');
      dailyOutput.classList.add('animate__animated', 'animate__fadeOut');

      setTimeout(() => {
        form.reset();
        totalOutput.value = "";
        dailyOutput.value = "";
        
        // Remove animations
        totalOutput.classList.remove('animate__animated', 'animate__fadeOut');
        dailyOutput.classList.remove('animate__animated', 'animate__fadeOut');
      }, 500);

      // Show reset message
      Swal.fire({
        icon: 'info',
        title: 'Reset Complete',
        text: 'All values have been cleared',
        timer: 1500,
        timerProgressBar: true,
        showConfirmButton: false,
        background: '#fff',
        customClass: {
          popup: 'animate__animated animate__fadeInDown'
        }
      });
    }

    // Navigate back to the dashboard
    function goBack() {
      Swal.fire({
        title: 'Return to Dashboard?',
        text: 'Any unsaved calculations will be lost',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, go back',
        cancelButtonText: 'No, stay here',
        confirmButtonColor: '#1a2980',
        cancelButtonColor: '#6c757d',
        customClass: {
          popup: 'animate__animated animate__fadeInDown'
        }
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = 'main_dashboard.php';
        }
      });
    }
  </script>

</body>
</html>
