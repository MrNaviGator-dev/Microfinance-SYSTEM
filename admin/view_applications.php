<?php
// Debug session issues
session_start();

// Log session data for debugging
file_put_contents('session_debug.txt', date('Y-m-d H:i:s') . ' - SESSION DATA: ' . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Check for Admin session
if (empty($_SESSION['Admin'])) {
    file_put_contents('session_debug.txt', date('Y-m-d H:i:s') . ' - SESSION MISSING! Redirecting to home_loan_dashboard.php' . "\n", FILE_APPEND);
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Initialize variables
$message = '';

// Check and add status and admin_remarks columns if they don't exist
$checkStatusColumn = $conn->query("SHOW COLUMNS FROM clients1 LIKE 'status'");
if ($checkStatusColumn->num_rows === 0) {
    $conn->query("ALTER TABLE clients1 ADD COLUMN status VARCHAR(20) DEFAULT 'Pending'");
}

$checkRemarksColumn = $conn->query("SHOW COLUMNS FROM clients1 LIKE 'admin_remarks'");
if ($checkRemarksColumn->num_rows === 0) {
    $conn->query("ALTER TABLE clients1 ADD COLUMN admin_remarks TEXT");
}

// Process client registration approve/reject actions
if (isset($_POST['action']) && isset($_POST['client_id'])) {
    $client_id = intval($_POST['client_id']);
    $action = strtolower($_POST['action']);
    $remarks = isset($_POST['remarks']) ? $conn->real_escape_string($_POST['remarks']) : '';
    
    if ($action === 'approve' || $action === 'reject' || $action === 'pending') {
        // Set status based on action
        switch($action) {
            case 'approve':
                $status = 'Approved';
                break;
            case 'reject':
                $status = 'Rejected';
                break;
            default:
                $status = 'Pending';
        }
        
        // Update the client status and remarks in clients1 table
        $status = $conn->real_escape_string($status);
        $updateQuery = "UPDATE clients1 SET status = '$status', admin_remarks = '$remarks' WHERE id = $client_id";
        
        if ($conn->query($updateQuery)) {
            $message = "<div class='alert alert-success'>Client registration has been " . strtolower($status) . " successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error updating client status!</div>";
        }
    }
}

// Fetch client registrations with all related information
$query = "SELECT 
            c1.id, 
            c1.fname, 
            c1.mname, 
            c1.surname, 
            c1.phoneNumber, 
            c1.DOB, 
            c1.email, 
            c1.gender,
            c1.region, 
            c1.district, 
            c1.street,
            COALESCE(c1.status, 'Pending') as status,
            c2.id_type, 
            c2.occupation, 
            c2.address, 
            c2.id_number, 
            c2.id_attachment, 
            c2.passport_photo,
            g.kin1_first_name, 
            g.kin1_last_name, 
            g.kin1_relationship, 
            g.kin1_phone_number, 
            g.kin1_region, 
            g.kin1_district, 
            g.kin1_street
          FROM clients1 c1
          LEFT JOIN clients2 c2 ON c1.id = c2.id
          LEFT JOIN guarantor g ON c1.id = g.id
          ORDER BY c1.id DESC";
$result = $conn->query($query);

// For counting different registration statuses
$total = 0;
$pending = 0;
$approved = 0;
$rejected = 0;

if ($result) {
    $total = $result->num_rows;
    
    // Count statuses from clients1 table
    $countQuery = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'Pending' OR status IS NULL THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
                  FROM clients1";
    $countResult = $conn->query($countQuery);
    
    if ($countResult && $row = $countResult->fetch_assoc()) {
        $pending = $row['pending'] ?: 0;
        $approved = $row['approved'] ?: 0;
        $rejected = $row['rejected'] ?: 0;
    }
}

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
    <title>Client Applications - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            /* Dark blue color palette */
            --primary-color: #00008B;
            --primary-dark: #000066;
            --primary-light: rgba(0, 0, 139, 0.1);
            --secondary-color: #4361ee;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --white: #ffffff;
            --light-bg: #f3f4f6;
            
            /* Spacing system */
            --space-xs: 0.25rem;
            --space-sm: 0.5rem;
            --space-md: 0.75rem;
            --space-lg: 1rem;
            --space-xl: 1.5rem;
            
            /* Border radius */
            --radius-sm: 0.25rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-full: 9999px;
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
        }
        
        body {
            background-color: var(--light-bg);
            color: var(--text-dark);
        }

        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,139,0.2);
        }

        .title {
            flex: 1;
            text-align: center;
        }

        .title h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-sm);
            padding: var(--space-sm) var(--space-md);
            background-color: transparent;
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: var(--radius-md);
            text-decoration: none;
            transition: all 0.2s;
            font-weight: 500;
            font-size: 0.875rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .back-btn:hover {
            background-color: rgba(255,255,255,0.1);
            color: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .back-btn i {
            margin-right: 6px;
        }

        .container {
            padding: 1.5rem 1rem;
        }

        .card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            border: none;
            overflow: hidden;
        }

        .card-header {
            padding: 1rem 1.25rem;
            background: linear-gradient(145deg, var(--primary-light), rgba(255,255,255,0.9));
            border-bottom: 1px solid rgba(0,0,0,0.05);
            position: relative;
        }

        .card-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, 
                transparent 0%, 
                rgba(0,0,139,0.1) 50%, 
                transparent 100%);
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
            font-size: 1.125rem;
        }

        .status-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .status-card {
            border-radius: 10px;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            background: linear-gradient(145deg, #ffffff, #f5f7ff);
            box-shadow: 0 3px 8px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .status-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .status-card h3 {
            font-size: 1.8rem;
            font-weight: 600;
            margin: 0;
            line-height: 1;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
            margin-bottom: 0.5rem;
        }

        .status-card p {
            color: var(--text-light);
            font-size: 0.875rem;
            margin-bottom: 0;
        }

        .status-card.all h3 {
            color: var(--secondary-color);
        }

        .status-card.pending h3 {
            color: var(--warning);
        }

        .status-card.approved h3 {
            color: var(--success);
        }

        .status-card.rejected h3 {
            color: var(--danger);
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: var(--space-lg);
            --bs-table-hover-bg: rgba(0, 0, 139, 0.03);
        }

        .table th {
            background-color: var(--white);
            color: var(--text-light);
            font-weight: 600;
            text-align: left;
            padding: var(--space-md) var(--space-lg);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            position: relative;
            z-index: 10;
            border-bottom: 2px solid var(--light-bg);
        }

        .table td {
            padding: var(--space-md) var(--space-lg);
            vertical-align: middle;
            border-bottom: 1px solid var(--light-bg);
            font-size: 0.95rem;
            color: var(--text-dark);
        }
        
        .table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: var(--light-bg);
        }

        .action-dropdown .dropdown-toggle::after {
            display: none;
        }

        .action-dropdown .dropdown-toggle {
            background-color: var(--primary-light);
            color: var(--primary-color);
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
        }
        
        .action-dropdown .dropdown-toggle:hover {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .action-dropdown .dropdown-menu {
            min-width: 10rem;
            padding: 0.75rem 0;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border: none;
            border-radius: var(--radius-lg);
            margin-top: 0.5rem;
        }

        .action-dropdown .dropdown-item {
            padding: var(--space-md) var(--space-lg);
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            transition: background-color 0.2s ease;
            font-weight: 500;
        }
        
        .action-dropdown .dropdown-item:hover {
            background-color: var(--primary-light);
        }

        .action-dropdown .dropdown-item i {
            margin-right: 0.5rem;
            width: 1rem;
            text-align: center;
        }

        .action-dropdown .dropdown-item.approve {
            color: var(--success);
        }

        .action-dropdown .dropdown-item.reject {
            color: var(--danger);
        }

        .action-dropdown .dropdown-item.pending {
            color: var(--warning);
        }

        .badge {
            padding: var(--space-xs) var(--space-md);
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: var(--space-xs);
            border-radius: var(--radius-full);
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            line-height: 1.5;
            min-width: 85px;
            text-align: center;
            justify-content: center;
        }

        .badge i {
            font-size: 0.8em;
        }

        .badge-approved {
            background-color: var(--success) !important;
            color: white !important;
        }

        .badge-rejected {
            background-color: var(--danger) !important;
            color: white !important;
        }

        .badge-pending {
            background-color: var(--warning) !important;
            color: #4b3800 !important;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            background-color: var(--primary-light);
            border: 1px dashed var(--primary-color);
            border-radius: 8px;
            margin: 1rem 0;
        }

        .empty-state i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
            opacity: 0.7;
        }

        .empty-state h3 {
            margin-bottom: 0.75rem;
            color: var(--primary-color);
            font-weight: 600;
        }

        .empty-state p {
            color: var(--text-dark);
            margin-bottom: 0;
            font-size: 0.95rem;
            opacity: 0.8;
        }


        .status-select {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            background-color: #fff;
        }

        .update-status {
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .update-status i {
            font-size: 0.75rem;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .status-cards {
                grid-template-columns: repeat(auto-fit, minmax(100%, 1fr));
            }
            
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
            <h1>Client Registration Management</h1>
        </div>
        <div style="width: 115px;"></div>
    </header>

    <div class="container">
        <?php if(isset($message)) echo $message; ?>

        <!-- Status Cards -->
        <div class="status-cards">
            <div class="status-card all">
                <h3><?php echo $total; ?></h3>
                <p>Total Registrations</p>
            </div>
            <div class="status-card pending">
                <h3><?php echo $pending; ?></h3>
                <p>Pending Registrations</p>
            </div>
            <div class="status-card approved">
                <h3><?php echo $approved; ?></h3>
                <p>Approved Registrations</p>
            </div>
            <div class="status-card rejected">
                <h3><?php echo $rejected; ?></h3>
                <p>Rejected Registrations</p>
            </div>
        </div>

        <!-- Applications Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span style="font-size: 1.25rem; font-weight: 600; color: var(--primary-color);">Client Applications</span>
            </div>
            <div class="card-body">
                <!-- Pending Applications Section -->
                <div class="mb-4">
                    <h4 class="text-primary mb-4" style="font-size: 1.4rem; font-weight: 600; color: var(--primary-color); padding-bottom: 0.5rem; border-bottom: 2px solid var(--primary-light);">Pending Applications</h4>
                    <?php
                    // Check if there are any pending applications
                    $hasPendingApplications = false;
                    if ($result && $result->num_rows > 0) {
                        mysqli_data_seek($result, 0); // Reset pointer
                        while ($checkRow = $result->fetch_assoc()) {
                            if ($checkRow['status'] === 'Pending') {
                                $hasPendingApplications = true;
                                break;
                            }
                        }
                        mysqli_data_seek($result, 0); // Reset pointer again
                    }

                    if ($hasPendingApplications): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Contact</th>
                                        <th>ID Info</th>
                                        <th>Guarantor</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php 
                                $result->data_seek(0);
                                while ($row = $result->fetch_assoc()): 
                                    $fullName = $row['fname'] . ' ' . ($row['mname'] ? $row['mname'] . ' ' : '') . $row['surname'];
                                    $contact = $row['phoneNumber'] ? $row['phoneNumber'] : $row['email'];
                                    $idInfo = $row['id_type'] ? $row['id_type'] . ': ' . $row['id_number'] : 'Not provided';
                                    $guarantorName = $row['kin1_first_name'] ? $row['kin1_first_name'] . ' ' . $row['kin1_last_name'] : 'Not provided';
                                    $guarantorRelationship = $row['kin1_relationship'] ? '(' . $row['kin1_relationship'] . ')' : '';
                                    $statusText = $row['status'] ?: 'Pending';
                                    
                                    // Only show pending applications in this section
                                    if ($statusText === 'Pending'):
                                ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($fullName); ?></td>
                                        <td><?php echo htmlspecialchars($contact); ?></td>
                                        <td><?php echo htmlspecialchars($idInfo); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($guarantorName); ?>
                                            <?php if($guarantorRelationship): ?>
                                                <div class="small text-muted"><?php echo htmlspecialchars($guarantorRelationship); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            switch($statusText) {
                                                case 'Approved':
                                                    echo "<div class='badge badge-approved'><i class='fas fa-check-circle'></i> Approved</div>";
                                                    break;
                                                case 'Rejected':
                                                    echo "<div class='badge badge-rejected'><i class='fas fa-times-circle'></i> Rejected</div>";
                                                    break;
                                                default:
                                                    echo "<div class='badge badge-pending'><i class='fas fa-clock'></i> Pending</div>";
                                            }
                                            ?>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <!-- View Details Button -->
                                            <a href="view_application_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm" style="background-color: #4361ee; color: white; min-width: 100px; margin-right: 8px;">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            
                                            <!-- Update Status Button -->
                                            <button class="btn btn-sm" style="background-color: #4361ee; color: white; min-width: 100px;" onclick="showActionModal('pending', <?php echo $row['id']; ?>)">
                                                <i class="fas fa-edit"></i> Update
                                            </button>
                                        </td>
                                    </tr>
                                <?php endif; endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No Pending Applications</h3>
                            <p>There are currently no pending applications to review.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Processed Applications Section -->
                <div>
                    <h4 class="text-primary mb-3">Processed Applications</h4>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Contact</th>
                                        <th>ID Info</th>
                                        <th>Guarantor</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php 
                                mysqli_data_seek($result, 0); // Reset result pointer
                                while ($row = $result->fetch_assoc()): 
                                    $fullName = $row['fname'] . ' ' . ($row['mname'] ? $row['mname'] . ' ' : '') . $row['surname'];
                                    $contact = $row['phoneNumber'];
                                    $idInfo = $row['id_type'] ? $row['id_type'] . ': ' . $row['id_number'] : 'Not provided';
                                    $guarantorName = $row['kin1_first_name'] ? $row['kin1_first_name'] . ' ' . $row['kin1_last_name'] : 'Not provided';
                                    $guarantorRelationship = $row['kin1_relationship'] ? '(' . $row['kin1_relationship'] . ')' : '';
                                    $statusText = $row['status'] ?: 'Pending';
                                    
                                    // Only show approved and rejected applications in this section
                                    if ($statusText !== 'Pending'):
                                ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($fullName); ?></td>
                                        <td><?php echo htmlspecialchars($contact); ?></td>
                                        <td><?php echo htmlspecialchars($idInfo); ?></td>
                                        <td>
                                            <?php if ($guarantorName !== 'Not provided'): ?>
                                                <?php echo htmlspecialchars($guarantorName); ?>
                                                <?php if ($guarantorRelationship): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($guarantorRelationship); ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Not provided</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            if ($row['status'] === 'Approved') {
                                                echo "<div class='badge badge-approved'>Approved</div>";
                                            } elseif ($row['status'] === 'Rejected') {
                                                echo "<div class='badge badge-rejected'>Rejected</div>";
                                            }
                                            ?>
                                        </td>
                                        <td>
                                             <button class="btn btn-sm" style="background-color: #4361ee; color: white; white-space: nowrap;" onclick="showSimpleActionModal(<?php echo $row['id']; ?>, '<?php echo $row['status']; ?>')">
                                                 <i class="fas fa-edit"></i> Change Status
                                             </button>
                                         </td>
                                    </tr>
                                <?php endif; endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No Processed Applications</h3>
                            <p>There are currently no approved or rejected applications.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Modal -->
    <div class="modal fade" id="actionModal" tabindex="-1" aria-labelledby="actionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalLabel">Update Client Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" id="actionForm" onsubmit="return validateForm()">
                    <div class="modal-body">
                        <input type="hidden" name="client_id" id="modalClientId" required>
                        <div class="mb-3">
                            <label for="remarks" class="form-label">Admin Remarks</label>
                            <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter any remarks about this status change" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="modalSubmitBtn">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alerts after 4 seconds
            let alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 500);
                }, 4000);
            });
        });

        // Form validation
        function validateForm() {
            const clientId = document.getElementById('modalClientId').value;
            const statusSelect = document.getElementById('statusSelect');
            const remarks = document.getElementById('remarks').value;

            if (!clientId || !statusSelect || !statusSelect.value || !remarks.trim()) {
                alert('Please fill in all required fields');
                return false;
            }
            return true;
        }

        // Function to show action modal for dropdown actions
        function showActionModal(currentStatus, clientId) {
            if (!clientId) {
                alert('Error: No client selected');
                return;
            }

            const modal = new bootstrap.Modal(document.getElementById('actionModal'));
            document.getElementById('modalClientId').value = clientId;
            
            // Remove existing dropdown if it exists
            const existingDropdown = document.querySelector('#statusSelect');
            if (existingDropdown) {
                existingDropdown.closest('.mb-3').remove();
            }
            
            // Create status selection dropdown
            let statusHtml = `
                <div class="mb-3">
                    <label for="statusSelect" class="form-label">Select New Status</label>
                    <select class="form-select" id="statusSelect" name="action" required>
                        <option value="" disabled>Choose status...</option>
                        <option value="approve" ${currentStatus === 'approved' ? 'selected' : ''}>Approved</option>
                        <option value="reject" ${currentStatus === 'rejected' ? 'selected' : ''}>Rejected</option>
                        <option value="pending" ${currentStatus === 'pending' ? 'selected' : ''}>Pending</option>
                    </select>
                </div>
            `;

            // Insert status dropdown before remarks
            const remarksDiv = document.querySelector('#actionForm .modal-body .mb-3');
            remarksDiv.insertAdjacentHTML('beforebegin', statusHtml);
            
            // Set modal title
            document.getElementById('actionModalLabel').textContent = 'Update Application Status';
            
            // Clear previous remarks
            document.getElementById('remarks').value = '';
            
            // Show modal
            modal.show();
        }
        
        // Function to show simple action modal for processed applications
        function showSimpleActionModal(clientId, currentStatus) {
            if (!clientId) {
                alert('Error: No client selected');
                return;
            }
            
            // Create a form and submit it directly
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = window.location.href;
            
            // Client ID input
            const clientIdInput = document.createElement('input');
            clientIdInput.type = 'hidden';
            clientIdInput.name = 'client_id';
            clientIdInput.value = clientId;
            form.appendChild(clientIdInput);
            
            // Show modal for remarks and status selection
            const modal = new bootstrap.Modal(document.getElementById('actionModal'));
            document.getElementById('modalClientId').value = clientId;
            
            // Remove existing dropdown if it exists
            const existingDropdown = document.querySelector('#statusSelect');
            if (existingDropdown) {
                existingDropdown.closest('.mb-3').remove();
            }
            
            // Create status selection dropdown
            let statusHtml = `
                <div class="mb-3">
                    <label for="statusSelect" class="form-label">Select New Status</label>
                    <select class="form-select" id="statusSelect" name="action" required>
                        <option value="" disabled selected>Choose status...</option>
                        <option value="approve">Approved</option>
                        <option value="reject">Rejected</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
            `;

            // Insert status dropdown before remarks
            const remarksDiv = document.querySelector('#actionForm .modal-body .mb-3');
            remarksDiv.insertAdjacentHTML('beforebegin', statusHtml);
            
            // Set modal title
            document.getElementById('actionModalLabel').textContent = 'Update Application Status';
            
            // Clear previous remarks
            document.getElementById('remarks').value = '';
            
            // Show modal
            modal.show();
        }
    </script>
</body>
</html>