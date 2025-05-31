<?php
// Debug session issues
session_start();

// Log session data for dashboard
file_put_contents('session_debug.txt', date('Y-m-d H:i:s') . ' - DASHBOARD - SESSION DATA: ' . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for Admin session
if (empty($_SESSION['Admin'])) {
    file_put_contents('session_debug.txt', date('Y-m-d H:i:s') . ' - DASHBOARD - SESSION MISSING! Redirecting to home_loan_dashboard.php' . "\n", FILE_APPEND);
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Get admin name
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

// Count new client applications
$newClientsQuery = "SELECT COUNT(*) as count FROM clients1";
$newClientsResult = $conn->query($newClientsQuery);
$newClientsCount = 0;
if ($newClientsResult && $newClientsResult->num_rows > 0) {
    $row = $newClientsResult->fetch_assoc();
    $newClientsCount = $row['count'];
}

// Count uploaded forms
$formsQuery = "SELECT COUNT(*) as count FROM filled_applications";
$formsResult = $conn->query($formsQuery);
$formsCount = 0;
if ($formsResult && $formsResult->num_rows > 0) {
    $row = $formsResult->fetch_assoc();
    $formsCount = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients Applications Dashboard - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3a36e0;
            --primary-dark: #2a28a7;
            --primary-gradient: linear-gradient(135deg, #3a36e0, #5d65f6);
            --primary-light: rgba(58, 54, 224, 0.1);
            --secondary-color: #5d65f6;
            --text-dark: #1a1a2e;
            --text-light: #4a4a68;
            --success: #00c896;
            --warning: #ffb74d;
            --danger: #ff5e7d;
            --white: #ffffff;
            --light-bg: #f8f9fc;
            --card-shadow: 0 10px 25px rgba(58, 54, 224, 0.08);
            --hover-shadow: 0 15px 35px rgba(58, 54, 224, 0.12);
            --border-radius: 16px;
            --transition-fast: all 0.3s ease;
            --transition-medium: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: var(--light-bg);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 100 100'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%233a36e0' fill-opacity='0.03'%3E%3Cpath opacity='.5' d='M96 95h4v1h-4v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9zm-1 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm9-10v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm9-10v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm9-10v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9z'/%3E%3Cpath d='M6 5V0H5v5H0v1h5v94h1V6h94V5H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            color: var(--text-dark);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .header {
            background: var(--white);
            color: var(--text-dark);
            padding: 1.25rem 2.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 20px rgba(58, 54, 224, 0.06);
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid rgba(58, 54, 224, 0.08);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-gradient);
            z-index: 1;
        }
        
        .header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(58, 54, 224, 0.03) 0%, rgba(93, 101, 246, 0.02) 100%);
            z-index: -1;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            padding: 10px 18px;
            background-color: var(--primary-light);
            color: var(--primary-color);
            border: 1px solid rgba(58, 54, 224, 0.15);
            border-radius: 12px;
            text-decoration: none;
            transition: var(--transition-fast);
            font-weight: 600;
            font-size: 0.9rem;
            position: relative;
            z-index: 2;
            box-shadow: 0 2px 10px rgba(58, 54, 224, 0.05);
        }

        .back-btn:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(58, 54, 224, 0.15);
        }

        .back-btn i {
            margin-right: 8px;
            transition: transform 0.3s;
        }
        
        .back-btn:hover i {
            transform: translateX(-3px);
        }

        .title {
            flex: 1;
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .title h1 {
            margin: 0;
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            font-family: 'Montserrat', sans-serif;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-fill-color: transparent;
            position: relative;
            display: inline-block;
        }
        
        .title h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--primary-gradient);
            border-radius: 3px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }

        .welcome-message {
            text-align: center;
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(58, 54, 224, 0.05);
            transition: var(--transition-fast);
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .welcome-message:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
        }
        
        .welcome-message::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary-gradient);
        }
        
        .welcome-message::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background-image: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%233a36e0' fill-opacity='0.03' fill-rule='evenodd'/%3E%3C/svg%3E");
            opacity: 0.5;
            z-index: 0;
        }

        .welcome-message h2 {
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-weight: 700;
            font-size: 1.4rem;
            font-family: 'Montserrat', sans-serif;
            position: relative;
            z-index: 1;
        }
        
        .welcome-message h2 span {
            color: var(--primary-color);
            position: relative;
        }
        
        .welcome-message h2 span::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 0;
            width: 100%;
            height: 4px;
            background-color: var(--primary-light);
            z-index: -1;
            border-radius: 8px;
        }

        .welcome-message p {
            color: var(--text-light);
            font-size: 0.9rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.5;
            position: relative;
            z-index: 1;
        }

        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }

        .option-card {
            background-color: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: var(--transition-medium);
            text-decoration: none;
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            height: 100%;
            border: 1px solid rgba(58, 54, 224, 0.05);
            position: relative;
            min-height: 240px;
        }

        .option-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--hover-shadow);
            color: var(--text-dark);
            border-color: rgba(58, 54, 224, 0.1);
        }
        
        .option-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 0;
            background: var(--primary-gradient);
            transition: height 0.4s ease;
            z-index: 1;
        }
        
        .option-card:hover::before {
            height: 100%;
        }
        
        .option-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 0;
            height: 5px;
            background: var(--primary-gradient);
            transition: width 0.4s ease 0.1s;
        }
        
        .option-card:hover::after {
            width: 100%;
        }

        .option-card .card-header {
            background: white;
            color: var(--text-dark);
            padding: 1rem 1rem 0.75rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid rgba(58, 54, 224, 0.05);
        }
        
        .option-card .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url("data:image/svg+xml,%3Csvg width='20' height='20' viewBox='0 0 20 20' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%233a36e0' fill-opacity='0.03' fill-rule='evenodd'%3E%3Ccircle cx='3' cy='3' r='3'/%3E%3Ccircle cx='13' cy='13' r='3'/%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.5;
            z-index: 0;
        }

        .option-card .card-header .icon {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            z-index: 1;
            background: var(--primary-light);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.75rem;
            box-shadow: 0 6px 15px rgba(58, 54, 224, 0.12);
        }
        
        .option-card:hover .card-header .icon {
            transform: scale(1.1) translateY(-5px);
            box-shadow: 0 15px 30px rgba(58, 54, 224, 0.2);
            color: white;
            background: var(--primary-gradient);
        }

        .option-card .card-header h3 {
            font-size: 1.1rem;
            margin: 0;
            font-weight: 700;
            position: relative;
            z-index: 1;
            font-family: 'Montserrat', sans-serif;
            color: var(--text-dark);
        }

        .option-card .card-body {
            padding: 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 1;
            background-color: white;
        }

        .option-card .card-body p {
            margin-bottom: 1.5rem;
            color: var(--text-light);
            flex: 1;
            font-size: 0.95rem;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .count-display {
            text-align: center;
            margin-bottom: 1rem;
            padding: 0.5rem;
            background-color: var(--primary-light);
            border-radius: 8px;
            color: var(--primary-color);
            font-weight: 700;
            font-size: 0.9rem;
            font-family: 'Montserrat', sans-serif;
            box-shadow: 0 3px 8px rgba(58, 54, 224, 0.1);
            transition: var(--transition-fast);
        }
        
        .option-card:hover .count-display {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(58, 54, 224, 0.2);
        }
        
        .count-display span {
            font-size: 1.5rem;
            display: block;
            margin-top: 0.15rem;
        }

        .option-card .badge-count {
            position: absolute;
            top: -10px;
            right: -10px;
            background: var(--primary-gradient);
            color: white;
            border-radius: 10px;
            min-width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.1rem;
            box-shadow: 0 5px 15px rgba(58, 54, 224, 0.25);
            z-index: 2;
            border: 2px solid white;
            transition: var(--transition-fast);
            font-family: 'Montserrat', sans-serif;
            padding: 0 8px;
        }
        
        .option-card:hover .badge-count {
            transform: scale(1.05) translateY(-3px);
            box-shadow: 0 8px 20px rgba(58, 54, 224, 0.3);
        }

        .btn-view {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            background: var(--white);
            color: var(--primary-color);
            padding: 0.6rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: var(--transition-fast);
            border: 1px solid rgba(58, 54, 224, 0.15);
            cursor: pointer;
            box-shadow: 0 3px 8px rgba(58, 54, 224, 0.08);
            position: relative;
            overflow: hidden;
            font-size: 0.85rem;
            width: 100%;
            margin-top: auto;
            font-family: 'Inter', sans-serif;
            z-index: 1;
        }
        
        .btn-view::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-gradient);
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .btn-view:hover {
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(58, 54, 224, 0.2);
            border-color: transparent;
        }
        
        .btn-view:hover::before {
            opacity: 1;
        }
        
        .btn-view i {
            font-size: 0.9rem;
            transition: transform 0.3s ease;
        }
        
        .btn-view:hover i {
            transform: translateX(3px);
        }
    </style>
</head>
<body>
    <header class="header">
        <a href="admin_home_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="title">
            <h1>Clients Applications Dashboard</h1>
        </div>
        <div style="width: 115px;"></div>
    </header>

    <div class="container">
        <div class="welcome-message">
            <h2>Welcome, <span><?php echo htmlspecialchars($adminName); ?></span>! 👋</h2>
            <p>Manage all remote client applications from this centralized dashboard. Choose an option below to get started.</p>
        </div>

        <div class="options-grid">
            <!-- New Client Applications Option -->
            <a href="view_applications.php" class="option-card">
                <div class="card-header">
                    <div class="badge-count"><?php echo $newClientsCount; ?></div>
                    <div class="icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h3>New Client Applications</h3>
                </div>
                <div class="card-body">
                    <div class="count-display">
                        Total Clients Registered
                        <span><?php echo $newClientsCount; ?></span>
                    </div>
                    <p>View and manage new client applications. Approve, reject, or set applications as pending.</p>
                    <button class="btn-view">
                        <i class="fas fa-eye"></i> View Applications
                    </button>
                </div>
            </a>

            <!-- Clients with Uploaded Forms Option -->
            <a href="view_filled_forms.php" class="option-card">
                <div class="card-header">
                    <div class="badge-count"><?php echo $formsCount; ?></div>
                    <div class="icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3>Clients with Uploaded Forms</h3>
                </div>
                <div class="card-body">
                    <div class="count-display">
                        Total Forms Uploaded
                        <span><?php echo $formsCount; ?></span>
                    </div>
                    <p>View clients who have uploaded their filled application forms. Review and process submitted documents.</p>
                    <button class="btn-view">
                        <i class="fas fa-file-pdf"></i> View Uploaded Forms
                    </button>
                </div>
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
