<?php
// Database connection
$host = 'localhost';
$username = 'root'; // Change to your database username
$password = ''; // Change to your database password
$database = '2025'; // Your database name

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$message = '';
$loans = [];
$loanTypes = ['Personal', 'Business', 'Education', 'Mortgage', 'Auto'];
$loanTerms = [6, 12, 24, 36, 48, 60];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submitLoan'])) {
    // Get form data
    $loanType = $conn->real_escape_string($_POST['loanType']);
    $loanAmount = (float)$_POST['loanAmount'];
    $loanTerm = (int)$_POST['loanTerm'];
    $interestRate = (float)$_POST['interestRate'];
    $clientName = $conn->real_escape_string($_POST['clientName']);
    $clientEmail = $conn->real_escape_string($_POST['clientEmail']);
    $clientPhone = $conn->real_escape_string($_POST['clientPhone']);
    
    // Validate data
    $errors = [];
    
    if (empty($loanType)) {
        $errors[] = "Loan type is required";
    }
    
    if ($loanAmount <= 0) {
        $errors[] = "Loan amount must be greater than zero";
    }
    
    if ($loanTerm <= 0) {
        $errors[] = "Loan term must be greater than zero";
    }
    
    if ($interestRate < 0) {
        $errors[] = "Interest rate cannot be negative";
    }
    
    if (empty($clientName)) {
        $errors[] = "Client name is required";
    }
    
    if (empty($clientEmail)) {
        $errors[] = "Client email is required";
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        // Calculate monthly payment
        $monthlyRate = $interestRate / 100 / 12;
        $monthlyPayment = $loanAmount * ($monthlyRate * pow(1 + $monthlyRate, $loanTerm)) / (pow(1 + $monthlyRate, $loanTerm) - 1);
        
        // Generate reference number
        $referenceNumber = 'LOAN-' . date('YmdHis') . '-' . rand(1000, 9999);
        
        // Status is 'pending' by default
        $status = 'pending';
        
        // Insert into loan table
        $query = "INSERT INTO loan (reference_number, client_name, client_email, client_phone, loan_type, loan_amount, loan_term, interest_rate, monthly_payment, status, application_date) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param('sssssdidds', $referenceNumber, $clientName, $clientEmail, $clientPhone, $loanType, $loanAmount, $loanTerm, $interestRate, $monthlyPayment, $status);
        
        if ($stmt->execute()) {
            $message = "Loan application submitted successfully! Reference Number: $referenceNumber";
        } else {
            $message = "Error: " . $stmt->error;
        }
        
        $stmt->close();
    } else {
        $message = "Errors: " . implode(", ", $errors);
    }
}

// Fetch existing loans
$result = $conn->query("SELECT * FROM loan ORDER BY application_date DESC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $loans[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f6f9;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background-color: #343a40;
            color: white;
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid #4f5962;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: #c2c7d0;
            text-decoration: none;
            transition: 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: #494e53;
            color: white;
        }
        
        .sidebar-menu a i {
            margin-right: 10px;
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
        }
        
        .page-header {
            margin-bottom: 20px;
            background-color: white;
            padding: 15px 20px;
            border-radius: 5px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .dashboard-cards {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        
        .card {
            flex: 1;
            min-width: 250px;
            margin: 0 10px 20px;
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e9ecef;
            font-weight: bold;
            background-color: #f8f9fa;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        .btn {
            display: inline-block;
            font-weight: 400;
            text-align: center;
            white-space: nowrap;
            vertical-align: middle;
            user-select: none;
            border: 1px solid transparent;
            padding: 10px 20px;
            font-size: 16px;
            line-height: 1.5;
            border-radius: 4px;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
            cursor: pointer;
        }
        
        .btn-primary {
            color: #fff;
            background-color: #007bff;
            border-color: #007bff;
        }
        
        .btn-primary:hover {
            background-color: #0069d9;
            border-color: #0062cc;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th,
        table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        table th {
            background-color: #f8f9fa;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .badge-success {
            background-color: #28a745;
            color: white;
        }
        
        .badge-warning {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .badge-info {
            background-color: #17a2b8;
            color: white;
        }
        
        .badge-primary {
            background-color: #007bff;
            color: white;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        
        .loan-amount-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .loan-amount-option {
            flex: 0 0 auto;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .loan-amount-option:hover {
            background-color: #e9ecef;
        }
        
        .loan-amount-option.selected {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
    </style>
</head>
<body>
   
        <div class="main-content">
            <div class="page-header">
                <h1>Loan Dashboard</h1>
            </div>
            
            <?php if (!empty($message)) : ?>
                <div class="alert <?php echo strpos($message, 'Error') !== false ? 'alert-danger' : 'alert-success'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="dashboard-cards">
                <!-- Apply for Loan Card -->
                <div class="card">
                    <div class="card-header">
                        Apply for a New Loan
                    </div>
                    <div class="card-body">
                        <form method="post" action="">
                            <div class="form-group">
                                <label for="clientName">Full Name</label>
                                <input type="text" class="form-control" id="clientName" name="clientName" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="clientEmail">Email Address</label>
                                <input type="email" class="form-control" id="clientEmail" name="clientEmail" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="clientPhone">Phone Number</label>
                                <input type="text" class="form-control" id="clientPhone" name="clientPhone" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="loanType">Loan Type</label>
                                <select class="form-control" id="loanType" name="loanType" required>
                                    <option value="">-- Select Loan Type --</option>
                                    <?php foreach ($loanTypes as $type) : ?>
                                        <option value="<?php echo $type; ?>"><?php echo $type; ?> Loan</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Loan Amount (quick select)</label>
                                <div class="loan-amount-options">
                                    <div class="loan-amount-option" data-amount="5000">$5,000</div>
                                    <div class="loan-amount-option" data-amount="10000">$10,000</div>
                                    <div class="loan-amount-option" data-amount="25000">$25,000</div>
                                    <div class="loan-amount-option" data-amount="50000">$50,000</div>
                                    <div class="loan-amount-option" data-amount="100000">$100,000</div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="loanAmount">Loan Amount (or enter custom amount)</label>
                                <input type="number" class="form-control" id="loanAmount" name="loanAmount" min="1000" step="1000" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="loanTerm">Loan Term (months)</label>
                                <select class="form-control" id="loanTerm" name="loanTerm" required>
                                    <option value="">-- Select Term --</option>
                                    <?php foreach ($loanTerms as $term) : ?>
                                        <option value="<?php echo $term; ?>"><?php echo $term; ?> months</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="interestRate">Interest Rate (%)</label>
                                <input type="number" class="form-control" id="interestRate" name="interestRate" step="0.1" value="5.5" required>
                            </div>
                            
                            <button type="submit" name="submitLoan" class="btn btn-primary">Submit Loan Application</button>
                        </form>
                    </div>
                </div>
                
                <!-- Recent Loans Card -->
                <div class="card">
                    <div class="card-header">
                        Recent Loan Applications
                    </div>
                    <div class="card-body">
                        <?php if (!empty($loans)) : ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Reference</th>
                                        <th>Client</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($loans as $loan) : ?>
                                        <tr>
                                            <td><?php echo $loan['reference_number']; ?></td>
                                            <td><?php echo $loan['client_name']; ?></td>
                                            <td><?php echo $loan['loan_type']; ?></td>
                                            <td>$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                            <td>
                                                <?php
                                                $statusClass = '';
                                                switch ($loan['status']) {
                                                    case 'approved':
                                                        $statusClass = 'badge-success';
                                                        break;
                                                    case 'pending':
                                                        $statusClass = 'badge-warning';
                                                        break;
                                                    case 'rejected':
                                                        $statusClass = 'badge-danger';
                                                        break;
                                                    case 'processing':
                                                        $statusClass = 'badge-info';
                                                        break;
                                                    default:
                                                        $statusClass = 'badge-primary';
                                                }
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst($loan['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else : ?>
                            <p>No loan applications found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // JavaScript for loan amount quick selection
        document.addEventListener('DOMContentLoaded', function() {
            const amountOptions = document.querySelectorAll('.loan-amount-option');
            const loanAmountInput = document.getElementById('loanAmount');
            
            amountOptions.forEach(option => {
                option.addEventListener('click', function() {
                    // Remove selected class from all options
                    amountOptions.forEach(opt => opt.classList.remove('selected'));
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    
                    // Set the loan amount input value
                    const amount = this.getAttribute('data-amount');
                    loanAmountInput.value = amount;
                });
            });
        });
    </script>
</body>
</html>
