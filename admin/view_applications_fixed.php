<?php
session_start();
if (empty($_SESSION['Admin'])) {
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
            --primary-color: #00008B;
            --primary-dark: #000066;
            --primary-light: rgba(0, 0, 139, 0.1);
            --secondary-color: #4361ee;
            --text-dark: #333333;
            --text-light: #555555;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --white: #ffffff;
            --light-bg: #f5f5f5;
            --card-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            --transition: all 0.2s ease;
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            line-height: 1.5;
            font-size: 16px;
        }

        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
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
            padding: 8px 16px;
            background-color: transparent;
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 0.875rem;
        }

        .back-btn:hover {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }

        .back-btn i {
            margin-right: 6px;
        }

        .container {
            padding: 1.5rem 1rem;
        }

        .card {
            background-color: white;
            border-radius: 8px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            overflow: hidden;
            border: 1px solid #e5e5e5;
        }
        
        .card:hover {
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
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
            font-size: 1.2rem;
            border-bottom: 1px solid #e5e5e5;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #f9f9f9;
        }
        
        .card-header i {
            font-size: 1.2rem;
        }

        .status-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .status-card {
            background: linear-gradient(145deg, #ffffff, #f5f7ff);
            box-shadow: 0 3px 8px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .status-card h3 {
            font-size: 2.25rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-card h3 {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
            margin-bottom: 0.5rem;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table th {
            background-color: #f0f0f0;
            color: var(--text-dark);
            font-weight: 600;
            text-align: left;
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            position: sticky;
            top: 72px;
            z-index: 10;
            border-bottom: 2px solid #ddd;
        }

        .table td {
            padding: 0.75rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e5e5e5;
            font-size: 0.95rem;
            color: #333;
        }

        .badge {
            padding: 0.4em 0.8em;
            font-size: 0.8em;
            font-weight: 500;
            border-radius: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            min-width: 85px;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
        }

        .badge i {
            font-size: 0.8em;
        }

        .badge-approved {
            background: #28a745;
            color: white;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.2);
        }

        .badge-rejected {
            background: #dc3545;
            color: white;
            box-shadow: 0 2px 4px rgba(220, 53, 69, 0.2);
        }

        .badge-pending {
            background: #ffc107;
            color: #333;
            box-shadow: 0 2px 4px rgba(255, 193, 7, 0.2);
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
        }

        .empty-state p {
            font-weight: 600;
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
        <a href="admin_home_dashboard.php" class="back-btn">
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
                <i class="fas fa-clipboard-list"></i>
                Client Applications
            </div>
            <div class="card-body">
                <!-- Pending Applications Section -->
                <div class="mb-4">
                    <h4 class="text-primary mb-4"><i class="fas fa-hourglass-half me-2"></i> Pending Applications</h4>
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
                                    
                                    // Show all applications in this section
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
                                        <td class="d-flex align-items-center">
                                            <!-- View Details Button -->
                                            <a href="view_application_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary view-button">
                                                <i class="fas fa-eye"></i> Details
                                            </a>
                                            
                                            <!-- Status Actions -->
                                            <div class="dropdown action-dropdown">
                                                <button class="btn dropdown-toggle" type="button" id="actionDropdown<?php echo $row['id']; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu" aria-labelledby="actionDropdown<?php echo $row['id']; ?>">
                                                    <li>
                                                        <button type="button" class="dropdown-item approve" onclick="showActionModal('approve', <?php echo $row['id']; ?>)">
                                                            <i class="fas fa-check-circle"></i> Approved
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <button type="button" class="dropdown-item reject" onclick="showActionModal('reject', <?php echo $row['id']; ?>)">
                                                            <i class="fas fa-times-circle"></i> Rejected
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <button type="button" class="dropdown-item pending" onclick="showActionModal('pending', <?php echo $row['id']; ?>)">
                                                            <i class="fas fa-clock"></i> Mark as Pending
                                                        </button>
                                                    </li>
                                                    
                                                    
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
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
                    <h4 class="text-primary mb-4"><i class="fas fa-check-double me-2"></i> Processed Applications</h4>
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
                                    
                                    // Show all applications in this section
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
                                        <td class="d-flex align-items-center gap-2">
                                             <button class="btn btn-primary" onclick="showSimpleActionModal(<?php echo $row['id']; ?>, '<?php echo $row['status']; ?>')" style="font-size: 0.95rem; padding: 0.4rem 0.75rem;">
                                                 <i class="fas fa-edit"></i> Change Status
                                             </button>
                                             <a href="view_application_details.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary view-button" style="font-size: 0.95rem; padding: 0.4rem 0.75rem;">
                                                 <i class="fas fa-eye"></i> View
                                             </a>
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
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
                <div class="modal-header" style="background-color: var(--primary-color); color: white; border-bottom: none;">
                    <h5 class="modal-title" id="actionModalLabel">Update Client Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" id="actionForm" onsubmit="return validateForm()">
                    <div class="modal-body p-3">
                        <input type="hidden" name="client_id" id="modalClientId" required>
                        <div class="mb-3">
                            <label for="remarks" class="form-label"><strong>Admin Remarks</strong></label>
                            <textarea class="form-control" id="remarks" name="remarks" rows="3" 
                                style="border: 1px solid #ccc;" 
                                placeholder="Enter any remarks about this status change" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #eee;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" id="modalSubmitBtn">
                            <i class="fas fa-check me-1"></i> Update Status
                        </button>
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
                    <label for="statusSelect" class="form-label"><strong>Select New Status</strong></label>
                    <select class="form-select form-select-lg" id="statusSelect" name="action" required style="font-size: 1rem; height: auto; padding: 0.5rem;">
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