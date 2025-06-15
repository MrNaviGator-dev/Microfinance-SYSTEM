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
            c1.*,
            c2.*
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
    <style>
        :root {
            --primary-color: #00008B;
            --primary-dark: #000066;
            --secondary-color: #4169E1;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --background-color: #f8f9fa;
            --surface-color: #ffffff;
            --text-color: #212529;
            --text-light: #6c757d;
            --gradient-start: #00008B;
            --gradient-end: #000066;
        }

        body {
            background-color: var(--background-color);
            color: var(--text-color);
            font-family: 'Times New Roman', Times, serif;
            line-height: 1.6;
        }

        .table-container {
            background: var(--surface-color);
            border-radius: 6px;
            box-shadow: 0 3px 10px -3px rgba(0, 0, 0, 0.05);
            padding: 0.3rem;
            margin-top: 0.5rem;
            margin-bottom: 0.5rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid rgba(0, 0, 139, 0.1);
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
            padding: 0.5rem 1.25rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.2s ease;
            font-family: inherit;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .btn i {
            margin-right: 8px;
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
            color: white;
        }

        .btn-info {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .btn-info:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            color: white;
        }

        .table {
            margin-top: 0.3rem;
            border-radius: 3px;
            overflow: hidden;
            border-collapse: separate;
            border-spacing: 0;
            border: none;
            width: 100%;
            text-align: left;
            font-size: 0.8rem;
        }

        .table thead th {
            vertical-align: middle;
            font-weight: 600;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            text-align: left;
            padding: 0.75rem;
            font-size: 0.85rem;
            border: none;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            box-shadow: inset 0 -1px 0 rgba(255, 255, 255, 0.1);
        }

        .table th {
            font-weight: 600;
            font-size: 0.7rem;
            color: var(--text-light);
            padding: 0.4rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            letter-spacing: 0.2px;
            text-transform: uppercase;
            text-align: left;
        }

        .table tbody tr:hover {
            background-color: rgba(37, 99, 235, 0.05);
        }

        .table td {
            padding: 0.3rem;
            vertical-align: middle;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-size: 0.75rem;
            text-align: left;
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
            text-align: left;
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
            border-radius: 15px;
            border: none;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            background: linear-gradient(145deg, var(--surface-color), #f8f9fa);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }

        .modal-header .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: 1px solid rgba(0, 0, 139, 0.1);
            padding: 1.5rem;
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
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }
        
        .action-buttons .btn {
            padding: 0.2rem 0.4rem;
            font-size: 0.7rem;
        }
        
        .action-buttons .btn i {
            margin-right: 0.2rem;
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
            display: inline-flex;
            align-items: center;
            background-color: #00008B;
            color: white;
            padding: 0.4rem 0.75rem;
            border-radius: 6px;
            font-size: 0.9rem;
            box-shadow: 0 2px 4px rgba(0, 0, 139, 0.2);
        }

        .total-clients i {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .total-clients strong {
            font-size: 0.95rem;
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
                        <a href="main_dashboard.php" class="btn" style="background-color: #1a237e; color: white; border: none; border-radius: 4px; padding: 8px 15px; font-size: 0.9rem; font-weight: 500; box-shadow: 0 2px 4px rgba(26, 35, 126, 0.2);">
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
                                       style="border-radius: 4px 0 0 4px; border: 1px solid #ced4da;"
                                       value="<?= htmlspecialchars($searchTerm ?? '') ?>">
                                <button class="btn btn-search" type="submit" style="background-color: #1a237e; color: white; border: none; border-radius: 0 4px 4px 0;">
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
                    <div class="d-flex align-items-center mb-2" style="justify-content: space-between; width: 100%;">
                        <h3 style="font-size: 1rem; font-weight: 600; color: #1a237e; margin: 0;">Client Lists</h3>
                        <div class="ms-auto">
                            <div class="total-clients" style="background-color: #1a237e; color: white; padding: 5px 10px; border-radius: 3px; display: flex; align-items: center;">
                                <i class="fas fa-users" style="margin-right: 8px; font-size: 0.9rem;"></i>
                                <span style="font-size: 0.8rem;">Total Clients: <strong style="font-size: 0.9rem; margin-left: 4px;"><?= number_format($totalClients) ?></strong></span>
                            </div>
                        </div>
                    </div>
                </div>
        <table class="table table-striped table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th style="width: 2%; font-size: 0.75rem; font-weight: 600; background-color: #1a237e; color: white; text-transform: uppercase; letter-spacing: 0.2px; text-align: right; padding-right: 0.5rem;">S/NO</th>
                    <th style="width: 5%; font-size: 0.75rem; font-weight: 600; background-color: #1a237e; color: white; text-transform: uppercase; letter-spacing: 0.2px; text-align: left; padding-left: 0.5rem;">Name</th>
                    <th style="width: 5%; font-size: 0.75rem; font-weight: 600; background-color: #1a237e; color: white; text-transform: uppercase; letter-spacing: 0.2px; text-align: center; padding: 0.5rem;">Phone</th>
                    <th style="width: 7%; font-size: 0.75rem; font-weight: 600; background-color: #1a237e; color: white; text-transform: uppercase; letter-spacing: 0.2px; text-align: left;">Documents</th>
                    <th style="width: 10%; font-size: 0.75rem; font-weight: 600; background-color: #1a237e; color: white; text-transform: uppercase; letter-spacing: 0.2px; text-align: left;">Actions</th>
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
                    $debug .= "\nClient ID: " . $row['id'];
                    $debug .= "\nFirst Name: " . $row['fname'];
                    $debug .= "\nSurname: " . $row['surname'];
                    $debug .= "\nPhone: " . $row['phoneNumber'];
                    $debug .= "\nMname: " . ($row['mname'] ?? 'Not set');
                    $debug .= "\nEmail: " . ($row['email'] ?? 'Not set');
                    $debug .= "\nDOB: " . ($row['DOB'] ?? 'Not set');
                    $debug .= "\nGender: " . ($row['gender'] ?? 'Not set');
                    $debug .= "\nRegion: " . ($row['region'] ?? 'Not set');
                    $debug .= "\nDistrict: " . ($row['district'] ?? 'Not set');
                    $debug .= "\nStreet: " . ($row['street'] ?? 'Not set');
                    $debug .= "\nAddress: " . ($row['address'] ?? 'Not set');
                    $debug .= "\nID Type: " . ($row['id_type'] ?? 'Not set');
                    $debug .= "\nID Number: " . ($row['id_number'] ?? 'Not set');
                    $debug .= "\nOccupation: " . ($row['occupation'] ?? 'Not set');
                    $debug .= "\nPassport Path: " . htmlspecialchars($passportPath);
                    $debug .= "\nID Path: " . htmlspecialchars($idPath);
                    $debug .= "\nPassport Exists: " . (file_exists($passportPath) ? 'Yes' : 'No');
                    $debug .= "\nID Exists: " . (file_exists($idPath) ? 'Yes' : 'No');
                    $debug .= " -->\n";
                    ?>
                    <tr>
                        <td class="text-right"><?= $count++ ?></td>
                        <td title="<?= htmlspecialchars($row['fname'] . ' ' . $row['surname']) ?>">
                            <?= htmlspecialchars($row['fname'] . ' ' . $row['surname']) ?>
                        </td>
                        <td style="text-align: center; padding: 0.75rem;"><?= htmlspecialchars($row['phoneNumber']) ?></td>

                        <td>
                            <div class="action-buttons d-flex gap-2 justify-content-center">
                                <a href="view_client_details.php?id=<?= $row['id'] ?>" class="btn btn-sm" 
                                        style="border: 2px solid #1a237e; color: #1a237e; background-color: transparent; border-radius: 4px; transition: all 0.2s ease; padding: 0.5rem 1rem; font-size: 0.8rem;">
                                    <i class="fas fa-id-card"></i> View Client Info
                                </a>
                            </div>
                        </td>
                        <td>
                            <div class="action-buttons d-flex gap-2 justify-content-center">
                                <button class="btn btn-sm btn-edit" 
                                        style="background-color: #F9A825; border: none; color: white; font-weight: 500; border-radius: 4px; box-shadow: 0 2px 4px rgba(249, 168, 37, 0.3); font-size: 0.8rem;"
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
                                        style="background-color: #B71C1C; border: none; color: white; font-weight: 500; border-radius: 4px; box-shadow: 0 2px 4px rgba(183, 28, 28, 0.3); font-size: 0.8rem;"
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
                            <input type="text" class="form-control" id="edit_fname" name="fname" required style="font-size: 0.8rem;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_mname" class="form-label">Middle Name</label>
                            <input type="text" class="form-control" id="edit_mname" name="mname" style="font-size: 0.8rem;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_surname" class="form-label">Surname</label>
                            <input type="text" class="form-control" id="edit_surname" name="surname" required style="font-size: 0.8rem;">
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="edit_phoneNumber" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="edit_phoneNumber" name="phoneNumber" required style="font-size: 0.8rem;">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" style="font-size: 0.8rem;">
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="edit_DOB" class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" id="edit_DOB" name="DOB" required style="font-size: 0.8rem;">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_gender" class="form-label">Gender</label>
                            <select class="form-select" id="edit_gender" name="gender" required style="font-size: 0.8rem;">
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
                            <input type="text" class="form-control" id="edit_region" name="region" required style="font-size: 0.8rem;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_district" class="form-label">District</label>
                            <input type="text" class="form-control" id="edit_district" name="district" required style="font-size: 0.8rem;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_street" class="form-label">Street</label>
                            <input type="text" class="form-control" id="edit_street" name="street" required style="font-size: 0.8rem;">
                        </div>
                    </div>

                    <!-- ID Information -->
                    <h6 class="mb-3 mt-4">Identification Information</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_id_type" class="form-label">ID Type</label>
                            <select class="form-select" id="edit_id_type" name="id_type" required style="font-size: 0.8rem;">
                                <option value="">Select ID Type</option>
                                <option value="Voter ID">Voter ID</option>
                                <option value="National ID">National ID (NIDA)</option>
                                <option value="Passport">Passport</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_id_number" class="form-label">ID Number</label>
                            <input type="text" class="form-control" id="edit_id_number" name="id_number" required style="font-size: 0.8rem;">
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-12">
                            <label for="edit_occupation" class="form-label">Occupation</label>
                            <input type="text" class="form-control" id="edit_occupation" name="occupation" required style="font-size: 0.8rem;">
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-12">
                            <label for="edit_address" class="form-label">Address</label>
                            <textarea class="form-control" id="edit_address" name="address" rows="2" required style="font-size: 0.8rem;"></textarea>
                        </div>
                    </div>

                    <!-- File Uploads -->
                    <h6 class="mb-3 mt-4">Documents</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_id_attachment" class="form-label">ID Attachment (PDF only, max 2MB)</label>
                            <input type="file" class="form-control" id="edit_id_attachment" name="id_attachment" accept=".pdf" style="font-size: 0.8rem;">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_passport_photo" class="form-label">Passport Photo (JPG/PNG, max 2MB)</label>
                            <input type="file" class="form-control" id="edit_passport_photo" name="passport_photo" accept=".jpg,.jpeg,.png" style="font-size: 0.8rem;">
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
    
    // Client Information Modal Functionality
    $('.view-client-info').on('click', function() {
        // Get client ID from button
        const clientId = $(this).attr('data-client-id');
        console.log('Button clicked for client ID:', clientId);
        
        // Get client data from global object
        const clientData = window.clientData[clientId];
        console.log('Client data from global object:', clientData);
        
        if (!clientData) {
            console.error('Client data not found for ID:', clientId);
            alert('Error: Client information not found');
            return;
        }
        
        // Display debug information in debug panel
        const debugHTML = `
            <strong>Debug Info:</strong><br>
            Client ID: ${clientId}<br>
            First Name: ${clientData.fname}<br>
            Middle Name: ${clientData.mname}<br>
            Surname: ${clientData.surname}<br>
            Phone: ${clientData.phone}<br>
            Email: ${clientData.email}<br>
            DOB: ${clientData.dob}<br>
            Gender: ${clientData.gender}<br>
            Region: ${clientData.region}<br>
            District: ${clientData.district}<br>
            Street: ${clientData.street}<br>
            Address: ${clientData.address}<br>
            ID Type: ${clientData.idType}<br>
            ID Number: ${clientData.idNumber}<br>
            Occupation: ${clientData.occupation}<br>
            Passport Photo: ${clientData.passportPhoto}<br>
            ID Document: ${clientData.idDocument}
        `;
        $('#debugInfo').html(debugHTML);
        
        // Set client name in modal title
        const fullName = clientData.fname + (clientData.mname ? ' ' + clientData.mname + ' ' : ' ') + clientData.surname;
        $('#clientInfoTitle').text('Client Information: ' + fullName);
        
        // Fill in all client information fields from client data object
        $('#clientFname').text(clientData.fname || '-');
        $('#clientSurname').text(clientData.surname || '-');
        $('#clientMname').text(clientData.mname || '-');
        $('#clientPhone').text(clientData.phone || '-');
        $('#clientEmail').text(clientData.email || '-');
        $('#clientDOB').text(clientData.dob || '-');
        $('#clientGender').text(clientData.gender || '-');
        
        // Address information
        $('#clientRegion').text(clientData.region || '-');
        $('#clientDistrict').text(clientData.district || '-');
        $('#clientStreet').text(clientData.street || '-');
        $('#clientAddress').text(clientData.address || '-');
        
        // ID and occupation
        $('#clientIdType').text(clientData.idType || '-');
        $('#clientIdNumber').text(clientData.idNumber || '-');
        $('#clientOccupation').text(clientData.occupation || '-');
        
        // Handle passport photo
        if (clientData.passportPhoto && clientData.passportPhoto !== '') {
            $('#passportImage').attr('src', clientData.passportPhoto).show();
            $('#noPassportMsg').hide();
        } else {
            $('#passportImage').hide();
            $('#noPassportMsg').show();
        }
        
        // Handle ID document
        if (clientData.idDocument && clientData.idDocument !== '') {
            // Check if it's a PDF
            const extension = clientData.idDocument.split('.').pop().toLowerCase();
            
            if (extension === 'pdf') {
                $('#idImage').hide();
                $('#idPdfFrame').attr('src', clientData.idDocument).show();
                $('#noIdMsg').hide();
            } else {
                $('#idImage').attr('src', clientData.idDocument).show();
                $('#idPdfFrame').hide();
                $('#noIdMsg').hide();
            }
        } else {
            $('#idImage').hide();
            $('#idPdfFrame').hide();
            $('#noIdMsg').show();
        }
    });
</script>

<!-- Client Information Modal -->
<div class="modal fade" id="clientInfoModal" tabindex="-1" aria-labelledby="clientInfoTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white;">
                <h5 class="modal-title" id="clientInfoTitle">Client Information</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <!-- Debug information section (will be hidden in production) -->
            <div id="debugInfo" style="padding: 10px; background-color: #f8f9fa; border-bottom: 1px solid #dee2e6; font-family: monospace; font-size: 12px;"></div>
            <div class="modal-body p-4">
                <div class="row mb-4">
                    <!-- Main client information -->
                    <div class="col-md-8">
                        <h4 class="mb-3" style="color: #2563eb; font-weight: 600;">Personal Information</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="fw-bold">First Name</label>
                                    <p id="clientFname" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="fw-bold">Surname</label>
                                    <p id="clientSurname" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="fw-bold">Middle Name</label>
                                    <p id="clientMname" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="fw-bold">Phone Number</label>
                                    <p id="clientPhone" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="fw-bold">Email</label>
                                    <p id="clientEmail" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="fw-bold">Date of Birth</label>
                                    <p id="clientDOB" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="fw-bold">Gender</label>
                                    <p id="clientGender" class="mb-2">-</p>
                                </div>
                            </div>
                        </div>
                        
                        <h4 class="mb-3" style="color: #2563eb; font-weight: 600;">Address Information</h4>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="fw-bold">Region</label>
                                    <p id="clientRegion" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="fw-bold">District</label>
                                    <p id="clientDistrict" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="fw-bold">Street</label>
                                    <p id="clientStreet" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="fw-bold">Address</label>
                                    <p id="clientAddress" class="mb-2">-</p>
                                </div>
                            </div>
                        </div>
                        
                        <h4 class="mb-3" style="color: #2563eb; font-weight: 600;">Identification & Occupation</h4>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="fw-bold">ID Type</label>
                                    <p id="clientIdType" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="fw-bold">ID Number</label>
                                    <p id="clientIdNumber" class="mb-2">-</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="fw-bold">Occupation</label>
                                    <p id="clientOccupation" class="mb-2">-</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Passport Photo (top right) -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header" style="background-color: #2563eb; color: white;">
                                <h5 class="mb-0">Passport Photo</h5>
                            </div>
                            <div class="card-body text-center">
                                <div id="passportContainer" style="min-height: 250px; display: flex; align-items: center; justify-content: center;">
                                    <img id="passportImage" src="" alt="Passport Photo" style="max-width: 100%; max-height: 250px; display: none; border-radius: 8px;">
                                    <p id="noPassportMsg" style="color: #6c757d; font-style: italic;">No passport photo available</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- ID Document -->
                        <div class="card">
                            <div class="card-header" style="background-color: #2563eb; color: white;">
                                <h5 class="mb-0">ID Document</h5>
                            </div>
                            <div class="card-body text-center">
                                <div id="idContainer" style="min-height: 200px; display: flex; align-items: center; justify-content: center;">
                                    <img id="idImage" src="" alt="ID Document" style="max-width: 100%; max-height: 200px; display: none; border-radius: 8px;">
                                    <iframe id="idPdfFrame" src="" style="width: 100%; height: 200px; display: none;"></iframe>
                                    <p id="noIdMsg" style="color: #6c757d; font-style: italic;">No ID document available</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
</body>
</html>

<?php $conn->close(); ?>
