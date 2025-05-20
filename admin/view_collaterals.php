<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Handle search
$search_condition = "";
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $search_condition = " WHERE c.item_name LIKE '%$search%' 
                         OR c.item_description LIKE '%$search%' 
                         OR c.item_condition LIKE '%$search%'
                         OR cl.fname LIKE '%$search%'
                         OR cl.surname LIKE '%$search%'
                         OR g.kin1_first_name LIKE '%$search%'
                         OR g.kin1_last_name LIKE '%$search%'";
}

// Get collateral items with client and guarantor information
$sql = "SELECT c.id, c.item_name, c.item_value, c.item_condition, c.date_registered, c.item_photo, c.ownership_proof, c.client_id, c.guarantor_id, c.item_description, 
               cl.fname as client_first_name, 
               cl.surname as client_last_name,
               cl.mname as client_middle_name,
               cl.phoneNumber as client_phone,
               cl.email as client_email,
               cl.region as client_region,
               cl.district as client_district,
               cl.street as client_street,
               cl.gender as client_gender,
               cl.DOB as client_dob,
               g.kin1_first_name as guarantor_first_name, 
               g.kin1_last_name as guarantor_last_name,
               g.kin1_relationship as guarantor_relationship,
               g.kin1_phone_number as guarantor_phone,
               g.kin1_region as guarantor_region,
               g.kin1_district as guarantor_district,
               g.kin1_street as guarantor_street
        FROM collateral c
        LEFT JOIN clients1 cl ON c.client_id = cl.id
        LEFT JOIN guarantor g ON c.guarantor_id = g.id
        $search_condition 
        ORDER BY c.date_registered DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Error executing query: " . $conn->error);
}

// Get admin name for display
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
    <title>View Collaterals</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4169E1;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --background-color: #f8f9fa;
            --text-color: #333;
            --border-radius: 10px;
        }

        body { 
            background-color: var(--background-color);
            padding: 20px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--text-color);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .table-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 2rem;
            margin: 20px auto;
            overflow-x: auto;
        }

        .page-title {
            color: var(--primary-color);
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
            font-size: 2.5rem;
            position: relative;
            padding-bottom: 15px;
        }

        .page-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--primary-color);
            border-radius: 2px;
        }

        .table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 1rem;
        }

        .table thead th {
            background-color: var(--primary-color);
            color: white;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 1.2rem 1rem;
            white-space: nowrap;
        }

        .table thead th:first-child {
            border-top-left-radius: var(--border-radius);
        }

        .table thead th:last-child {
            border-top-right-radius: var(--border-radius);
        }

        .table tbody tr {
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(65, 105, 225, 0.05);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #eee;
            font-size: 0.95rem;
        }

        .btn {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-weight: 500;
            text-transform: none;
            transition: all 0.2s ease;
            font-size: 0.8rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
        }

        .btn-primary:hover {
            background-color: #2a4eb9;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(65, 105, 225, 0.2);
        }

        .btn-info {
            background-color: var(--info-color);
            border: none;
            color: white;
        }

        .btn-info:hover {
            background-color: #138496;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(23, 162, 184, 0.2);
        }

        .search-container {
            margin-bottom: 30px;
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .search-input {
            border: 2px solid var(--primary-color);
            border-radius: 50px;
            padding: 12px 24px;
            width: 400px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #2a4eb9;
            box-shadow: 0 0 0 4px rgba(65, 105, 225, 0.1);
        }

        .modal-content {
            border-radius: var(--border-radius);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            background-color: var(--primary-color);
            color: white;
            border-top-left-radius: var(--border-radius);
            border-top-right-radius: var(--border-radius);
            padding: 1.5rem;
        }

        .modal-title {
            font-weight: 600;
            font-size: 1.25rem;
        }

        .modal-body {
            padding: 2rem;
        }

        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .alert {
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border: none;
        }
        .welcome-avatar {
            width: 40px;
            height: 40px;
            background-color: #4169E1;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 1rem;
        }
        .welcome-text {
            font-size: 1rem;
            color: #333;
        }
        .modal-title {
            color: #00008B;
            font-weight: 600;
        }
        .main-content {
            padding: 30px;
            margin-left: 260px; /* Same as sidebar width */
        }
        .btn-primary {
            background-color: #00008B;
            border-color: #00008B;
        }
        .btn-primary:hover {
            background-color: #4169E1;
            border-color: #4169E1;
        }
        .btn-outline-primary {
            color: #00008B;
            border-color: #00008B;
        }
        .btn-outline-primary:hover {
            background-color: #00008B;
            color: white;
        }
        .item-photo-preview, .ownership-proof-preview {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .item-photo-preview:hover, .ownership-proof-preview:hover {
            transform: scale(1.05);
        }
        .search-container {
            margin-bottom: 20px;
        }
        .search-input {
            border: 2px solid #4169E1;
            border-radius: 25px;
            padding: 8px 15px;
            width: 300px;
        }
        .search-input:focus {
            outline: none;
            border-color: #00008B;
            box-shadow: 0 0 8px rgba(0, 0, 139, 0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 class="page-title">Collaterals List</h2>

        <div class="container-fluid">
            <!-- Search Form -->
            <div class="col-12 mb-3">
                <form action="" method="GET" class="d-flex justify-content-center">
                    <input type="text" name="search" class="form-control w-50" placeholder="Search by item name, client, or guarantor..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button type="submit" class="btn btn-primary ms-2">Search</button>
                    <?php if(isset($_GET['search']) && !empty($_GET['search'])): ?>
                        <a href="view_collaterals.php" class="btn btn-outline-secondary ms-2">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="col-12">
                <div class="table-container">
                    <?php if($result && $result->num_rows > 0) { ?>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Value (TZS)</th>
                                    <th>Condition</th>
                                    <th>Client Name</th>
                                    <th>Guarantor Name</th>
                                    <th>Date Registered</th>
                                    <th>Item Photo</th>
                                    <th>Proof of Ownership</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                        <td><?php echo number_format($row['item_value'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($row['item_condition']); ?></td>
                                        <td><?php echo htmlspecialchars($row['client_first_name'] . ' ' . $row['client_last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['guarantor_first_name'] . ' ' . $row['guarantor_last_name']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($row['date_registered'])); ?></td>
                                        <td>
                                            <?php if($row['item_photo']) { ?>
                                                <button class="btn btn-primary" onclick="viewImage('uploads/<?php echo htmlspecialchars($row['item_photo']); ?>')"><i class="bi bi-image me-1"></i>Photo</button>
                                            <?php } else { ?>
                                                No photo
                                            <?php } ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if($row['ownership_proof']) { ?>
                                                <button class="btn btn-primary" onclick="viewPDF('uploads/<?php echo htmlspecialchars($row['ownership_proof']); ?>')"><i class="bi bi-file-pdf me-1"></i>Doc</button>
                                            <?php } else { ?>
                                                No document
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-info" onclick='viewDetails(<?php echo json_encode($row); ?>')"><i class="bi bi-info-circle me-1"></i>Info</button>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    <?php } else { ?>
                        <tr><td colspan="10" class="text-center">No collateral items found.</td></tr>
                    <?php } ?>
                </div>
            </div>
        </div>
            </div>
        </div>
    </main>

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">Item Photo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img id="modalImage" src="" class="img-fluid" style="max-height: 80vh; width: auto;">
                </div>
            </div>
        </div>
    </div>

    <!-- PDF Viewer Modal -->
    <div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Proof of Ownership</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <iframe id="pdfViewer" src="" style="width: 100%; height: 500px;" frameborder="0"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="detailsModalLabel">Collateral Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Client Info -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="mb-3 border-bottom pb-2">Client Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Full Name:</strong> <span id="view-client-name"></span></p>
                                    <p><strong>Gender:</strong> <span id="view-client-gender"></span></p>
                                    <p><strong>Date of Birth:</strong> <span id="view-client-dob"></span></p>
                                    <p><strong>Location:</strong> <span id="view-client-location"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Phone:</strong> <span id="view-client-phone"></span></p>
                                    <p><strong>Email:</strong> <span id="view-client-email"></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Guarantor Info -->
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="mb-3 border-bottom pb-2">Guarantor Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Full Name:</strong> <span id="view-guarantor-name"></span></p>
                                    <p><strong>Relationship:</strong> <span id="view-guarantor-relationship"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Phone:</strong> <span id="view-guarantor-phone"></span></p>
                                    <p><strong>Location:</strong> <span id="view-guarantor-location"></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Collateral Info -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="mb-3 border-bottom pb-2">Collateral Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Item Name:</strong> <span id="view-item-name"></span></p>
                                    <p><strong>Value:</strong> TZS <span id="view-item-value"></span></p>
                                    <p><strong>Condition:</strong> <span id="view-item-condition"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Date Registered:</strong> <span id="view-date-registered"></span></p>
                                    <p><strong>Description:</strong></p>
                                    <p id="view-item-description" class="text-muted"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewImage(imagePath) {
            const modalImage = document.getElementById('modalImage');
            modalImage.src = imagePath;
            modalImage.onload = function() {
                new bootstrap.Modal(document.getElementById('imageModal')).show();
            };
            modalImage.onerror = function() {
                alert('Error loading image. Please try again.');
            };
        }

        function viewPDF(pdfPath) {
            document.getElementById('pdfViewer').src = pdfPath;
            new bootstrap.Modal(document.getElementById('pdfViewerModal')).show();
        }

        function viewDetails(item) {
            // Client Information
            document.getElementById('view-client-name').textContent = [item.client_first_name, item.client_middle_name, item.client_last_name].filter(Boolean).join(' ') || 'Not assigned';
            document.getElementById('view-client-gender').textContent = item.client_gender || 'Not available';
            document.getElementById('view-client-dob').textContent = item.client_dob ? new Date(item.client_dob).toLocaleDateString() : 'Not available';
            document.getElementById('view-client-location').textContent = [item.client_street, item.client_district, item.client_region].filter(Boolean).join(', ') || 'Not available';
            document.getElementById('view-client-phone').textContent = item.client_phone || 'Not available';
            document.getElementById('view-client-email').textContent = item.client_email || 'Not available';

            // Guarantor Information
            document.getElementById('view-guarantor-name').textContent = [item.guarantor_first_name, item.guarantor_last_name].filter(Boolean).join(' ') || 'Not assigned';
            document.getElementById('view-guarantor-relationship').textContent = item.guarantor_relationship || 'Not available';
            document.getElementById('view-guarantor-phone').textContent = item.guarantor_phone || 'Not available';
            document.getElementById('view-guarantor-location').textContent = [item.guarantor_street, item.guarantor_district, item.guarantor_region].filter(Boolean).join(', ') || 'Not available';

            // Collateral Information
            document.getElementById('view-item-name').textContent = item.item_name;
            document.getElementById('view-item-value').textContent = parseFloat(item.item_value).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('view-item-condition').textContent = item.item_condition;
            document.getElementById('view-date-registered').textContent = new Date(item.date_registered).toLocaleString();
            document.getElementById('view-item-description').textContent = item.item_description || 'No description available';

            new bootstrap.Modal(document.getElementById('detailsModal')).show();
        }
    </script>
</body>
</html>
