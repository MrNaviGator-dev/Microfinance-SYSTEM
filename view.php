<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "2025");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to safely get file URL
function getFileUrl($filePath) {
    if (empty($filePath)) return '';
    
    // Clean the file path
    $filePath = trim($filePath);
    
    // If the path already starts with 'uploads/', just return it
    if (strpos($filePath, 'uploads/') === 0) {
        return $filePath;
    }
    
    // Otherwise, ensure it's in the uploads directory
    return 'uploads/' . basename($filePath);
}

// Prepare the SQL query with proper JOIN
$sql = "SELECT 
            c1.id,
            c1.fname,
            c1.surname,
            c1.phoneNumber,
            c2.id_type,
            c2.occupation,
            c2.id_attachment,
            c2.passport_photo
        FROM 
            clients1 c1
        LEFT JOIN 
            clients2 c2 ON c1.id = c2.id
        WHERE 1=1";

// Get total number of clients
$totalQuery = "SELECT COUNT(*) as total FROM clients1";
$totalResult = $conn->query($totalQuery);
if ($totalResult) {
    $totalClients = $totalResult->fetch_assoc()['total'];
} else {
    $totalClients = 0;
    error_log("Error in total clients query: " . $conn->error);
}

// Add search condition if search parameter exists
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $sql .= " AND (c1.fname LIKE '%$search%' 
            OR c1.surname LIKE '%$search%' 
            OR c1.phoneNumber LIKE '%$search%' 
            OR c2.occupation LIKE '%$search%' 
            OR c2.id_type LIKE '%$search%')";
}

$sql .= " ORDER BY c1.id DESC";

// Execute query
$result = $conn->query($sql);

// Check for query execution errors
if (!$result) {
    die("Query failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Client Information</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #475569;
            --success-color: #16a34a;
            --warning-color: #ca8a04;
            --danger-color: #dc2626;
            --background-color: #f1f5f9;
            --surface-color: #ffffff;
            --text-color: #1e293b;
            --text-light: #64748b;
            --gradient-start: #3b82f6;
            --gradient-end: #1d4ed8;
        }

        body {
            background-color: var(--background-color);
            color: var(--text-color);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        .table-container {
            background: var(--surface-color);
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            padding: 1.5rem;
            margin-top: 1.5rem;
            margin-bottom: 2rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        @media (max-width: 1200px) {
            .table-container {
                padding: 1rem;
            }
        }

        h3 {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1.5rem;
            margin-bottom: 0;
        }

        .btn {
            padding: 0.5rem 1rem;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn i {
            margin-right: 6px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
            color: white;
        }

        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .table {
            margin-top: 1.5rem;
            border-radius: 8px;
            overflow: hidden;
        }

        .table thead {
            background-color: var(--primary-color);
            color: white;
        }

        .table th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.05em;
            padding: 1rem;
            border-bottom: none;
        }

        .table td {
            padding: 0.75rem;
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Specific column styles */
        .table td:nth-child(3), /* Phone number */
        .table td:nth-child(4) { /* Occupation */
            min-width: 140px;
        }

        .table td:nth-child(1) { /* S/NO */
            min-width: 50px;
        }

        .table td:nth-child(2) { /* Name */
            min-width: 180px;
        }

        .table th {
            white-space: nowrap;
            padding: 0.75rem;
        }

        .table {
            table-layout: fixed;
            width: 100%;
        }

        .table tbody tr {
            transition: background-color 0.2s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(37, 99, 235, 0.05);
        }

        .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: rgba(241, 245, 249, 0.5);
        }

        .input-group {
            box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .input-group input {
            border: 1px solid #e2e8f0;
            padding: 0.625rem 1rem;
            font-size: 0.875rem;
        }

        .input-group input:focus {
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
            border-color: var(--primary-color);
        }

        .modal .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1);
        }

        .modal .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 1.25rem 1.5rem;
        }

        .modal .modal-title {
            font-weight: 600;
            font-size: 1.25rem;
        }

        .modal .form-label {
            font-weight: 500;
            color: var(--text-color);
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }

        .modal .form-control {
            padding: 0.625rem 1rem;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            font-size: 0.875rem;
        }

        .modal .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }

        .btn-view {
            background-color: #00008B;
            color: white;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-view:hover {
            background-color: #000066;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0, 0, 139, 0.2);
        }

        /* Image preview styles */
        .img-preview {
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        }

        /* Error message styling */
        .text-danger {
            color: var(--danger-color) !important;
        }

        /* Add spacing between buttons */
        .action-buttons {
            white-space: nowrap;
        }
        .btn-warning {
            background-color: #f59e0b;
            border-color: #f59e0b;
            color: white;
        }
        .btn-warning:hover {
            background-color: #d97706;
            border-color: #d97706;
            color: white;
        }
        .btn-danger {
            background-color: #dc2626;
            border-color: #dc2626;
        }
        .btn-danger:hover {
            background-color: #b91c1c;
            border-color: #b91c1c;
        }
        .btn-info {
            background-color: #0ea5e9;
            border-color: #0ea5e9;
            color: white;
        }
        .btn-info:hover {
            background-color: #0284c7;
            border-color: #0284c7;
            color: white;
        }
        .text-danger {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }

        .total-clients {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background-color: #00008B;
            color: white;
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            font-size: 1.1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 139, 0.2);
        }

        .total-clients i {
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .total-clients strong {
            font-size: 1.25rem;
            font-weight: 600;
            margin-left: 0.25rem;
        }

        /* Header and Search Styling */
        .page-header {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            padding: 1.75rem;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .btn-back {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.625rem 1.25rem;
            font-weight: 500;
            backdrop-filter: blur(8px);
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateY(-1px);
        }

        .search-input {
            border: none;
            padding: 0.625rem 1rem;
            font-size: 0.875rem;
            background-color: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(8px);
        }

        .search-input:focus {
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.2);
            background-color: white;
        }

        .btn-search {
            background-color: white;
            color: var(--primary-color);
            border: none;
            padding: 0.625rem 1.25rem;
            transition: all 0.3s ease;
        }

        .btn-search:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Section Header Styling */
        .section-header {
            position: relative;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 1.75rem;
            font-weight: 600;
            position: relative;
            display: inline-block;
        }

        .section-line {
            height: 3px;
            width: 60px;
            background: linear-gradient(to right, var(--gradient-start), var(--gradient-end));
            border-radius: 3px;
            margin-left: 2px;
        }

        .total-clients {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-size: 1.25rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .total-clients i {
            font-size: 1.5rem;
        }
        
        .total-clients strong {
            font-weight: 700;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="page-header">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <a href="main_dashboard.php" class="btn btn-back">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                    <div class="col-md-4 ms-auto">
                        <form action="" method="GET" class="search-form">
                            <div class="input-group">
                                <input type="text" 
                                       name="search" 
                                       class="form-control search-input" 
                                       placeholder="Search by name or phone number"
                                       value="<?= htmlspecialchars($searchTerm ?? '') ?>">
                                <button class="btn btn-search" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="table-container">
                <div class="section-header">
                    <div class="d-flex align-items-center mb-4">
                        <div>
                            <h3 class="section-title mb-0" style="font-size: 2.25rem; font-weight: 800;">Client Lists</h3>
                            <div class="section-line mt-3" style="height: 4px; width: 80px;"></div>
                        </div>
                        <div class="ms-auto">
                            <div class="total-clients">
                                <i class="fas fa-users"></i>
                                <span>Total Clients: <strong><?= number_format($totalClients) ?></strong></span>
                            </div>
                        </div>
                    </div>
                </div>
        <table class="table table-striped table-bordered table-hover align-middle text-center">
            <thead>
                <tr>
                    <th style="width: 7%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">S/NO</th>
                    <th style="width: 16%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">Name</th>
                    <th style="width: 12%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">Phone</th>
                    <th style="width: 18%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">Occupation</th>
                    <th style="width: 11%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">ID Type</th>
                    <th style="width: 18%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">Passport Photo</th>
                    <th style="width: 14%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">ID Document</th>
                    <th style="width: 17%; font-size: 1.1rem; font-weight: 800; background-color: #2563eb; color: white;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if ($result->num_rows > 0) {
                $count = 1;
                while ($row = $result->fetch_assoc()) {
                    // Clean and validate file paths
                    $passportPath = getFileUrl($row['passport_photo']);
                    $idPath = getFileUrl($row['id_attachment']);
                    
                    // Debug information
                    $debug = "<!-- Debug: ";
                    $debug .= "\nPassport Path: " . htmlspecialchars($passportPath);
                    $debug .= "\nID Path: " . htmlspecialchars($idPath);
                    $debug .= "\nPassport Exists: " . (file_exists($passportPath) ? 'Yes' : 'No');
                    $debug .= "\nID Exists: " . (file_exists($idPath) ? 'Yes' : 'No');
                    $debug .= " -->\n";
                    ?>
                    <tr>
                        <td class="text-center"><?= $count++ ?></td>
                        <td title="<?= htmlspecialchars($row['fname'] . ' ' . $row['surname']) ?>">
                            <?= htmlspecialchars($row['fname'] . ' ' . $row['surname']) ?>
                        </td>
                        <td class="text-center" title="<?= htmlspecialchars($row['phoneNumber']) ?>">
                            <?= htmlspecialchars($row['phoneNumber']) ?>
                        </td>
                        <td title="<?= htmlspecialchars($row['occupation']) ?>">
                            <?= htmlspecialchars($row['occupation']) ?>
                        </td>
                        <td class="text-center" title="<?= htmlspecialchars($row['id_type']) ?>">
                            <?= htmlspecialchars($row['id_type']) ?>
                        </td>
                        <td>
                            <div class="action-buttons d-flex gap-2 justify-content-center">
                                <?php if (!empty($passportPath)): ?>
                                    <button type="button" class="btn btn-sm view-image" 
                                            style="background-color: #2563eb; border-color: #2563eb; color: white;"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#viewImageModal"
                                            data-image="<?= htmlspecialchars($passportPath) ?>"
                                            data-type="photo">
                                        <i class="fas fa-eye"></i> View Photo
                                    </button>
                                <?php else: ?>
                                    <span class="text-danger"><i class="fas fa-times-circle"></i> No photo</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="action-buttons d-flex gap-2 justify-content-center">
                                <?php if (!empty($idPath) && file_exists($idPath)): ?>
                                    <?php $extension = strtolower(pathinfo($idPath, PATHINFO_EXTENSION)); ?>
                                    <?php if ($extension === 'pdf'): ?>
                                        <button class="btn btn-sm view-pdf" 
                                                style="background-color: #2563eb; border-color: #2563eb; color: white;"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewImageModal"
                                                data-pdf="<?= htmlspecialchars($idPath) ?>">
                                            <i class="fas fa-file-pdf"></i> View PDF
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm view-image" 
                                                style="background-color: #2563eb; border-color: #2563eb; color: white;"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewImageModal"
                                                data-image="<?= htmlspecialchars($idPath) ?>"
                                                data-type="id">
                                            <i class="fas fa-eye"></i> View ID
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-danger"><i class="fas fa-times-circle"></i> No ID</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="action-buttons d-flex gap-2 justify-content-center">
                                <button class="btn btn-sm btn-edit" 
                                        style="background-color: #FFD700; border-color: #FFD700; color: #000; font-weight: 500;"
                                        data-id="<?= $row['id'] ?>" 
                                        data-fname="<?= htmlspecialchars($row['fname']) ?>" 
                                        data-surname="<?= htmlspecialchars($row['surname']) ?>" 
                                        data-phone="<?= htmlspecialchars($row['phoneNumber']) ?>" 
                                        data-occupation="<?= htmlspecialchars($row['occupation']) ?>" 
                                        data-id-type="<?= htmlspecialchars($row['id_type']) ?>" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editModal">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-delete" 
                                        style="background-color: #DC143C; border-color: #DC143C; color: white; font-weight: 500;"
                                        data-id="<?= $row['id'] ?>" 
                                        data-name="<?= htmlspecialchars($row['fname'] . ' ' . $row['surname']) ?>">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    <!-- Debug:
                        Passport: <?= $passportPath ?> Exists: <?= file_exists($passportPath) ? 'Yes' : 'No' ?>,
                        ID: <?= $idPath ?> Exists: <?= file_exists($idPath) ? 'Yes' : 'No' ?>
                    -->
                    <?php
                }
            } else {
                echo "<tr><td colspan='8'>No clients found.</td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View Image/PDF Modal -->
<div class="modal fade" id="viewImageModal" tabindex="-1" aria-labelledby="viewImageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewImageModalLabel">View Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" class="img-fluid rounded shadow" alt="Document Image">
                <div id="imageError" class="alert alert-danger mt-3 d-none">
                    Error loading image. The file may have been moved or deleted.
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Edit Client Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editForm" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <!-- Personal Information -->
                    <h6 class="mb-3">Personal Information</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="edit_fname" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="edit_fname" name="fname" required>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_mname" class="form-label">Middle Name</label>
                            <input type="text" class="form-control" id="edit_mname" name="mname">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_surname" class="form-label">Surname</label>
                            <input type="text" class="form-control" id="edit_surname" name="surname" required>
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="edit_phoneNumber" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="edit_phoneNumber" name="phoneNumber" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email">
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="edit_DOB" class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" id="edit_DOB" name="DOB" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_gender" class="form-label">Gender</label>
                            <select class="form-select" id="edit_gender" name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                    </div>

                    <!-- Address Information -->
                    <h6 class="mb-3 mt-4">Address Information</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="edit_region" class="form-label">Region</label>
                            <input type="text" class="form-control" id="edit_region" name="region" required>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_district" class="form-label">District</label>
                            <input type="text" class="form-control" id="edit_district" name="district" required>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_street" class="form-label">Street</label>
                            <input type="text" class="form-control" id="edit_street" name="street" required>
                        </div>
                    </div>

                    <!-- ID Information -->
                    <h6 class="mb-3 mt-4">Identification Information</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_id_type" class="form-label">ID Type</label>
                            <select class="form-select" id="edit_id_type" name="id_type" required>
                                <option value="">Select ID Type</option>
                                <option value="Voter ID">Voter ID</option>
                                <option value="National ID">National ID (NIDA)</option>
                                <option value="Passport">Passport</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_id_number" class="form-label">ID Number</label>
                            <input type="text" class="form-control" id="edit_id_number" name="id_number" required>
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-12">
                            <label for="edit_occupation" class="form-label">Occupation</label>
                            <input type="text" class="form-control" id="edit_occupation" name="occupation" required>
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-12">
                            <label for="edit_address" class="form-label">Address</label>
                            <textarea class="form-control" id="edit_address" name="address" rows="2" required></textarea>
                        </div>
                    </div>

                    <!-- File Uploads -->
                    <h6 class="mb-3 mt-4">Documents</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_id_attachment" class="form-label">ID Attachment (PDF only, max 2MB)</label>
                            <input type="file" class="form-control" id="edit_id_attachment" name="id_attachment" accept=".pdf">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_passport_photo" class="form-label">Passport Photo (JPG/PNG, max 2MB)</label>
                            <input type="file" class="form-control" id="edit_passport_photo" name="passport_photo" accept=".jpg,.jpeg,.png">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveChanges">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<!-- JS Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Image and PDF viewer functionality
document.querySelectorAll('.view-image').forEach(button => {
    button.addEventListener('click', function() {
        const imageUrl = this.getAttribute('data-image');
        const modalBody = document.querySelector('#viewImageModal .modal-body');
        const modalTitle = document.querySelector('#viewImageModalLabel');
        const modalDialog = document.querySelector('#viewImageModal .modal-dialog');
        const type = this.getAttribute('data-type');

        // Set normal size for images
        modalDialog.style.maxWidth = '';
        modalBody.style.minHeight = '';

        // Set modal title based on document type
        modalTitle.textContent = type === 'photo' ? 'View Photo' : 'View ID';

        // Clear previous content and show new image
        modalBody.innerHTML = `
            <img src="${imageUrl}" class="img-fluid" alt="Document" onerror="this.parentElement.innerHTML='<div class=\'alert alert-danger\'>Error loading image. The file may have been moved or deleted.</div>'">
        `;
    });
});

// Handle PDF viewing
document.querySelectorAll('.view-pdf').forEach(button => {
    button.addEventListener('click', function() {
        const pdfUrl = this.getAttribute('data-pdf');
        const modalBody = document.querySelector('#viewImageModal .modal-body');
        const modalTitle = document.querySelector('#viewImageModalLabel');
        const modalDialog = document.querySelector('#viewImageModal .modal-dialog');

        // Set medium size for PDFs
        modalDialog.style.maxWidth = '70%';
        modalBody.style.minHeight = '500px';

        // Set modal title
        modalTitle.textContent = 'View PDF';

        // Clear previous content and embed PDF
        modalBody.innerHTML = `<embed src="${pdfUrl}" type="application/pdf" width="100%" height="600px">`;
    });
});

// Edit functionality
document.querySelectorAll('.btn-edit').forEach(button => {
    button.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        document.getElementById('edit_id').value = id;
        
        // Fetch full client data
        fetch(`get_client.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const client = data.client;
                    // Fill the form with client data
                    document.getElementById('edit_fname').value = client.fname;
                    document.getElementById('edit_mname').value = client.mname;
                    document.getElementById('edit_surname').value = client.surname;
                    document.getElementById('edit_phoneNumber').value = client.phoneNumber;
                    document.getElementById('edit_email').value = client.email;
                    document.getElementById('edit_DOB').value = client.DOB;
                    document.getElementById('edit_gender').value = client.gender;
                    document.getElementById('edit_region').value = client.region;
                    document.getElementById('edit_district').value = client.district;
                    document.getElementById('edit_street').value = client.street;
                    document.getElementById('edit_id_type').value = client.id_type;
                    document.getElementById('edit_occupation').value = client.occupation;
                    document.getElementById('edit_address').value = client.address;
                    document.getElementById('edit_id_number').value = client.id_number;
                } else {
                    Swal.fire('Error', 'Failed to load client data', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load client data', 'error');
            });
    });
});

// Save changes
document.getElementById('saveChanges').addEventListener('click', function() {
    const form = document.getElementById('editForm');
    const formData = new FormData(form);

    Swal.fire({
        title: 'Save Changes?',
        text: 'Are you sure you want to save these changes?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, save changes',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_client.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success', 'Client information updated successfully', 'success')
                        .then(() => window.location.reload());
                } else {
                    Swal.fire('Error', data.message || 'Failed to update client information', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update client information', 'error');
            });
        }
    });
});

// Delete functionality
document.querySelectorAll('.btn-delete').forEach(button => {
    button.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        const name = this.getAttribute('data-name');

        Swal.fire({
            title: 'Delete Client?',
            text: `Are you sure you want to delete ${name}? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc3545'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('id', id);

                fetch('delete_client.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Deleted!', 'Client has been deleted.', 'success')
                            .then(() => window.location.reload());
                    } else {
                        Swal.fire('Error', data.message || 'Failed to delete client', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to delete client', 'error');
                });
            }
        });
    });
});

$(document).ready(function() {
    // Auto-submit form on Enter key
    $('#searchInput').on('keyup', function(e) {
        if (e.key === 'Enter') {
            $('#searchForm').submit();
        }
    });

    // Edit client modal
    $('.edit-client').click(function() {
        var clientId = $(this).data('id');
        
        // Fetch client data
        $.ajax({
            url: 'get_client.php',
            type: 'GET',
            data: { id: clientId },
            success: function(response) {
                var client = JSON.parse(response);
                $('#editId').val(client.id);
                $('#editFname').val(client.fname);
                $('#editSurname').val(client.surname);
                $('#editPhone').val(client.phoneNumber);
                $('#editOccupation').val(client.occupation);
                $('#editIdType').val(client.id_type);
            }
        });
    });

    // Delete client
    $('.delete-client').click(function() {
        var clientId = $(this).data('id');
        var name = $(this).data('name');
        
        Swal.fire({
            title: 'Delete Client?',
            text: `Are you sure you want to delete ${name}? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc3545'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'delete_client.php',
                    type: 'POST',
                    data: { id: clientId },
                    success: function(response) {
                        var result = JSON.parse(response);
                        if(result.success) {
                            Swal.fire('Deleted!', result.message, 'success')
                                .then(() => location.reload());
                        } else {
                            Swal.fire('Error!', result.message, 'error');
                        }
                    }
                });
            }
        });
    });
});
</script>
</body>
</html>

<?php $conn->close(); ?>
