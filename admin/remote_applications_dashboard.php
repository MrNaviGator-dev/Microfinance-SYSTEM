<?php
session_start();
if (empty($_SESSION['Admin'])) {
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
    <title>Remote Applications Dashboard - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #00008B;
            --primary-dark: #000066;
            --primary-gradient: linear-gradient(135deg, #00008B, #4361ee);
            --primary-light: rgba(0, 0, 139, 0.1);
            --secondary-color: #4361ee;
            --text-dark: #333333;
            --text-light: #555555;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --white: #ffffff;
            --light-bg: #f5f5f5;
            --card-shadow: 0 10px 30px rgba(0, 0, 139, 0.1);
            --hover-shadow: 0 15px 35px rgba(0, 0, 139, 0.2);
            --border-radius: 16px;
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f8fafc;
            background-image: radial-gradient(rgba(0, 0, 139, 0.03) 2px, transparent 2px);
            background-size: 30px 30px;
            color: var(--text-dark);
            min-height: 100vh;
        }

        .header {
            background: var(--primary-gradient);
            color: white;
            padding: 1.25rem 2.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--success), var(--warning), var(--danger));
            z-index: 1;
        }
        
        .header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 30%;
            background: rgba(255, 255, 255, 0.05);
            z-index: 0;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            padding: 10px 18px;
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 500;
            backdrop-filter: blur(5px);
            position: relative;
            z-index: 2;
        }

        .back-btn:hover {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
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
            font-weight: 700;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }

        .welcome-message {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.75rem;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        
        .welcome-message::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--primary-gradient);
        }

        .welcome-message h2 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-weight: 700;
            font-size: 1.6rem;
        }

        .welcome-message p {
            color: var(--text-light);
            font-size: 1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .option-card {
            background-color: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            height: 100%;
            border: 1px solid rgba(0, 0, 0, 0.03);
            position: relative;
        }

        .option-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--hover-shadow);
            color: var(--text-dark);
        }
        
        .option-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.4s ease;
        }
        
        .option-card:hover::after {
            transform: scaleX(1);
            transform-origin: left;
        }

        .option-card .card-header {
            background: var(--primary-gradient);
            color: white;
            padding: 1rem 0.75rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .option-card .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB4PSIwIiB5PSIwIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSgzMCkiPjxyZWN0IHg9IjAiIHk9IjAiIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjAzKSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3QgeD0iMCIgeT0iMCIgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNwYXR0ZXJuKSIvPjwvc3ZnPg==');
            opacity: 0.3;
        }

        .option-card .card-header .icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            transition: transform 0.5s ease;
        }
        
        .option-card:hover .card-header .icon {
            transform: scale(1.1) rotate(5deg);
        }

        .option-card .card-header h3 {
            font-size: 1rem;
            margin: 0;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }

        .option-card .card-body {
            padding: 0.75rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 1;
        }

        .option-card .card-body p {
            margin-bottom: 0.75rem;
            color: var(--text-light);
            flex: 1;
            font-size: 0.8rem;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .option-card .badge-count {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background-color: white;
            color: var(--primary-color);
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.75rem;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            z-index: 2;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }
        
        .option-card:hover .badge-count {
            transform: scale(1.1);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.25);
        }

        .btn-view {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            background: var(--primary-gradient);
            color: white;
            padding: 0.5rem 0.75rem;
            border-radius: 50px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 139, 0.2);
            position: relative;
            overflow: hidden;
            font-size: 0.75rem;
            width: 100%;
            margin-top: auto;
        }
        
        .btn-view::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.7s ease;
        }

        .btn-view:hover {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 139, 0.3);
        }
        
        .btn-view:hover::before {
            left: 100%;
        }
        
        .btn-view i {
            font-size: 0.75rem;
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
            <h1>Remote Applications Dashboard</h1>
        </div>
        <div style="width: 115px;"></div>
    </header>

    <div class="container">
        <div class="welcome-message">
            <h2>Welcome, <?php echo htmlspecialchars($adminName); ?>! 👋</h2>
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
