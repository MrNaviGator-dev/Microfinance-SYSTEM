<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Handle search and filters
$search_condition = "";
$status_filter = "";
$date_range_filter = "";

// Search functionality
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $search_condition = " AND (
                         c.fname LIKE '%$search%' 
                         OR c.surname LIKE '%$search%'
                         OR c.phoneNumber LIKE '%$search%'
                         OR c.email LIKE '%$search%'
                         OR la.loan_type LIKE '%$search%')";
}

// Status filter
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    $status_filter = " AND la.status = '$status'";
}

// Date range filter
if (isset($_GET['start_date']) && !empty($_GET['start_date']) && isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $start_date = mysqli_real_escape_string($conn, $_GET['start_date']);
    $end_date = mysqli_real_escape_string($conn, $_GET['end_date']);
    $date_range_filter = " AND la.approval_date BETWEEN '$start_date' AND '$end_date'";
}

// Get remaining balance data
$sql = "SELECT la.client_id as loan_id, la.client_id, la.loan_type, la.amount as total_loan, 
               la.payment_due_date, la.status, la.application_date as approval_date, 
               la.repayment_period, la.total_repayment, la.daily_payment,
               c.fname, c.mname, c.surname, c.phoneNumber, c.email, c.gender,
               COALESCE(SUM(p.amount), 0) as amount_paid
        FROM loan_applications la
        JOIN clients1 c ON la.client_id = c.id
        LEFT JOIN payments p ON la.client_id = p.loan_id
        WHERE la.status = 'approved' 
        $search_condition $status_filter $date_range_filter
        GROUP BY la.client_id
        ORDER BY la.application_date DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Error executing query: " . $conn->error);
}

// Get admin name for display
$adminName = "";
if (!empty($_SESSION['Admin'])) {
    $email = $_SESSION['Admin'];
    $query = "SELECT fname, lname FROM team_members WHERE email = '$email'";
    $adminResult = mysqli_query($conn, $query);

    if ($adminResult && mysqli_num_rows($adminResult) > 0) {
        $row = mysqli_fetch_assoc($adminResult);
        $adminName = $row['fname'] . " " . $row['lname'];
    }
}

// Calculate total statistics
$total_loans = 0;
$total_loan_amount = 0;
$total_paid = 0;
$total_remaining = 0;

// Store the result for reuse
$rows = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Calculate remaining amount
        $row['remaining_balance'] = $row['total_loan'] - $row['amount_paid'];
        $row['payment_percentage'] = ($row['total_loan'] > 0) ? ($row['amount_paid'] / $row['total_loan'] * 100) : 0;
        
        // Update totals
        $total_loans++;
        $total_loan_amount += $row['total_loan'];
        $total_paid += $row['amount_paid'];
        $total_remaining += $row['remaining_balance'];
        
        $rows[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remaining Balance - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background-color: #f5f5f5; }
        .header {
            background-color: #00008B;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,139,0.2);
        }
        .title { flex: 1; text-align: center; }
        .title h1 { margin: 0; font-size: 24px; }
        .dashboard-header {
            background: linear-gradient(135deg, #00008B, #4169E1);
            padding: 2rem 0;
            margin-bottom: 2rem;
            color: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .dashboard-title {
            font-size: 1.75rem;
            font-weight: 600;
            margin: 0;
        }
        .table-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
            overflow-x: auto;
            min-width: 100%;
        }
        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }
        .table thead th {
            background-color: #f8f9fa;
            border-bottom: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 1rem;
            white-space: nowrap;
        }
        .table td {
            padding: 0.75rem 1rem;
            vertical-align: middle;
        }
        .welcome-bar {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        .welcome-avatar {
            width: 40px;
            height: 40px;
            background-color: #4169E1;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 1rem;
        }
        .welcome-text {
            font-size: 1rem;
            color: #333;
        }
        .main-content {
            padding: 30px;
            margin-left: 260px; /* Same as sidebar width */
        }
        .btn-primary {
            background-color: #00008B;
            border-color: #00008B;
        }
        .btn-primary:hover {
            background-color: #4169E1;
            border-color: #4169E1;
        }
        .filter-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .card-stats {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease;
        }
        .card-stats:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .stats-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        .stats-primary { background-color: rgba(65, 105, 225, 0.1); color: #4169E1; }
        .stats-success { background-color: rgba(40, 167, 69, 0.1); color: #28a745; }
        .stats-warning { background-color: rgba(255, 193, 7, 0.1); color: #ffc107; }
        .stats-info { background-color: rgba(23, 162, 184, 0.1); color: #17a2b8; }
        .stats-value {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        .stats-label {
            font-size: 0.875rem;
            color: #6c757d;
            font-weight: 500;
        }
        .progress {
            height: 10px;
            border-radius: 5px;
            margin-top: 0.5rem;
            margin-bottom: 0.5rem;
        }
        .progress-bar {
            background-color: #4169E1;
        }
        .payment-status {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
            border-radius: 4px;
            white-space: nowrap;
        }
        .payment-status-low { background-color: #f8d7da; color: #721c24; }
        .payment-status-medium { background-color: #fff3cd; color: #856404; }
        .payment-status-high { background-color: #d1e7dd; color: #0f5132; }
        .payment-status-complete { background-color: #28a745; color: white; }
    </style>
</head>
<body>
    <header class="header">
        <div class="title">
            <h1>Loan Management System</h1>
            <h2>Admin Dashboard</h2>
        </div>
    </header>

    <?php include_once('admin_sidebar.php'); ?>

    <main class="main-content">
        <div class="welcome-bar">
            <div class="welcome-avatar"><?php echo substr($adminName, 0, 1); ?></div>
            <span class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($adminName); ?></strong>!</span>
        </div>

        <div class="dashboard-header">
            <div class="container-fluid">
                <h1 class="dashboard-title">Remaining Balance Management</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="admin_home_dashboard.php" style="color: rgba(255,255,255,0.8); text-decoration: none;">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page" style="color: white;">Remaining Balance</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container-fluid">
            <!-- Statistics Row -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-primary">
                            <i class="fas fa-file-invoice-dollar fa-lg"></i>
                        </div>
                        <div class="stats-value"><?php echo $total_loans; ?></div>
                        <div class="stats-label">Active Loans</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-info">
                            <i class="fas fa-money-bill-wave fa-lg"></i>
                        </div>
                        <div class="stats-value">TZS <?php echo number_format($total_loan_amount, 0); ?></div>
                        <div class="stats-label">Total Loan Amount</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-success">
                            <i class="fas fa-hand-holding-usd fa-lg"></i>
                        </div>
                        <div class="stats-value">TZS <?php echo number_format($total_paid, 0); ?></div>
                        <div class="stats-label">Total Paid</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-warning">
                            <i class="fas fa-balance-scale fa-lg"></i>
                        </div>
                        <div class="stats-value">TZS <?php echo number_format($total_remaining, 0); ?></div>
                        <div class="stats-label">Remaining Balance</div>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-container">
                <form action="" method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Search by name, phone, email..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label">Loan Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="approved" <?php echo (isset($_GET['status']) && $_GET['status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                            <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="rejected" <?php echo (isset($_GET['status']) && $_GET['status'] == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo isset($_GET['start_date']) ? htmlspecialchars($_GET['start_date']) : ''; ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo isset($_GET['end_date']) ? htmlspecialchars($_GET['end_date']) : ''; ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                    </div>
                    <?php if(isset($_GET['search']) || isset($_GET['status']) || isset($_GET['start_date']) || isset($_GET['end_date'])): ?>
                        <div class="col-12 mt-2">
                            <a href="remaining_balance.php" class="btn btn-outline-secondary">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Results Table -->
            <div class="table-container">
                <?php if(count($rows) > 0): ?>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Client Name</th>
                                <th>Contact</th>
                                <th>Loan Type</th>
                                <th>Total Loan (TZS)</th>
                                <th>Amount Paid (TZS)</th>
                                <th>Remaining (TZS)</th>
                                <th>Payment Progress</th>
                                <th>Due Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($rows as $row): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $clientName = trim($row['fname'] . ' ' . $row['mname'] . ' ' . $row['surname']);
                                        echo htmlspecialchars($clientName);
                                        ?>
                                    </td>
                                    <td>
                                        <i class="fas fa-phone-alt text-primary me-1"></i> <?php echo htmlspecialchars($row['phoneNumber']); ?><br>
                                        <i class="fas fa-envelope text-secondary me-1"></i> <?php echo htmlspecialchars($row['email']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['loan_type']); ?></td>
                                    <td><?php echo number_format($row['total_loan'], 2); ?></td>
                                    <td><?php echo number_format($row['amount_paid'], 2); ?></td>
                                    <td><?php echo number_format($row['remaining_balance'], 2); ?></td>
                                    <td>
                                        <?php
                                        $percentage = round($row['payment_percentage']);
                                        $statusClass = 'payment-status-low';
                                        $statusText = 'Initial Stage';
                                        
                                        if ($percentage >= 100) {
                                            $statusClass = 'payment-status-complete';
                                            $statusText = 'Completed';
                                        } elseif ($percentage >= 75) {
                                            $statusClass = 'payment-status-high';
                                            $statusText = 'Advanced';
                                        } elseif ($percentage >= 40) {
                                            $statusClass = 'payment-status-medium';
                                            $statusText = 'Progressing';
                                        }
                                        ?>
                                        <div class="d-flex align-items-center">
                                            <div class="me-2" style="width: 60%;">
                                                <div class="progress">
                                                    <div class="progress-bar" role="progressbar" style="width: <?php echo $percentage; ?>%" aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>
                                            <span class="payment-status <?php echo $statusClass; ?>"><?php echo $percentage; ?>% (<?php echo $statusText; ?>)</span>
                                        </div>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($row['payment_due_date'])); ?></td>
                                    <td>
                                        <a href="record_payment.php?id=<?php echo $row['loan_id']; ?>" class="btn btn-sm btn-success mb-1">
                                            <i class="fas fa-plus-circle"></i> Record Payment
                                        </a>
                                        <a href="view_payment_history.php?id=<?php echo $row['loan_id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-history"></i> Payment History
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-info my-3">
                        <i class="fas fa-info-circle me-2"></i> No loan records found.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
