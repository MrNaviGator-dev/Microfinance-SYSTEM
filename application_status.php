<?php
require_once 'connect.php';

// Initialize variables
$searchPerformed = false;
$applicationFound = false;
$clientData = null;
$filledAppData = null;
$error = '';

// Handle search
if (isset($_POST['search'])) {
    $searchPerformed = true;
    $searchName = $conn->real_escape_string($_POST['full_name']);
    
        // Check if admin_remarks column exists in clients1, if not add it
    $checkRemarksColumn = $conn->query("SHOW COLUMNS FROM clients1 LIKE 'admin_remarks'");
    if ($checkRemarksColumn->num_rows === 0) {
        $conn->query("ALTER TABLE clients1 ADD COLUMN admin_remarks TEXT");
    }
    
    // Check if status column exists in clients1, if not add it
    $checkStatusColumn = $conn->query("SHOW COLUMNS FROM clients1 LIKE 'status'");
    if ($checkStatusColumn->num_rows === 0) {
        $conn->query("ALTER TABLE clients1 ADD COLUMN status VARCHAR(50) DEFAULT 'Pending'");
    }
    
    // First try to search directly in filled_applications table
    $filledAppQuery = "SELECT * FROM filled_applications WHERE name LIKE ?";
    $stmt = $conn->prepare($filledAppQuery);
    $searchParam = "%$searchName%";
    $stmt->bind_param("s", $searchParam);
    $stmt->execute();
    $filledAppResult = $stmt->get_result();
    
    if ($filledAppResult && $filledAppResult->num_rows > 0) {
        // Found in filled_applications
        $applicationFound = true;
        $filledAppData = $filledAppResult->fetch_assoc();
        
        // Create a client data structure with filled_applications data
        $clientData = [
            'full_name' => $filledAppData['name'],
            'email' => $filledAppData['email'] ?? '',
            'phone' => $filledAppData['phone'] ?? '',
            'status' => $filledAppData['status'] ?? 'Pending',
            'admin_remarks' => $filledAppData['admin_remarks'] ?? '',
            'submission_date' => $filledAppData['submission_date'],
            'form_path' => $filledAppData['form_path'] ?? ''
        ];
    } else {
        // If not found in filled_applications, try clients1 table
        $query = "SELECT *, 
                 CONCAT(fname, ' ', COALESCE(mname, ''), ' ', surname) as full_name,
                 COALESCE(created_at, CURRENT_TIMESTAMP) as application_date 
                 FROM clients1 
                 WHERE CONCAT(fname, ' ', COALESCE(mname, ''), ' ', surname) LIKE '%$searchName%'";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $applicationFound = true;
            $clientData = $result->fetch_assoc();
            
            // Get the client's name to search in filled_applications again with exact name
            $clientFullName = $clientData['fname'] . ' ' . $clientData['mname'] . ' ' . $clientData['surname'];
            $clientFullName = trim(preg_replace('/\s+/', ' ', $clientFullName)); // Clean up spaces
            
            // Try to find matching filled application
            $filledAppQuery = "SELECT * FROM filled_applications WHERE name LIKE ?";
            $stmt = $conn->prepare($filledAppQuery);
            $searchParam = "%$clientFullName%";
            $stmt->bind_param("s", $searchParam);
            $stmt->execute();
            $filledAppResult = $stmt->get_result();
            
            if ($filledAppResult && $filledAppResult->num_rows > 0) {
                $filledAppData = $filledAppResult->fetch_assoc();
                // Update client data with filled_applications status if available
                $clientData['status'] = $filledAppData['status'] ?? 'Pending';
                $clientData['admin_remarks'] = $filledAppData['admin_remarks'] ?? '';
                $clientData['submission_date'] = $filledAppData['submission_date'] ?? $clientData['application_date'];
                $clientData['form_path'] = $filledAppData['form_path'] ?? '';
            } else {
                // If not found in filled_applications, use status and remarks from clients1 if available
                $clientData['status'] = !empty($clientData['status']) ? $clientData['status'] : 'Pending';
                $clientData['admin_remarks'] = !empty($clientData['admin_remarks']) ? $clientData['admin_remarks'] : '';
                $clientData['submission_date'] = $clientData['application_date'] ?? date('Y-m-d H:i:s');
            }
        } else {
            $error = "No application found with this name. Please check the spelling and try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Status Check</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #00008B;
            --primary-light: rgba(0, 0, 139, 0.1);
            --secondary-color: #4361ee;
            --success-color: #198754;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --text-dark: #1f2937;
            --text-light: #6b7280;
        }

        * {
            font-family: 'Times New Roman', Times, serif !important;
        }

        body {
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(255,255,255,0.5) 100%);
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1rem;
        }

        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .back-btn {
            position: fixed;
            left: 20px;
            top: 20px;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
            padding: 0.85rem 1.5rem;
            border-radius: 12px;
            background: #00008B;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 20px rgba(0, 0, 139, 0.3);
            z-index: 1000;
            font-size: 0.95rem;
            border: none;
            cursor: pointer;
            transform-origin: center;
        }

        .back-btn i {
            font-size: 1.25rem;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .back-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0, 0, 139, 0.4);
            background: #000066;
            color: white;
        }

        .back-btn:active {
            transform: translateY(2px);
            box-shadow: 0 2px 10px rgba(0, 0, 139, 0.3);
            transition: all 0.1s;
        }

        .back-btn:hover i {
            transform: translateX(-5px);
        }

        .back-btn i {
            font-size: 1.2rem;
        }

        .navbar-text {
            color: white !important;
            font-weight: 600;
            font-size: 1.2rem;
            margin: 0;
        }

        .search-container {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }

        .search-container h2 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .form-control {
            border: 2px solid #e5e7eb;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .btn-primary {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
            border-radius: 8px;
            transition: transform 0.2s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
        }

        .result-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-top: 2rem;
        }

        .result-header {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem;
            position: relative;
        }

        .result-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .result-details {
            padding: 2rem;
        }

        .result-details dt {
            color: var(--text-light);
            font-weight: 500;
        }

        .result-details dd {
            color: var(--text-dark);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            gap: 0.75rem;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .status-badge.approved {
            background: #198754;
            color: white;
            box-shadow: 0 4px 15px rgba(25, 135, 84, 0.2);
        }

        .status-badge.rejected {
            background: #dc3545;
            color: white;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.2);
        }

        .status-badge.pending {
            background: #ffc107;
            color: #000;
            box-shadow: 0 4px 15px rgba(255, 193, 7, 0.2);
        }

        .status-badge i {
            font-size: 1rem;
        }

        .alert {
            border: none;
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--text-light);
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .search-container {
                margin: 1rem;
                padding: 1.5rem;
            }

            .result-header {
                padding: 1rem;
            }

            .result-details {
                padding: 1.5rem;
            }

            .btn-primary {
                width: 100%;
            }
        }
        :root {
            --primary-color: #00008B;
            --secondary-color: #000066;
            --success-color: #198754;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --text-color: #172b4d;
        }

        body {
            background-color: #f8f9fa;
            color: var(--text-color);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .navbar {
            background: var(--primary-color);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .search-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 2rem;
            margin-top: 2rem;
            border: 1px solid rgba(0,0,0,0.1);
        }

        .result-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
            border: 1px solid rgba(0,0,0,0.1);
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 30px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-badge.approved {
            background-color: rgba(25, 135, 84, 0.1);
            color: var(--success-color);
        }

        .status-badge.rejected {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
        }

        .status-badge.pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }

        .search-form {
            max-width: 600px;
            margin: 0 auto;
        }

        .result-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }

        .result-details dl {
            margin-bottom: 0;
        }

        .result-details dt {
            color: #6c757d;
            font-weight: 500;
        }

        .result-details dd {
            margin-bottom: 1rem;
        }

        .result-details dd:last-child {
            margin-bottom: 0;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: background-color 0.2s;
        }

        .back-btn:hover {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <a href="client_dashboard.php" class="back-btn">
        <i class="bi bi-arrow-left-circle-fill"></i>
        <span>Back to Dashboard</span>
    </a>

    <nav class="navbar navbar-dark">
        <div class="container">
            <span class="navbar-text text-center w-100">
                Application Status Check
            </span>
        </div>
    </nav>

    <div class="search-container">
    
            <h2 class="text-center mb-4">Check Your Application Status</h2>
            <form method="POST" class="search-form">
                <div class="mb-4">
                    <label for="full_name" class="form-label">Enter Your Name</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="full_name" name="full_name" placeholder="Enter your full name as in application" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                        <button type="submit" name="search" class="btn btn-primary" style="height: 100%;">
                            <i class="bi bi-search me-2"></i>Check Status
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($searchPerformed): ?>
            <?php if ($applicationFound): ?>
                <div class="result-card">
                    <div class="text-center mb-4">
                        <?php
                        $statusClass = '';
                        $statusIcon = '';
                        switch(strtolower($clientData['status'])) {
                            case 'approved':
                                $statusClass = 'approved';
                                $statusIcon = 'bi-check-circle-fill';
                                break;
                            case 'rejected':
                                $statusClass = 'rejected';
                                $statusIcon = 'bi-x-circle-fill';
                                break;
                            default:
                                $statusClass = 'pending';
                                $statusIcon = 'bi-clock-fill';
                        }
                        ?>
                        <span class="status-badge <?php echo strtolower($statusClass); ?>">
                            <i class="bi <?php echo $statusIcon; ?>"></i>
                            <?php echo $clientData['status']; ?>
                        </span>
                    </div>

                    <div class="result-details">
                        <dl class="row">
                            <dt class="col-sm-3">Full Name</dt>
                            <dd class="col-sm-9"><?php 
                                if (isset($clientData['fname'])) {
                                    echo htmlspecialchars($clientData['fname'] . ' ' . $clientData['mname'] . ' ' . $clientData['surname']); 
                                } else {
                                    echo htmlspecialchars($clientData['full_name']);
                                }
                            ?></dd>

                            <dt class="col-sm-3">Status</dt>
                            <dd class="col-sm-9"><?php echo htmlspecialchars($clientData['status']); ?></dd>

                            <?php if (!empty($clientData['admin_remarks'])): ?>
                                <dt class="col-sm-3">Admin Remarks</dt>
                                <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($clientData['admin_remarks'])); ?></dd>
                            <?php endif; ?>

                            <dt class="col-sm-3">Application Date</dt>
                            <dd class="col-sm-9"><?php echo date('F j, Y', strtotime($clientData['submission_date'] ?? $clientData['application_date'])); ?></dd>
                            
                            <?php if ($filledAppData || !empty($clientData['form_path'])): ?>
                            <dt class="col-sm-3">Form Submission</dt>
                            <dd class="col-sm-9">
                                <span class="badge bg-info text-white">Form Submitted</span>
                                <small class="d-block mt-1 text-muted">Your application form has been received and is being reviewed.</small>
                            </dd>
                            <?php endif; ?>
                        </dl>
                    </div>
                </div>
            <?php else: ?>
                <div class="result-card">
                    <div class="result-header">
                        <i class="bi bi-exclamation-circle text-warning" style="font-size: 2rem;"></i>
                        <p class="mt-3"><?php echo $error; ?></p>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
