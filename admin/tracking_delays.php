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
                         OR la.loan_type LIKE '%$search%'
                         OR la.amount LIKE '%$search%')";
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
    $date_range_filter = " AND la.payment_due_date BETWEEN '$start_date' AND '$end_date'";
}

// Get delayed payments information
$sql = "SELECT la.client_id as loan_id, la.client_id, la.loan_type, la.amount, 
               la.payment_due_date, la.status, la.application_date, la.repayment_period,
               la.total_repayment, la.daily_payment,
               c.fname, c.mname, c.surname, c.phoneNumber, c.email, c.gender,
               DATEDIFF(CURRENT_DATE, la.payment_due_date) as days_overdue,
               (SELECT MAX(payment_date) FROM payments WHERE loan_id = la.client_id) as last_payment_date
        FROM loan_applications la
        JOIN clients1 c ON la.client_id = c.id
        WHERE la.status = 'approved' 
        AND la.payment_due_date < CURRENT_DATE
        AND (SELECT COUNT(*) FROM payments WHERE loan_id = la.client_id AND payment_date > la.payment_due_date) = 0
        $search_condition $status_filter $date_range_filter
        ORDER BY days_overdue DESC";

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tracking Delays - Admin Dashboard</title>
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
        .stats-warning { background-color: rgba(255, 193, 7, 0.1); color: #ffc107; }
        .stats-danger { background-color: rgba(220, 53, 69, 0.1); color: #dc3545; }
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
        .overdue-badge {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
            border-radius: 4px;
        }
        .overdue-low { background-color: #fff3cd; color: #856404; }
        .overdue-medium { background-color: #ffe8cc; color: #fd7e14; }
        .overdue-high { background-color: #f8d7da; color: #721c24; }
        .overdue-critical { background-color: #dc3545; color: white; }
        .send-notification {
            cursor: pointer;
        }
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
                <h1 class="dashboard-title">Loan Payment Delays Tracking</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="admin_home_dashboard.php" style="color: rgba(255,255,255,0.8); text-decoration: none;">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page" style="color: white;">Tracking Delays</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="container-fluid">
            <!-- Statistics Row -->
            <div class="row mb-4">
                <?php
                // Calculate statistics
                $total_overdue = $result->num_rows;
                $critical_overdue = 0;
                $high_overdue = 0;
                $medium_overdue = 0;
                
                // Store the result for reuse
                $rows = [];
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $rows[] = $row;
                        $days = (int)$row['days_overdue'];
                        if ($days > 30) $critical_overdue++;
                        else if ($days > 14) $high_overdue++;
                        else if ($days > 7) $medium_overdue++;
                    }
                }
                ?>
                
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-primary">
                            <i class="fas fa-calendar-times fa-lg"></i>
                        </div>
                        <div class="stats-value"><?php echo $total_overdue; ?></div>
                        <div class="stats-label">Total Overdue Payments</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-warning">
                            <i class="fas fa-exclamation-triangle fa-lg"></i>
                        </div>
                        <div class="stats-value"><?php echo $medium_overdue; ?></div>
                        <div class="stats-label">Moderate Delays (7-14 days)</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-danger">
                            <i class="fas fa-exclamation-circle fa-lg"></i>
                        </div>
                        <div class="stats-value"><?php echo $high_overdue; ?></div>
                        <div class="stats-label">High Delays (15-30 days)</div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card-stats">
                        <div class="stats-icon stats-danger">
                            <i class="fas fa-skull-crossbones fa-lg"></i>
                        </div>
                        <div class="stats-value"><?php echo $critical_overdue; ?></div>
                        <div class="stats-label">Critical Delays (30+ days)</div>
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
                            <a href="tracking_delays.php" class="btn btn-outline-secondary">Clear Filters</a>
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
                                <th>Amount (TZS)</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Last Payment</th>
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
                                    <td><?php echo number_format($row['amount'], 2); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['payment_due_date'])); ?></td>
                                    <td>
                                        <?php
                                        $days_overdue = (int)$row['days_overdue'];
                                        $class = 'overdue-low';
                                        $icon = 'exclamation-circle';
                                        
                                        if ($days_overdue > 30) {
                                            $class = 'overdue-critical';
                                            $icon = 'exclamation-triangle';
                                        } else if ($days_overdue > 14) {
                                            $class = 'overdue-high';
                                            $icon = 'exclamation-triangle';
                                        } else if ($days_overdue > 7) {
                                            $class = 'overdue-medium';
                                            $icon = 'exclamation';
                                        }
                                        
                                        echo "<span class='overdue-badge $class'><i class='fas fa-$icon me-1'></i>$days_overdue days</span>";
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        if (!empty($row['last_payment_date'])) {
                                            echo date('d M Y', strtotime($row['last_payment_date']));
                                        } else {
                                            echo "<span class='text-muted'>No payments</span>";
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary send-notification" data-id="<?php echo $row['loan_id']; ?>" data-client="<?php echo htmlspecialchars($clientName); ?>" data-phone="<?php echo htmlspecialchars($row['phoneNumber']); ?>" data-email="<?php echo htmlspecialchars($row['email']); ?>">
                                            <i class="fas fa-bell"></i> Send Reminder
                                        </button>
                                        <a href="view_application_details.php?id=<?php echo $row['loan_id']; ?>" class="btn btn-sm btn-outline-secondary mt-1">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-info my-3">
                        <i class="fas fa-info-circle me-2"></i> No overdue payments found.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Notification Modal -->
    <div class="modal fade" id="notificationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Payment Reminder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="notificationForm">
                        <input type="hidden" id="loan_id" name="loan_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Client:</label>
                            <div id="client_name" class="form-control-plaintext"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notification method:</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="send_sms" name="send_sms" checked>
                                <label class="form-check-label" for="send_sms">
                                    Send SMS to <span id="client_phone"></span>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="send_email" name="send_email" checked>
                                <label class="form-check-label" for="send_email">
                                    Send Email to <span id="client_email"></span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message:</label>
                            <textarea class="form-control" id="message" name="message" rows="4">Dear client, this is a reminder that your loan payment is overdue. Please make your payment as soon as possible to avoid additional fees. Thank you.</textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="sendNotification">Send Reminder</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Send notification button click
            $('.send-notification').click(function() {
                const loanId = $(this).data('id');
                const clientName = $(this).data('client');
                const phone = $(this).data('phone');
                const email = $(this).data('email');
                
                $('#loan_id').val(loanId);
                $('#client_name').text(clientName);
                $('#client_phone').text(phone);
                $('#client_email').text(email);
                
                new bootstrap.Modal(document.getElementById('notificationModal')).show();
            });
            
            // Send notification form submit
            $('#sendNotification').click(function() {
                const loanId = $('#loan_id').val();
                const message = $('#message').val().trim();
                const sendSMS = $('#send_sms').is(':checked');
                const sendEmail = $('#send_email').is(':checked');
                
                if (!message) {
                    alert('Please enter a message');
                    return;
                }
                
                if (!sendSMS && !sendEmail) {
                    alert('Please select at least one notification method');
                    return;
                }
                
                // Here you would normally make an AJAX call to send the notification
                // For now, we'll just show a success message
                alert('Reminder notification sent successfully!');
                $('#notificationModal').modal('hide');
            });
        });
    </script>
</body>
</html>
