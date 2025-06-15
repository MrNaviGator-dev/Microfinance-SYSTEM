<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

// Database connection
require_once("../connect.php");

// Check if the ID parameter exists
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Redirect back to the applications page if no ID is provided
    header("location:view_applications.php?error=No application ID provided");
    exit();
}

$application_id = intval($_GET['id']);

// Fetch client information from all tables with proper joins
$query = "SELECT 
    c1.*, 
    c1.id as application_id,
    c1.created_at as submission_date,
    c2.id_type, c2.occupation, c2.address, c2.id_number, c2.id_attachment, c2.passport_photo,
    g.kin1_first_name, g.kin1_last_name, g.kin1_relationship, g.kin1_phone_number, g.kin1_region, g.kin1_district, g.kin1_street
  FROM clients1 c1
  LEFT JOIN clients2 c2 ON c1.id = c2.id
  LEFT JOIN guarantor g ON c1.id = g.id
  WHERE c1.id = ?";

try {
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $application_id);
    $success = $stmt->execute();
    
    if (!$success) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    if (!$result) {
        throw new Exception("Getting result failed: " . $stmt->error);
    }
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error retrieving application details: " . $e->getMessage() . "</div>";
    echo "<a href='view_applications.php' class='btn btn-primary'>Back to Applications</a>";
    exit();
}

if ($result->num_rows === 0) {
    // No application found with the given ID
    header("location:view_applications.php");
    exit();
}

$client = $result->fetch_assoc();

// Format submission date if available
$submission_date = isset($client['submission_date']) && !empty($client['submission_date']) ? date('F j, Y h:i A', strtotime($client['submission_date'])) : 'Not available';

// Get application ID
$application_id = isset($client['application_id']) ? $client['application_id'] : (isset($client['id']) ? $client['id'] : 'Not available');

// Apply isset checks to all client data
function getClientData($client, $field, $default = 'Not provided') {
    return isset($client[$field]) && !empty($client[$field]) ? $client[$field] : $default;
}

// Get status information
$status = getClientData($client, 'status', 'Pending');
$status_class = '';
switch($status) {
    case 'Approved':
        $status_class = 'bg-success';
        break;
    case 'Rejected':
        $status_class = 'bg-danger';
        break;
    default:
        $status_class = 'bg-warning';
        break;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Details - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #00008B;
            --primary-light: rgba(0, 0, 139, 0.1);
        }
        
        body {
            background-color: #f9fafb;
            font-family: 'Times New Roman', Times, serif;
        }

        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: 'Times New Roman', Times, serif;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            font-family: 'Times New Roman', Times, serif;
        }

        .card {
            margin-bottom: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .card-header {
            background-color: var(--primary-light);
            font-weight: 700;
            color: var(--primary-color);
            font-family: 'Times New Roman', Times, serif;
        }

        .card-body strong {
            color: #000;
            font-family: 'Times New Roman', Times, serif;
        }

        .card-body p {
            margin-bottom: 1rem;
            color: #333;
            font-family: 'Times New Roman', Times, serif;
        }

        .badge {
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-update-status {
            background-color: #4361ee;
            color: white;
            font-family: 'Times New Roman', Times, serif;
        }

        /* Modal Styles */
        .modal-title {
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
        }

        .modal-body label {
            font-weight: 700;
            color: #333;
            font-family: 'Times New Roman', Times, serif;
        }

        .modal-body input,
        .modal-body select,
        .modal-body textarea {
            font-size: 1rem;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 1rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .modal-footer button {
            font-weight: 700;
            padding: 0.5rem 1.5rem;
            font-family: 'Times New Roman', Times, serif;
        }
    </style>
</head>
<body>
    <header class="header">
        <a href="view_applications.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Applications
        </a>
        <h1 style="font-size: 1.25rem; margin: 0;">Application Details</h1>
        <div style="width: 100px;"></div>
    </header>

    <div class="container py-4">
        <!-- Application Overview Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Application Overview</span>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-update-status" data-bs-toggle="modal" data-bs-target="#updateStatusModal">
                        <i class="fas fa-edit me-1"></i> Update Status
                    </button>
                    <span class="badge <?php echo $status_class; ?> px-3 py-2">
                        <?php if($status === 'Approved'): ?>
                            <i class="fas fa-check-circle me-1"></i>
                        <?php elseif($status === 'Rejected'): ?>
                            <i class="fas fa-times-circle me-1"></i>
                        <?php else: ?>
                            <i class="fas fa-clock me-1"></i>
                        <?php endif; ?>
                        <?php echo $status; ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Application ID:</strong> <span class="badge bg-dark">#<?php echo $application_id; ?></span></p>
                        <p><strong>Submission Date:</strong> <span class="text-primary"><?php echo $submission_date; ?></span></p>
                    </div>
                    <div class="col-md-6">
                        <p>
                            <strong>Status:</strong> 
                            <span class="badge <?php echo $status_class; ?>"><?php echo $status; ?></span>
                        </p>
                        <p><strong>Remarks:</strong> <?php echo htmlspecialchars(getClientData($client, 'admin_remarks', '')); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Personal Information Card -->
        <div class="card">
            <div class="card-header">Personal Information</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Full Name:</strong> 
                            <?php echo htmlspecialchars(getClientData($client, 'fname', '') . ' ' . getClientData($client, 'mname', '') . ' ' . getClientData($client, 'surname', '')); ?>
                        </p>
                        <p><strong>Gender:</strong> <?php echo htmlspecialchars(getClientData($client, 'gender', 'Not provided')); ?></p>
                        <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars(getClientData($client, 'DOB', 'Not provided')); ?></p>
                        <p><strong>Phone Number:</strong> <?php echo htmlspecialchars(getClientData($client, 'phoneNumber', 'Not provided')); ?></p>
                        <p><strong>Email Address:</strong> <?php echo htmlspecialchars(getClientData($client, 'email', 'Not provided')); ?></p>
                    </div>
                    <div class="col-md-6 text-center">
                        <div class="mb-2"><strong>Passport Photo</strong></div>
                        <?php 
                        $passport_photo = getClientData($client, 'passport_photo', '');
                        $passport_paths = [
                            "../uploads/" . $passport_photo,
                            "../clients/uploads/" . $passport_photo,
                            "../" . $passport_photo,
                            $passport_photo
                        ];
                        
                        $photo_exists = false;
                        $photo_path = '';
                        
                        if (!empty($passport_photo)) {
                            foreach ($passport_paths as $path) {
                                if (file_exists($path)) {
                                    $photo_exists = true;
                                    $photo_path = $path;
                                    break;
                                }
                            }
                        }
                        
                        if ($photo_exists): 
                        ?>
                            <img src="<?php echo $photo_path; ?>" 
                                 alt="Client's Passport Photo" 
                                 class="img-fluid rounded" 
                                 style="max-height: 200px; border: 2px solid #dee2e6;">
                        <?php else: ?>
                            <div class="text-muted" style="border: 2px dashed #dee2e6; padding: 50px 20px; border-radius: 5px;">
                                <i class="fas fa-user-circle" style="font-size: 60px; color: #adb5bd;"></i>
                                <p class="mt-2">No passport photo available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Guarantor Information Card -->
        <div class="card">
            <div class="card-header">Guarantor Information</div>
            <div class="card-body">
                <?php if (isset($client['kin1_first_name']) || isset($client['kin1_last_name'])): ?>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Primary Guarantor:</strong> 
                            <?php echo htmlspecialchars(getClientData($client, 'kin1_first_name', '') . ' ' . getClientData($client, 'kin1_last_name', '')); ?>
                        </p>
                        <p><strong>Relationship:</strong> <?php echo htmlspecialchars(getClientData($client, 'kin1_relationship', 'Not provided')); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Phone Number:</strong> <?php echo htmlspecialchars(getClientData($client, 'kin1_phone_number', 'Not provided')); ?></p>
                        <p><strong>Address:</strong> <?php 
                            $region = getClientData($client, 'kin1_region', '');
                            $district = getClientData($client, 'kin1_district', '');
                            $street = getClientData($client, 'kin1_street', '');
                            $address = '';
                            if (!empty($region)) $address .= $region . ', ';
                            if (!empty($district)) $address .= $district . ', ';
                            if (!empty($street)) $address .= $street;
                            if (empty($address)) $address = 'Not provided';
                            echo htmlspecialchars($address);
                        ?></p>
                    </div>
                </div>
                <?php else: ?>
                <p>No guarantor information available.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ID Information Card -->
        <div class="card">
            <div class="card-header">Identification Information</div>
            <div class="card-body">
                <?php if (isset($client['id_type']) || isset($client['id_number'])): ?>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>ID Type:</strong> <?php echo htmlspecialchars(getClientData($client, 'id_type', 'Not provided')); ?></p>
                        <p><strong>ID Number:</strong> <?php echo htmlspecialchars(getClientData($client, 'id_number', 'Not provided')); ?></p>
                        <p><strong>Occupation:</strong> <?php echo htmlspecialchars(getClientData($client, 'occupation', 'Not provided')); ?></p>
                    </div>
                    <div class="col-md-6 text-center">
                        <div class="mb-2"><strong>ID Document</strong></div>
                        <?php 
                        $id_attachment = getClientData($client, 'id_attachment', '');
                        
                        // Check different possible paths
                        $id_paths = [
                            "../uploads/" . $id_attachment,
                            "../clients/uploads/" . $id_attachment,
                            "../" . $id_attachment,
                            $id_attachment
                        ];
                        
                        $id_exists = false;
                        $id_path = '';
                        
                        // Find which path exists
                        if (!empty($id_attachment)) {
                            foreach ($id_paths as $path) {
                                if (file_exists($path)) {
                                    $id_exists = true;
                                    $id_path = $path;
                                    break;
                                }
                            }
                        }
                        
                        if ($id_exists) {
                            $file_ext = pathinfo($id_attachment, PATHINFO_EXTENSION);
                            if (in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png', 'gif'])) {
                        ?>
                            <!-- Display image thumbnail -->
                            <img src="<?php echo $id_path; ?>" 
                                 alt="Client's ID Document" 
                                 class="img-fluid rounded" 
                                 style="max-height: 120px; border: 2px solid #dee2e6; cursor: pointer;"
                                 onclick="document.getElementById('idDocumentModal').classList.add('show'); document.getElementById('idDocumentModal').style.display = 'block';">
                        <?php } else { ?>
                            <!-- Display icon for non-image files -->
                            <div class="text-center mb-2" style="cursor: pointer;" 
                                 onclick="document.getElementById('idDocumentModal').classList.add('show'); document.getElementById('idDocumentModal').style.display = 'block';">
                                <i class="fas fa-file-alt" style="font-size: 80px; color: #4361ee;"></i>
                                <p><?php echo strtoupper($file_ext); ?> Document</p>
                            </div>
                        <?php } ?>
                            
                            <!-- Download Document button -->
                            <a href="<?php echo $id_path; ?>" class="btn btn-sm mt-2" style="background-color: #4361ee; color: white;" download>
                                <i class="fas fa-download"></i> Download Document
                            </a>
                            
                            <!-- Modal structure -->
                            <div class="modal" id="idDocumentModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #4361ee; color: white;">
                                            <h5 class="modal-title">Client ID Document</h5>
                                            <button type="button" class="btn-close btn-close-white" 
                                                    onclick="document.getElementById('idDocumentModal').classList.remove('show'); document.getElementById('idDocumentModal').style.display = 'none';"></button>
                                        </div>
                                        <div class="modal-body text-center">
                                            <?php if (in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png', 'gif'])) { ?>
                                                <img src="<?php echo $id_path; ?>" class="img-fluid" alt="Client ID Document">
                                            <?php } else { ?>
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle"></i> This file type (<?php echo strtoupper($file_ext); ?>) cannot be previewed directly. Please download to view.
                                                </div>
                                                <div class="text-center mb-3">
                                                    <i class="fas fa-file-alt" style="font-size: 100px; color: #4361ee;"></i>
                                                    <p class="mt-2"><?php echo $id_attachment; ?></p>
                                                </div>
                                            <?php } ?>
                                        </div>
                                        <div class="modal-footer">
                                            <a href="<?php echo $id_path; ?>" class="btn btn-success" download>
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                            <button type="button" class="btn btn-secondary" 
                                                    onclick="document.getElementById('idDocumentModal').classList.remove('show'); document.getElementById('idDocumentModal').style.display = 'none';">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } else { ?>
                            <!-- No ID document available -->
                            <div class="text-muted" style="border: 2px dashed #dee2e6; padding: 40px 20px; border-radius: 5px;">
                                <i class="fas fa-id-card" style="font-size: 40px; color: #adb5bd;"></i>
                                <p class="mt-2">No ID document available</p>
                            </div>
                        <?php } ?>
                    </div>
                </div>
                <?php else: ?>
                <p>No identification information available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="updateStatusModalLabel">
                        <i class="fas fa-edit me-2"></i>
                        Update Application Status
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="update_status.php">
                    <div class="modal-body">
                        <input type="hidden" name="client_id" value="<?php echo $application_id; ?>">
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="">Select Status</option>
                                <option value="Pending" <?php echo ($status === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="Approved" <?php echo ($status === 'Approved') ? 'selected' : ''; ?>>Approved</option>
                                <option value="Rejected" <?php echo ($status === 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="remarks" class="form-label">Remarks</label>
                            <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter any remarks about this status change" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>