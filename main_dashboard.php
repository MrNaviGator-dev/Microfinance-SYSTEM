<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");


session_start();

// Check kama user yupo kwenye session
if (!isset($_SESSION['worker'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}




// Unganisha na database "2025"

$conn = mysqli_connect("localhost", "root", "", "2025");

if (!$conn) {

    die("Connection failed: " . mysqli_connect_error());

}



$worker_id = $_SESSION['worker'];

// Initialize variables
$totalClients = 0;
$activeLoans = 0;
$pendingLoans = 0;
$totalPayments = 0;
$rejectedLoans = 0;

// Fetch total number of clients
$clientsQuery = "SELECT COUNT(DISTINCT id) as total_clients FROM clients1";
if ($result = mysqli_query($conn, $clientsQuery)) {
    $row = mysqli_fetch_assoc($result);
    $totalClients = $row['total_clients'];
}

// Fetch active loans
$activeQuery = "SELECT COUNT(*) as active_count FROM loan_applications WHERE LOWER(status) = 'approved'";
if ($result = mysqli_query($conn, $activeQuery)) {
    $row = mysqli_fetch_assoc($result);
    $activeLoans = $row['active_count'];
}

// Fetch pending loans
$pendingQuery = "SELECT COUNT(*) as pending_count FROM loan_applications WHERE LOWER(status) = 'pending'";
if ($result = mysqli_query($conn, $pendingQuery)) {
    $row = mysqli_fetch_assoc($result);
    $pendingLoans = $row['pending_count'];
}

// Fetch total payments
$paymentsQuery = "SELECT COALESCE(SUM(amount), 0) as total_amount FROM loan_applications WHERE LOWER(status) = 'approved'";
if ($result = mysqli_query($conn, $paymentsQuery)) {
    $row = mysqli_fetch_assoc($result);
    $totalPayments = $row['total_amount'];
}

// Fetch rejected applications
$rejectedQuery = "SELECT COUNT(*) as rejected_count FROM loan_applications WHERE LOWER(status) = 'rejected'";
if ($result = mysqli_query($conn, $rejectedQuery)) {
    $row = mysqli_fetch_assoc($result);
    $rejectedLoans = $row['rejected_count'];
}

// Fetch remaining balance (total loan amount - total payments)
$remainingBalanceQuery = "SELECT 
    COALESCE(SUM(CASE 
        WHEN LOWER(status) = 'approved' THEN amount 
        ELSE 0 
    END), 0) - 
    COALESCE((SELECT SUM(amount) FROM payments), 0) as remaining_balance 
FROM loan_applications";
$remainingBalance = 0;
if ($result = mysqli_query($conn, $remainingBalanceQuery)) {
    $row = mysqli_fetch_assoc($result);
    $remainingBalance = $row['remaining_balance'];
}

// Fetch total collections (sum of all payments)
$totalCollectionsQuery = "SELECT COALESCE(SUM(amount), 0) as total_collections FROM payments";
$totalCollections = 0;
if ($result = mysqli_query($conn, $totalCollectionsQuery)) {
    $row = mysqli_fetch_assoc($result);
    $totalCollections = $row['total_collections'];
}

// Query ya kuchukua first_name na last_name kutoka table "team_members"

$query = "SELECT fname, lname FROM team_members WHERE id = '$worker_id'";

$result = mysqli_query($conn, $query);



if (mysqli_num_rows($result) > 0) {

    $user = mysqli_fetch_assoc($result);

    $first_name = $user['fname'];

    $last_name = $user['lname'];

} else {

    $first_name = "User";

    $last_name = "Found";

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Loan Management System - User Portal</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>

        * {

            margin: 0;

            padding: 0;

            box-sizing: border-box;

            font-family: 'Times New Roman', Times, serif;

        }

        body {

            background-color: #f5f5f5;

        }

        .header {
            background-color: #00008B;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,139,0.2);
        }

        .logo img {

            width: 80px;

            margin-right: 10px;

        }

        .title {

            flex: 1;

            text-align: center;

        }

        .title h1 {

            margin: 0;

            font-size: 24px;

        }

        .title h2 {

            margin: 0;

            font-size: 16px;

        }

        .search-profile {

            display: flex;

            align-items: center;

        }

        form {

            display: flex;

            align-items: center;

        }

        form input {

            padding: 8px;

            margin-right: 10px;

            border-radius: 5px;

            border: none;

            outline: none;

        }

        form button {
            background: linear-gradient(135deg, #1e90ff, #4169E1);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            cursor: pointer;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 3px 8px rgba(30,144,255,0.2);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        form button i {
            font-size: 16px;
        }

        form button span {
            margin-left: 4px;
            font-weight: 500;
        }

        form button:hover {
            background: linear-gradient(135deg, #1a7fef, #3658d0);
            box-shadow: 0 5px 12px rgba(30,144,255,0.3);
            transform: translateY(-1px);
        }

        form button:active {
            transform: translateY(0);
            box-shadow: 0 2px 6px rgba(30,144,255,0.2);
        }

        .search-container {
            position: relative;
            width: 300px;
        }

        .search-input {
            width: 100%;
            padding: 12px 40px 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
        }

        .search-input:focus {
            border-color: #1e90ff;
            box-shadow: 0 3px 8px rgba(30,144,255,0.1);
            outline: none;
        }

        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #1e90ff;
            cursor: pointer;
            font-size: 16px;
            transition: color 0.2s ease;
        }

        .search-icon:hover {
            color: #0056b3;
        }

        .profile-info {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-left: 15px;
            position: relative;
            cursor: pointer;
        }

        .profile-top {
            position: relative;
            display: inline-block;
        }

        .dropdown-icon {
            position: absolute;
            top: -2px;
            right: -8px;
            background: rgba(255, 255, 255, 0.2);
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 8px;
            color: white;
            transition: all 0.3s ease;
        }

        .profile-info:hover .dropdown-icon {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(180deg);
        }

        .profile-dropdown {
            position: absolute;
            top: 100%;
            right: -20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            min-width: 180px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.3s ease;
            margin-top: 10px;
            z-index: 1000;
        }

        .profile-info:hover .profile-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .profile-dropdown-content {
            padding: 8px 0;
        }

        .profile-dropdown a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #333;
            text-decoration: none;
            transition: background 0.2s;
            font-size: 14px;
        }

        .profile-dropdown a:hover {
            background: #f8f9fa;
        }

        .profile-dropdown a i {
            margin-right: 12px;
            font-size: 16px;
            width: 20px;
            text-align: center;
        }

        .profile-dropdown a.logout-link {
            color: #dc2626;
        }

        .profile-dropdown a.logout-link i {
            color: #dc2626;
        }

        .profile-dropdown a.logout-link:hover {
            background: #fef2f2;
        }

        .profile-dropdown:before {
            content: '';
            position: absolute;
            top: -5px;
            right: 25px;
            width: 10px;
            height: 10px;
            background: white;
            transform: rotate(45deg);
            box-shadow: -2px -2px 5px rgba(0,0,0,0.04);
        }

        .profile-info .profile-letter {
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 600;
            color: white;
            text-transform: uppercase;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .profile-info:hover .profile-letter {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .profile-info .profile-name {

            margin-top: 5px;

            font-size: 16px;

            color: white;

        }

        .container {

            display: flex;

            min-height: calc(100vh - 90px);

        }

        .sidebar {

            width: 250px;

            background-color: white;

            border-right: 1px solid #ddd;

            padding: 15px 0;

        }

        .sidebar-menu {

            list-style: none;

        }

        .sidebar-menu li a {

            text-decoration: none;

            color: #555;

            display: block;

            padding: 12px 20px;

            transition: background 0.3s ease-in-out;

        }

        .sidebar-menu li a:hover {

            background-color: #d0e2ff;

            color: black;

            border-radius: 5px;

        }

        .sidebar-menu li a[href="logout.php"]:hover {

            background-color: #ff4d4d;

            color: white;

        }

        .submenu {

            display: none;

            padding-left: 0;

            background-color: #f9f9f9;

        }

        .submenu li a {

            display: block;

            padding: 12px 20px;

            background-color: white;

            transition: background 0.3s ease-in-out;

            border-radius: 5px;

        }

        .submenu li a:hover {

            background-color: #d0e2ff;

            color: black;

        }

        .main-content {
    flex: 1;
    padding: 20px;
}

.welcome-bar {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    background: white;
    color: #00008B;
    padding: 18px 30px;
    border-radius: 10px;
    margin-bottom: 28px;
    box-shadow: 0 2px 8px rgba(0,0,139,0.1);
    font-size: 1.2rem;
    text-align: center;
    border: 2px solid #00008B;
}
.welcome-letter {
    width: 45px;
    height: 45px;
    background: rgba(0, 0, 139, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: 600;
    color: #00008B;
    text-transform: uppercase;
    transition: all 0.3s ease;
}

.welcome-bar:hover .welcome-letter {
    background: rgba(0, 0, 139, 0.15);
    transform: scale(1.05);
}
.welcome-text {
    font-size: 1.15rem;
    font-weight: 500;
    color: #00008B;
}
@media (max-width: 600px) {
    .welcome-bar {
        flex-direction: column;
        padding: 14px 10px;
        font-size: 1rem;
    }
    .welcome-bar i {
        font-size: 1.6rem;
    }
    .welcome-text {
        font-size: 1rem;
    }
}


        .active {

            display: block;

        }

        .icon {

            margin-right: 8px;

        }

        .dashboard-cards {
            display: flex;
            flex-direction: column;
            gap: 25px;
            margin-top: 25px;
        }

        .card-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
        }

        .card-row.second-row {
            grid-template-columns: repeat(3, 1fr);
        }

        .card {
            background: linear-gradient(145deg, #ffffff, #f9f9f9);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            text-decoration: none;
            color: #333;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .card:before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0) 70%);
            transition: all 0.5s ease;
            transform: rotate(45deg);
        }

        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.12);
        }

        .card:hover:before {
            transform: scale(1.2) rotate(60deg);
            opacity: 0.5;
        }

        .card-icon {
            font-size: 40px;
            margin-bottom: 18px;
            color: #1e90ff;
            transition: all 0.3s ease;
        }

        .card:hover .card-icon {
            transform: scale(1.1);
            color: #0056b3;
        }

        .card h3 {
            margin-bottom: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .card p {
            font-size: 1.8rem;
            font-weight: 700;
            color: #34495e;
        }

        /* Unique card styles */
        .card.active-loans {
            background: linear-gradient(145deg, #e0f7fa, #b2ebf2);
        }
        .card.active-loans .card-icon { color: #00796b; }
        .card.active-loans h3 { color: #004d40; }
        .card.active-loans p { color: #004d40; }

        .card.total-clients {
            background: linear-gradient(145deg, #e3f2fd, #bbdefb);
        }
        .card.total-clients .card-icon { color: #1976d2; }
        .card.total-clients h3 { color: #0d47a1; }
        .card.total-clients p { color: #0d47a1; }

        .card.pending-approvals {
            background: linear-gradient(145deg, #fff3e0, #ffe0b2);
        }
        .card.pending-approvals .card-icon { color: #f57c00; }
        .card.pending-approvals h3 { color: #e65100; }
        .card.pending-approvals p { color: #e65100; }

        .card.rejected-applications {
            background: linear-gradient(145deg, #ffebee, #ffcdd2);
        }
        .card.rejected-applications .card-icon { color: #d32f2f; }
        .card.rejected-applications h3 { color: #b71c1c; }
        .card.rejected-applications p { color: #b71c1c; }


       a.card {

       text-decoration: none;

       display: block;

       color: white;

      }





            /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100vh;
            background-color: rgba(0,0,0,0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-content {
            background-color: #ffffff;
            padding: 35px;
            border-radius: 12px;
            width: 90%;
            max-width: 380px;
            position: relative;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            transform: translateY(-10px);
            animation: modalSlideIn 0.3s ease forwards;
        }

        @keyframes modalSlideIn {
            to {
                transform: translateY(0);
            }
        }

        .close-modal {
            position: absolute;
            right: 15px;
            top: 15px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #666;
            transition: color 0.3s ease;
            line-height: 1;
        }

        .close-modal:hover {
            color: #000;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }

        .form-group input:focus {
            border-color: #00008B;
            outline: none;
        }

        .password-btn {
            background-color: #00008B;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .password-btn:hover {
            background-color: #000066;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
            text-align: center;
            font-weight: 500;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .password-requirements {
            font-size: 13px;
            color: #666;
            margin-top: 6px;
            margin-bottom: 15px;
        }

        /* Notification Alert Styles */
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: 1px solid transparent;
            border-radius: 8px;
            font-size: 1rem;
            text-align: center;
            font-weight: 500;
            animation: fadeIn 0.5s ease-out;
        }

        .alert-success {
            color: #0f5132;
            background-color: #d1e7dd;
            border-color: #badbcc;
        }

        .alert-danger {
            color: #842029;
            background-color: #f8d7da;
            border-color: #f5c2c7;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

    </style>

</head>

<body>

<header class="header">

    <div class="logo">

        <img src="images/" alt="">

    </div>

    <div class="title">

        <h1>Loan Management System</h1>

        <h2>Staffs Portal</h2>

    </div>

    <div class="search-profile">

        <!-- SEARCH FORM START -->

        <form action="search.php" method="GET">
            <div class="search-container">
                <input type="text" name="query" class="search-input" placeholder="Search clients" required>
                <i class="fas fa-search search-icon" onclick="this.closest('form').submit()"></i>
            </div>

        </form>

        <!-- SEARCH FORM END -->

        <div class="profile-info">
            <div class="profile-top">
                <div class="profile-letter"><?php echo strtoupper(substr($first_name, 0, 1)); ?></div>
                <i class="fas fa-chevron-down dropdown-icon"></i>
            </div>
            <div class="profile-name"><?php echo htmlspecialchars($first_name . " " . $last_name); ?></div>
            <div class="profile-dropdown">
                <div class="profile-dropdown-content">
                    <a href="main_dashboard.php"><i class="fas fa-th-large" style="color: #1e90ff;"></i>Main Dashboard</a>
                    <a href="#" onclick="openPasswordModal()"><i class="fas fa-key" style="color: #ffa500;"></i>Change Password</a>
                    <a href="home_loan_dashboard.php" class="logout-link"><i class="fas fa-sign-out-alt"></i>Logout</a>
                </div>
            </div>
        </div>

    </div>

</header>



<div class="container">

    <div class="sidebar">

        <ul class="sidebar-menu">

            <li><a href="#"><i class="fas fa-home icon"></i> Dashboard</a></li>

            <li class="loan-menu">

                <a href="#"><i class="fas fa-address-book icon"></i> Clients Information <i class="fas fa-chevron-down"></i></a>

                <ul class="submenu">

                    <li><a href="register.php"><i class="fas fa-user-circle icon"></i> Personal Information</a></li>

                    
                    <li><a href="upload.php"><i class="fas fa-file-contract icon"></i> Required Documents</a></li>

                  

                    <li><a href="view.php"><i class="fas fa-eye icon"></i> View Details</a></li>

                </ul>

            </li>

            <li><a href="kin_inf.php"><i class="fas fa-users icon"></i> Guarantor Information</a></li>
            
            <li><a href="collateral.php"><i class="fas fa-clipboard-list icon"></i> Customers Collateral</a></li>

            <li class="loan-menu">

                <a href="#"><i class="fas fa-money-bill-wave icon"></i> Loans Disbursement <i class="fas fa-chevron-down"></i></a>

                <ul class="submenu">

                    <li><a href="apply_for_loan.php"><i class="fas fa-plus-circle icon"></i> Apply for Loans</a></li>

                    

                  <!-- ?  <li><a href="calculator.php"><i class="fas fa-calculator icon"></i> Calculator</a></li> -->
                    <li><a href="view_loans.php"><i class="fas fa-eye icon"></i> View Details</a></li>

                </ul>

            </li>

            <!-- <li class="loan-menu"> -->

                <!-- <a href="#"><i class="fas fa-money-check-alt icon"></i> Receive Loan <i class="fas fa-chevron-down"></i></a> -->

                <!-- <ul class="submenu"> -->

                    <!-- <li><a href="receipts_dashboard.php"><i class="fas fa-receipt icon"></i> Receipts</a></li> -->

                <!-- </ul> -->

            <!-- </li> -->

            <li><a href="payment_schedule.php"><i class="fas fa-calendar-alt icon"></i> Payment Schedule </a></li>
            <!-- <li><a href="track_payments.php"><i class="fas fa-money-check-alt icon"></i> ControlNo Payments </a></li> -->


            <li><a href="tracking_delays.php"><i class="fas fa-exclamation-circle icon"></i> Tracking Delays </a></li>

            <li><a href="remaining_balance.php"><i class="fas fa-wallet icon"></i> Reports</a></li>

            <!-- <li><a href="generate_report.php"><i class="fas fa-print icon"></i> Generate Report</a></li> -->

            <li><a href="logout.php"><i class="fas fa-sign-out-alt icon"></i> Logout</a></li>

        </ul>

    </div>

    <main class="main-content">

        <?php
        if (isset($_SESSION['success_message'])) {
            echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['success_message']) . '</div>';
            unset($_SESSION['success_message']);
        }
        if (isset($_SESSION['error_message'])) {
            echo '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> ' . htmlspecialchars($_SESSION['error_message']) . '</div>';
            unset($_SESSION['error_message']);
        }
        ?>
        <div class="welcome-bar">
                <div class="welcome-letter"><?php echo strtoupper(substr($first_name, 0, 1)); ?></div>
            <span class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($first_name . " " . $last_name); ?></strong>!</span>
        </div>

        <div class="dashboard-cards">
            <div class="card-row">
                <a href="" class="card active-loans">
                    <i class="fas fa-check-circle card-icon"></i>
                    <h3>Active Loans</h3>
                    <p><?php echo number_format($activeLoans); ?></p>
                </a>

                <a href="" class="card total-clients">
                    <i class="fas fa-users card-icon"></i>
                    <h3>Total Clients</h3>
                    <p><?php echo number_format($totalClients); ?></p>
                </a>

                <a href="" class="card pending-approvals">
                    <i class="fas fa-clock card-icon"></i>
                    <h3>Pending Approvals</h3>
                    <p><?php echo number_format($pendingLoans); ?></p>
                </a>

                <a href="" class="card rejected-applications">
                    <i class="fas fa-times-circle card-icon"></i>
                    <h3>Rejected Applications</h3>
                    <p><?php echo number_format($rejectedLoans); ?></p>
                </a>
            </div>
            <div class="card-row second-row">
                <a href="" class="card">
                    <i class="fas fa-money-bill-wave card-icon"></i>
                    <h3>Total Amount Disbursed</h3>
                    <p>Tshs <?php echo number_format($totalPayments, 2); ?></p>
                </a>

                <a href="" class="card">
                    <i class="fas fa-money-bill-wave card-icon remaining"></i>
                    <h3>Remaining Balance</h3>
                    <p>Tshs <?php echo number_format($remainingBalance, 2); ?></p>
                </a>

                <a href="" class="card">
                    <i class="fas fa-hand-holding-usd card-icon collections"></i>
                    <h3>Total Collections</h3>
                    <p>Tshs <?php echo number_format($totalCollections, 2); ?></p>
                </a>
            </div>
        </div>

    </main>

</div>



<script>

    document.querySelectorAll(".loan-menu > a").forEach(menu => {

        menu.addEventListener("click", function(event) {

            event.preventDefault();

            let submenu = this.nextElementSibling;

            submenu.classList.toggle("active");



            const chevron = this.querySelector(".fas.fa-chevron-down");

            if (chevron) {

                chevron.classList.toggle("fa-chevron-up");

            }

        });

    });

</script>

    <!-- Change Password Modal -->
    <div id="passwordModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close-modal" onclick="closePasswordModal()">&times;</span>
            <h2 style="margin-bottom: 30px; color: #00008B; text-align: center; font-size: 22px; font-weight: 600;">Change Password</h2>
            <div id="passwordMessage" style="display: none;" class="message"></div>
            <form id="passwordForm" onsubmit="return changePassword(event)">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required>
                    <div class="password-requirements">Password must be Strong.</div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="password-btn">Change Password</button>
            </form>
        </div>
    </div>

    <script>
    function openPasswordModal() {
        document.getElementById('passwordModal').style.display = 'block';
        document.getElementById('passwordMessage').style.display = 'none';
        document.getElementById('passwordForm').reset();
    }

    function closePasswordModal() {
        document.getElementById('passwordModal').style.display = 'none';
    }

    function showMessage(message, type) {
        const messageDiv = document.getElementById('passwordMessage');
        messageDiv.textContent = message;
        messageDiv.className = 'message ' + type;
        messageDiv.style.display = 'block';
    }

    function changePassword(event) {
        event.preventDefault();
        
        const currentPassword = document.getElementById('current_password').value;
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;

        if (newPassword.length < 8) {
            showMessage('Password must be at least 8 characters long', 'error');
            return false;
        }

        if (newPassword !== confirmPassword) {
            showMessage('New passwords do not match', 'error');
            return false;
        }

        // Send password change request
        fetch('change_password_ajax.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'current_password=' + encodeURIComponent(currentPassword) +
                  '&new_password=' + encodeURIComponent(newPassword) +
                  '&confirm_password=' + encodeURIComponent(confirmPassword)
        })
        .then(response => response.json())
        .then(data => {
            showMessage(data.message, data.status);
            if (data.status === 'success') {
                setTimeout(() => {
                    closePasswordModal();
                }, 2000);
            }
        })
        .catch(error => {
            showMessage('An error occurred. Please try again.', 'error');
        });

        return false;
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target == document.getElementById('passwordModal')) {
            closePasswordModal();
        }
    }
    </script>
</body>

</html>


