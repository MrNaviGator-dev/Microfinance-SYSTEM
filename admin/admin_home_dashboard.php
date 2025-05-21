<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

$adminName = "";

// Initialize variables
$totalClients = 0;
$activeLoans = 0;
$pendingLoans = 0;
$totalPayments = 0;
$totalCollections = 0;
$remainingBalance = 0;

// Fetch total clients
$clientsQuery = "SELECT COUNT(DISTINCT id) as total FROM clients1";
if ($result = mysqli_query($conn, $clientsQuery)) {
    $row = mysqli_fetch_assoc($result);
    $totalClients = $row['total'];
}

// Fetch active loans
$activeQuery = "SELECT COUNT(*) as active FROM loan_applications WHERE LOWER(status) = 'approved'";
if ($result = mysqli_query($conn, $activeQuery)) {
    $row = mysqli_fetch_assoc($result);
    $activeLoans = $row['active'];
}

// Fetch loan status counts
$statusQuery = "SELECT 
    SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN LOWER(status) = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM loan_applications";
if ($result = mysqli_query($conn, $statusQuery)) {
    $row = mysqli_fetch_assoc($result);
    $pendingLoans = $row['pending'];
    $rejectedLoans = $row['rejected'];
}

// Fetch total approved loan amounts
$paymentsQuery = "SELECT COALESCE(SUM(amount), 0) as total FROM loan_applications WHERE LOWER(status) = 'approved'";
if ($result = mysqli_query($conn, $paymentsQuery)) {
    $row = mysqli_fetch_assoc($result);
    $totalPayments = $row['total'];
}

// Fetch total collections (payments received)
$collectionsQuery = "SELECT COALESCE(SUM(amount), 0) as total FROM payments";
if ($result = mysqli_query($conn, $collectionsQuery)) {
    $row = mysqli_fetch_assoc($result);
    $totalCollections = $row['total'];
}

// Calculate remaining balance
$remainingBalance = $totalPayments - $totalCollections;

// Get admin name
if (!empty($_SESSION['Admin'])) {
    $email = $_SESSION['Admin'];
    $query = "SELECT fname, lname FROM team_members WHERE email = '$email'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $adminName = $row['fname'] . " " . $row['lname'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management System - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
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
        .search-container {
            display: flex;
            align-items: center;
            position: relative;
            margin-right: 20px;
        }

        .search-input {
            padding: 10px 15px 10px 40px;
            border: 2px solid #4169E1;
            border-radius: 25px;
            width: 250px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: #00008B;
            box-shadow: 0 0 8px rgba(0, 0, 139, 0.2);
            outline: none;
        }

        .search-icon-btn {
            position: absolute;
            left: 2px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            padding: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 50%;
        }

        .search-icon-btn:hover {
            background-color: rgba(65, 105, 225, 0.1);
        }

        .search-icon {
            color: #4169E1;
            font-size: 16px;
        }

        form button {
            background-color: #1e90ff;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            color: white;
            font-size: 16px;
        }
        form button:hover {
            background-color: #0056b3;
        }
        .logo img {
            width: 80px;
            margin-right: 10px;
        }
        .title { flex: 1; text-align: center; }
        .title h1 { margin: 0; font-size: 24px; }
        .title h2 { margin: 0; font-size: 16px; }
        .search-profile { display: flex; align-items: center; }
        form { display: flex; align-items: center; }
        form input {
            padding: 8px;
            margin-right: 10px;
            border-radius: 5px;
            border: none;
            outline: none;
        }
        .search-profile .profile-info {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-left: 15px;
            cursor: pointer;
        }

        .profile-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 10px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.15);
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }

        .profile-info:hover .profile-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #333;
            text-decoration: none;
            transition: all 0.2s ease;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        .dropdown-item i {
            font-size: 18px;
            color: #2c699a;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
            background: rgba(44, 105, 154, 0.05);
        }

        .dropdown-item:hover i {
            transform: translateX(3px);
        }

        .dropdown-item.logout {
            color: #e76f51;
        }

        .dropdown-item.logout i {
            color: #e76f51;
        }
        .profile-avatar {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 600;
            color: white;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .profile-info .profile-name {
            font-size: 14px;
            color: white;
            opacity: 0.9;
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
        .sidebar-menu { list-style: none; }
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
        .main-content { flex: 1; padding: 20px; }
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        .welcome-bar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .welcome-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #2c699a, #48829e);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 22px;
            font-weight: 600;
            color: white;
            text-transform: uppercase;
            box-shadow: 0 4px 15px rgba(44, 105, 154, 0.2);
        }
        .welcome-text {
            font-size: 18px;
            color: #333;
        }
        .welcome-text strong {
            color: #2c699a;
            font-weight: 600;
        }
        @media (max-width: 600px) {
            .welcome-bar {
                flex-direction: column;
                padding: 14px 10px;
                font-size: 1rem;
            }
            .welcome-bar i { font-size: 1.6rem; }
            .welcome-text { font-size: 1rem; }
        }
        .active { display: block; }
        .icon { margin-right: 8px; }
        .chart-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin: 20px auto;
            max-width: 600px;
            height: 400px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .chart-container h3 {
            font-size: 24px;
            color: #333;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
        }

        .chart-wrapper {
            width: 100%;
            height: 500px;
            position: relative;
        }
    </style>
</head>
<body>
    <header class="header">
        
        </div>
        <div class="title">
            <h1>Loan Management System</h1>
            <h2>Admin dashboard</h2>
        </div>
        <div class="search-profile">
            <form action="search.php" method="GET" class="search-container">
                <button type="submit" class="search-icon-btn">
                    <i class="fas fa-search search-icon"></i>
                </button>
                <input type="text" name="query" class="search-input" placeholder="Search clients or loans..." required>
            </form>
            <div class="profile-info">
                <div class="profile-avatar"><?php echo substr($adminName, 0, 1); ?></div>
                <span class="profile-name">
                    <?php echo htmlspecialchars($adminName); ?>
                    <i class="fas fa-chevron-down ms-2" style="font-size: 12px; opacity: 0.7;"></i>
                </span>
                <div class="profile-dropdown">
                    <a href="admin_home_dashboard.php" class="dropdown-item">
                        <i class="fas fa-th-large"></i>
                        Main Dashboard
                    </a>
                    <a href="../home_loan_dashboard.php" class="dropdown-item logout">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="#"><i class="fas fa-home icon"></i> Dashboard</a></li>
                
                <li class="loan-menu">
                    <a href="#"><i class="fas fa-address-book icon"></i> Team members <i class="fas fa-chevron-down"></i></a>
                    <ul class="submenu">
                        <li><a href="staff_register.php"><i class="fas fa-user-plus icon"></i> Add staff members</a></li>
                        <li><a href="view_staff.php"><i class="fas fa-users icon"></i> View Staff Members</a></li>
                        <li><a href="adm_register.php"><i class="fas fa-user-shield icon"></i> Extra admin</a></li>
                    </ul>
                </li>
                <li><a href="remote_applications_dashboard.php"><i class="fas fa-users icon"></i> Clients Applications</a></li>
                <li><a href="view_collaterals.php"><i class="fas fa-shield-alt icon"></i> View Collaterals</a></li>


                <!-- ✅ New Loan Applications Button -->
                <li><a href="admin_approval.php"><i class="fas fa-file-signature icon"></i> Loan Applications</a></li>

                <li><a href="payment_schedule.php"><i class="fas fa-calendar-alt icon"></i> Payment Schedule</a></li>
                <li><a href="tracking_delays.php"><i class="fas fa-clock icon"></i> Tracking Delays</a></li>
                <li><a href="remaining_balance.php"><i class="fas fa-money-bill-wave icon"></i> Remaining Balance</a></li>
                <li><a href="generate_report.php"><i class="fas fa-print icon"></i> Generate Report</a></li>
                <li><a href="edit_about_us.php"><i class="fas fa-info-circle icon"></i> About Us</a></li>
                <li><a href="view claims.php"><i class="fas fa-envelope icon"></i> View Claims</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt icon"></i> Logout</a></li>
            </ul>
        </div>

        <main class="main-content">
            
            <div class="welcome-bar">
                <div class="welcome-avatar"><?php echo substr($adminName, 0, 1); ?></div>
                <span class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($adminName); ?></strong>!</span>
            </div>

            <div style="width: 100%; max-width: 1000px; height: 400px; margin: 20px auto; padding: 20px; background: white; border-radius: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                <h3 style="text-align: center; margin-bottom: 20px;">Loan Overview</h3>
                <div style="position: relative; height: 300px;">
                    <canvas id="overviewChart"></canvas>
                </div>
            </div>

            <script>
                const ctx = document.getElementById('overviewChart').getContext('2d');
                // Format numbers with commas
                function formatNumber(num) {
                    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                }

                const data = {
                    labels: ['Active Loans', 'Pending', 'Rejected', 'Total Disbursed (TZS)', 'Total Collections (TZS)', 'Remaining Balance (TZS)'],
                    datasets: [{
                        data: [
                            <?php echo $activeLoans; ?>,
                            <?php echo $pendingLoans; ?>,
                            <?php echo $rejectedLoans; ?>,
                            <?php echo $totalPayments; ?>,
                            <?php echo $totalCollections; ?>,
                            <?php echo $remainingBalance; ?>
                        ],
                        backgroundColor: [
                            '#28a745',  // Active - Green
                            '#ffc107',  // Pending - Yellow
                            '#dc3545',  // Rejected - Red
                            '#00008B',  // Disbursed - Dark Blue
                            '#4169E1',  // Collections - Royal Blue
                            '#1E90FF'   // Balance - Dodger Blue
                        ],
                        borderWidth: 1
                    }]
                };

                const centerText = {
                    id: 'centerText',
                    afterDraw(chart, args, options) {
                        const {ctx, chartArea: {left, right, top, bottom, width, height}} = chart;
                        ctx.save();

                        // Total Loans
                        const totalLoans = <?php echo $activeLoans + $pendingLoans + $rejectedLoans; ?>;
                        ctx.font = '16px Arial';
                        ctx.fillStyle = '#666';
                        ctx.textAlign = 'center';
                        ctx.fillText('Total Loans', width / 2, height / 2 - 15);

                        ctx.font = 'bold 24px Arial';
                        ctx.fillStyle = '#333';
                        ctx.fillText(totalLoans, width / 2, height / 2 + 15);

                        ctx.restore();
                    }
                };

                new Chart(ctx, {
                    type: 'doughnut',
                    data: data,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: {
                                left: 20,
                                right: 160,  // More space for legend
                                top: 20,
                                bottom: 20
                            }
                        },
                        cutout: '60%',
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    padding: 20,
                                    font: {
                                        size: 14,
                                        weight: 'bold'
                                    },
                                    generateLabels: function(chart) {
                                        const data = chart.data;
                                        if (data.labels.length && data.datasets.length) {
                                            return data.labels.map((label, i) => {
                                                let value = data.datasets[0].data[i];
                                                // Format monetary values (index 3-5 are money)
                                                let displayValue = i >= 3 ? 'TZS ' + formatNumber(value) : value;
                                                return {
                                                    text: `${label}: ${displayValue}`,
                                                    fillStyle: data.datasets[0].backgroundColor[i],
                                                    strokeStyle: '#fff',
                                                    lineWidth: 2,
                                                    hidden: false,
                                                    index: i,
                                                    font: {
                                                        weight: 'bold'
                                                    }
                                                };
                                            });
                                        }
                                        return [];
                                    }
                                }
                            }
                        }
                    },
                    plugins: [centerText]
                });
            </script>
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
</body>
</html>
