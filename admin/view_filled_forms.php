<?php
// Debug session issues
session_start();

// Log session data for debugging
file_put_contents('session_debug.txt', date('Y-m-d H:i:s') . ' - VIEW_FILLED_FORMS - SESSION DATA: ' . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for Admin session
if (empty($_SESSION['Admin'])) {
    file_put_contents('session_debug.txt', date('Y-m-d H:i:s') . ' - VIEW_FILLED_FORMS - SESSION MISSING! Redirecting to home_loan_dashboard.php' . "\n", FILE_APPEND);
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Initialize variables
$message = '';

// Check if we need to add status column to the table
$checkColumnQuery = "SHOW COLUMNS FROM filled_applications LIKE 'status'";
$columnResult = $conn->query($checkColumnQuery);
if ($columnResult->num_rows == 0) {
    // Add status column if it doesn't exist
    $alterTableQuery = "ALTER TABLE filled_applications ADD COLUMN status VARCHAR(20) DEFAULT 'Pending'";
    $conn->query($alterTableQuery);
}

// Check if we need to add admin_remarks column to the table
$checkRemarksQuery = "SHOW COLUMNS FROM filled_applications LIKE 'admin_remarks'";
$remarksResult = $conn->query($checkRemarksQuery);
if ($remarksResult->num_rows == 0) {
    // Add admin_remarks column if it doesn't exist
    $alterTableQuery = "ALTER TABLE filled_applications ADD COLUMN admin_remarks TEXT";
    $conn->query($alterTableQuery);
    
    // Check if old remarks column exists and migrate data if needed
    $checkOldRemarksQuery = "SHOW COLUMNS FROM filled_applications LIKE 'remarks'";
    $oldRemarksResult = $conn->query($checkOldRemarksQuery);
    if ($oldRemarksResult->num_rows > 0) {
        // Migrate data from old column to new column
        $migrateQuery = "UPDATE filled_applications SET admin_remarks = remarks WHERE remarks IS NOT NULL";
        $conn->query($migrateQuery);
        
        // Drop old column
        $dropColumnQuery = "ALTER TABLE filled_applications DROP COLUMN remarks";
        $conn->query($dropColumnQuery);
    }
}

// Handle status updates
if (isset($_POST['update_status'])) {
    $application_id = $_POST['application_id'];
    $new_status = $_POST['status'];
    $admin_remarks = isset($_POST['remarks']) ? $_POST['remarks'] : '';
    
    $updateQuery = "UPDATE filled_applications SET status = ?, admin_remarks = ? WHERE id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("ssi", $new_status, $admin_remarks, $application_id);
    
    if ($stmt->execute()) {
        $message = "Application status and remarks updated successfully!";
    } else {
        $message = "Error updating status: " . $conn->error;
    }
    $stmt->close();
}

// Fetch filled applications from database
$query = "SELECT * FROM filled_applications ORDER BY submission_date DESC";
$result = $conn->query($query);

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients with Uploaded Forms - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        :root {
            /* Dark blue color palette */
            --primary-color: #00008B;
            --primary-dark: #000066;
            --primary-light: rgba(0, 0, 139, 0.1);
            --secondary-color: #3f37c9;
            --text-dark: #2b2d42;
            --text-light: #6c757d;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --white: #ffffff;
            --light-bg: #f8fafc;
            --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --transition: all 0.2s ease;
            
            /* Modern spacing system */
            --space-xs: 0.25rem;
            --space-sm: 0.5rem;
            --space-md: 1rem;
            --space-lg: 1.5rem;
            --space-xl: 2rem;
            
            /* Modern border radius */
            --radius-sm: 0.25rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
            --radius-full: 9999px;
        }
        
        /* Form Preview Overlay Styles */
        .form-preview-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .form-preview-container {
            width: 60%;
            height: 85%;
            max-width: 750px;
            background-color: white;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            transform: translateY(0);
            transition: transform 0.3s ease;
            animation: fadeIn 0.3s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-preview-header {
            padding: 1rem 1.5rem;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .form-preview-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #4361ee, #3a0ca3);
        }
        
        .form-preview-header h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .close-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.2rem 0.5rem;
            line-height: 1;
            border-radius: 50%;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
        }
        
        .close-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }
        
        .form-preview-body {
            flex: 1;
            overflow: hidden;
            padding: 0.5rem;
            background-color: #f8f9fa;
        }
        
        .form-preview-body iframe {
            width: 100%;
            height: 100%;
            border: none;
            border-radius: 8px;
            box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.1);
            background-color: white;
        }
        
        .form-preview-footer {
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
            background-color: #f8f9fa;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .download-btn {
            background-color: var(--primary-color);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(0, 0, 139, 0.3);
            font-family: 'Times New Roman', Times, serif;
        }
        
        .download-btn:hover {
            background-color: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        .cancel-btn {
            background-color: var(--danger);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
            font-family: 'Times New Roman', Times, serif;
        }
        
        .cancel-btn:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Times New Roman', Times, serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            line-height: 1.5;
            font-size: 16px;
            font-family: 'Times New Roman', Times, serif;
        }

        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: relative; /* Changed from sticky to relative */
            z-index: 100;
            font-family: 'Times New Roman', Times, serif;
        }

        .title {
            flex: 1;
            text-align: center;
        }

        .title h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            font-family: 'Times New Roman', Times, serif;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            background-color: transparent;
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 4px;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 1rem;
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
        }

        .back-btn:hover {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }

        .back-btn i {
            margin-right: 8px;
        }

        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .card {
            background-color: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--card-shadow);
            margin-bottom: var(--space-xl);
            overflow: hidden;
            border: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .card:hover {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .card-header {
            padding: var(--space-lg) var(--space-xl);
            font-weight: 600;
            color: var(--text-dark);
            font-size: 1.25rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            gap: var(--space-sm);
            background-color: var(--white);
            font-family: 'Times New Roman', Times, serif;
        }
        
        .card-header i {
            font-size: 1.2rem;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: var(--space-lg);
        }

        .table th {
            background-color: var(--white);
            color: var(--text-light);
            font-weight: 700;
            text-align: left;
            padding: var(--space-md) var(--space-lg);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            position: relative;
            z-index: 10;
            border-bottom: 2px solid var(--light-bg);
            font-family: 'Times New Roman', Times, serif;
        }

        .table td {
            padding: var(--space-md) var(--space-lg);
            vertical-align: middle;
            border-bottom: 1px solid var(--light-bg);
            font-size: 0.95rem;
            color: var(--text-dark);
            font-family: 'Times New Roman', Times, serif;
        }
        
        .table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: var(--light-bg);
        }

        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 5rem 2rem;
            text-align: center;
            color: var(--text-light);
            background-color: rgba(0,0,0,0.01);
            border-radius: 12px;
            border: 1px dashed rgba(0,0,0,0.1);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.3;
            color: var(--primary-color);
        }

        .empty-state h3 {
            font-size: 1.75rem;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
        }

        .empty-state p {
            font-size: 1.125rem;
            max-width: 500px;
            opacity: 0.7;
            line-height: 1.6;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: var(--space-sm) var(--space-md);
            border-radius: var(--radius-md);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-sm);
            transition: all 0.2s;
            font-weight: 500;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            font-size: 0.875rem;
            line-height: 1.5;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            color: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .btn-secondary {
            background-color: #f1f5f9;
            color: var(--text-dark);
            border: none;
            padding: var(--space-sm) var(--space-md);
            border-radius: var(--radius-md);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-sm);
            transition: all 0.2s;
            font-weight: 500;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            font-size: 0.875rem;
            line-height: 1.5;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .btn-secondary:hover {
            background-color: #e2e8f0;
            color: var(--text-dark);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .badge {
            padding: var(--space-xs) var(--space-md);
            font-weight: 500;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: var(--space-xs);
            border-radius: var(--radius-full);
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            line-height: 1.5;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .badge i {
            font-size: 0.875em;
        }
        
        .bg-warning {
            background-color: var(--warning) !important;
            color: #4b3800 !important;
        }
        
        .bg-success {
            background-color: var(--success) !important;
            color: white !important;
        }
        
        .bg-danger {
            background-color: var(--danger) !important;
            color: white !important;
        }
        
        .modal-header {
            border-bottom: 0;
            background-color: var(--primary-color);
            color: white;
            padding: var(--space-lg) var(--space-xl);
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        
        .modal-title {
            font-weight: 600;
            font-size: 1.125rem;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .btn-close-white {
            color: white;
            opacity: 0.8;
            background: rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-full);
            padding: var(--space-xs);
            transition: background 0.2s ease;
        }
        
        .btn-close-white:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .modal-footer {
            border-top: 0;
            padding: var(--space-md) var(--space-xl) var(--space-lg);
            background-color: #f8fafc;
            border-radius: 0 0 var(--radius-lg) var(--radius-lg);
            gap: var(--space-md);
        }
        
        .modal-content {
            border: none;
            border-radius: var(--radius-lg);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        
        .modal-body {
            padding: var(--space-lg) var(--space-xl);
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: var(--space-sm);
            color: var(--text-dark);
            font-size: 0.875rem;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .form-select, .form-control {
            border: 1px solid #e2e8f0;
            border-radius: var(--radius-md);
            padding: var(--space-sm) var(--space-md);
            font-size: 0.95rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-light);
            outline: none;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 0, 139, 0.25);
        }
        


        .badge-date {
            background-color: var(--primary-light);
            color: var(--primary-color);
            padding: var(--space-xs) var(--space-md);
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: var(--space-xs);
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            line-height: 1.5;
        }
        
        .badge-date i {
            font-size: 0.875em;
        }

        @media (max-width: 768px) {
            .table-responsive {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <a href="remote_applications_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="title">
            <h1>Clients with Uploaded Forms</h1>
        </div>
        <div style="width: 115px;"></div>
    </header>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-file-alt"></i>
                Uploaded Application Forms
            </div>
            <div class="card-body">
                <?php if ($result && $result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Contact</th>
                                    <th>Email</th>
                                    <th>Submission Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td>
                                            <span class="badge-date">
                                                <i class="far fa-calendar-alt"></i>
                                                <?php echo date('d M Y, h:i A', strtotime($row['submission_date'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = isset($row['status']) ? $row['status'] : 'Pending';
                                            $statusClass = '';
                                            $statusIcon = '';
                                            
                                            if ($status == 'Approved') {
                                                $statusClass = 'bg-success';
                                                $statusIcon = 'fas fa-check-circle';
                                            } elseif ($status == 'Rejected') {
                                                $statusClass = 'bg-danger';
                                                $statusIcon = 'fas fa-times-circle';
                                            } else {
                                                $statusClass = 'bg-warning';
                                                $statusIcon = 'fas fa-clock';
                                            }
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?> text-white">
                                                <i class="<?php echo $statusIcon; ?>"></i> <?php echo $status; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-sm btn-primary" onclick="openFormPreview('<?php echo $row['id']; ?>', '<?php echo $row['form_path']; ?>', '<?php echo htmlspecialchars($row['name']); ?>')">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $row['id']; ?>">
                                                    <i class="fas fa-edit"></i> Status
                                                </button>
                                            </div>
                                            
                                            <!-- Status Update Modal -->
                                            <div class="modal fade" id="statusModal<?php echo $row['id']; ?>" tabindex="-1" aria-labelledby="statusModalLabel<?php echo $row['id']; ?>" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-primary text-white">
                                                            <h5 class="modal-title" id="statusModalLabel<?php echo $row['id']; ?>">Update Application Status</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <form method="post">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="application_id" value="<?php echo $row['id']; ?>">
                                                                <div class="mb-3">
                                                                    <label for="status<?php echo $row['id']; ?>" class="form-label">Select Status</label>
                                                                    <select class="form-select status-select" id="status<?php echo $row['id']; ?>" name="status" required>
                                                                        <option value="Pending" <?php echo ($status == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                                                        <option value="Approved" <?php echo ($status == 'Approved') ? 'selected' : ''; ?>>Approved</option>
                                                                        <option value="Rejected" <?php echo ($status == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                                                                    </select>
                                                                </div>
                                                                
                                                                <div class="mb-3 remarks-container" id="remarks-container-<?php echo $row['id']; ?>" <?php echo ($status == 'Pending') ? 'style="display:none;"' : ''; ?>>
                                                                    <label for="remarks<?php echo $row['id']; ?>" class="form-label">Admin Remarks</label>
                                                                    <textarea class="form-control" id="remarks<?php echo $row['id']; ?>" name="remarks" rows="3" placeholder="Enter your comments here..."><?php echo htmlspecialchars(isset($row['admin_remarks']) ? $row['admin_remarks'] : ''); ?></textarea>
                                                                    <small class="text-muted">Please provide your reasons for <?php echo ($status == 'Approved') ? 'approving' : (($status == 'Rejected') ? 'rejecting' : ''); ?> this application.</small>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-file-upload"></i>
                        <h3>No Uploaded Forms</h3>
                        <p>There are currently no clients who have uploaded filled application forms.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.all.min.js"></script>
    <!-- Form Preview Overlay -->
    <div id="formPreviewOverlay" class="form-preview-overlay">
        <div class="form-preview-container">
            <div class="form-preview-header">
                <h3 id="previewTitle"><i class="fas fa-file-pdf me-2"></i>Form Preview</h3>
                <button type="button" class="close-btn" onclick="closeFormPreview()">&times;</button>
            </div>
            <div class="form-preview-body">
                <iframe id="formPreviewFrame" src="" allowfullscreen></iframe>
            </div>
            <div class="form-preview-footer">
                <a id="downloadBtn" href="" download class="btn btn-primary download-btn">
                    <i class="fas fa-download"></i> Download Form
                </a>
                <button type="button" class="btn btn-danger cancel-btn" onclick="closeFormPreview()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Show success message with SweetAlert2 if there's a message
        <?php if (!empty($message)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Success!',
                text: '<?php echo $message; ?>',
                icon: 'success',
                confirmButtonColor: '#00008B'
            });
        });
        <?php endif; ?>
        
        // Show/hide remarks field based on status selection
        document.addEventListener('DOMContentLoaded', function() {
            const statusSelects = document.querySelectorAll('.status-select');
            
            statusSelects.forEach(select => {
                select.addEventListener('change', function() {
                    const appId = this.id.replace('status', '');
                    const remarksContainer = document.getElementById('remarks-container-' + appId);
                    const remarksLabel = remarksContainer.querySelector('small.text-muted');
                    
                    if (this.value === 'Pending') {
                        remarksContainer.style.display = 'none';
                    } else {
                        remarksContainer.style.display = 'block';
                        if (this.value === 'Approved') {
                            remarksLabel.textContent = 'Please provide your reasons for approving this application.';
                        } else if (this.value === 'Rejected') {
                            remarksLabel.textContent = 'Please provide your reasons for rejecting this application.';
                        }
                    }
                });
            });
        });
        
        // Form preview functions
        function openFormPreview(id, formPath, name) {
            document.getElementById('previewTitle').textContent = 'Form Preview - ' + name;
            document.getElementById('formPreviewFrame').src = '../' + formPath;
            document.getElementById('downloadBtn').href = '../' + formPath;
            document.getElementById('formPreviewOverlay').style.display = 'flex';
            document.body.style.overflow = 'hidden'; // Prevent scrolling
        }
        
        function closeFormPreview() {
            document.getElementById('formPreviewOverlay').style.display = 'none';
            document.getElementById('formPreviewFrame').src = '';
            document.body.style.overflow = 'auto'; // Re-enable scrolling
        }
        
        // Close on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeFormPreview();
            }
        });
    </script>
</body>
</html>
