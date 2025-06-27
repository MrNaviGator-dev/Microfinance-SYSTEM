<?php
require_once 'connect.php';

$create_table_sql = "CREATE TABLE IF NOT EXISTS collateral (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(255) NOT NULL,
    item_value DECIMAL(10,2) NOT NULL,
    item_description TEXT,
    item_condition VARCHAR(100),
    date_registered DATETIME DEFAULT CURRENT_TIMESTAMP,
    item_photo VARCHAR(255),
    client_id INT,
    guarantor_id INT,
    CONSTRAINT fk_client FOREIGN KEY (client_id) REFERENCES clients1(id) ON DELETE SET NULL,
    CONSTRAINT fk_guarantor FOREIGN KEY (guarantor_id) REFERENCES guarantor(id) ON DELETE SET NULL
)";

if (!$conn->query($create_table_sql)) {

$alter_table_sql = "ALTER TABLE collateral 
        MODIFY COLUMN client_id INT,
        MODIFY COLUMN guarantor_id INT";
    $conn->query($alter_table_sql);

    $check_column_sql = "SHOW COLUMNS FROM collateral LIKE 'ownership_proof'";
    $column_result = $conn->query($check_column_sql);
    if ($column_result->num_rows == 0) {
        $add_column_sql = "ALTER TABLE collateral ADD COLUMN ownership_proof VARCHAR(255) AFTER item_photo";
        if ($conn->query($add_column_sql)) {
            echo "<script>console.log('Ownership proof column added successfully');</script>";
        } else {
            echo "<script>console.log('Error adding ownership proof column: " . $conn->error . "');</script>";
        }
    }
    $conn->query($alter_table_sql);
    
    $add_constraints_sql = "ALTER TABLE collateral 
        ADD CONSTRAINT fk_client FOREIGN KEY (client_id) REFERENCES clients1(id) ON DELETE SET NULL,
        ADD CONSTRAINT fk_guarantor FOREIGN KEY (guarantor_id) REFERENCES guarantor(id) ON DELETE SET NULL";
    $conn->query($add_constraints_sql);
}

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

$clients_sql = "SELECT id, fname, mname, surname FROM clients1";
$clients_result = $conn->query($clients_sql);
$clients = [];
while ($row = $clients_result->fetch_assoc()) {
    $clients[] = $row;
}

$guarantors_sql = "SELECT id, kin1_first_name, kin1_last_name FROM guarantor";
$guarantors_result = $conn->query($guarantors_sql);
$guarantors = [];
while ($row = $guarantors_result->fetch_assoc()) {
    $guarantors[] = $row;
}

$sql = "SELECT c.id, c.item_name, c.item_value, c.item_condition, c.date_registered, c.item_photo, c.ownership_proof, c.client_id, c.guarantor_id, c.item_description, 
               cl.fname as client_first_name, 
               cl.surname as client_last_name,
               cl.mname as client_middle_name,
               cl.phoneNumber as client_phone,
               cl.email as client_email,
               cl.gender as client_gender,
               cl.region as client_region,
               cl.district as client_district,
               cl.street as client_street,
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collateral Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb; /* A nice, modern blue */
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #343a40;
            --text-color: #212529;
            --white: #ffffff;
            --danger-color: #dc3545;
            --success-color: #198754;
        }

        body {
            background-color: var(--light-gray);
            font-family: 'Times New Roman', Times, serif;
            color: var(--text-color);
            font-size: 15px; /* Slightly smaller base font size for compactness */
        }

        .container-fluid {
             max-width: 1600px; /* Give a max-width even to fluid container */
             margin: 0 auto; /* Center the container */
        }
        
        .dashboard-header {
            background: #fff;
            padding: 2rem;
            border-radius: 24px;
            margin-bottom: 2rem;
            color: #1e293b;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 10px 15px -3px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
            border: 2px solid #3b82f6;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0) 100%);
            pointer-events: none;
        }

        .dashboard-header .btn-light {
            background: #eff6ff;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            color: #1d4ed8;
            text-decoration: none;
            font-weight: 600;
            border: 1px solid #dbeafe;
            transition: all 0.3s ease;
        }

        .dashboard-header .btn-light:hover {
            background: #dbeafe;
            color: #1e3a8a;
        }

        .dashboard-title {
            font-size: 1.875rem;
            font-weight: 700;
            margin: 0;
            color: #1e293b;
        }

        .breadcrumb-item a {
            color: #475569;
            text-decoration: none;
        }
        .breadcrumb-item a:hover {
            color: var(--primary-color);
        }
        .breadcrumb-item.active {
            color: #1e293b;
            font-weight: 500;
        }
        .breadcrumb-item + .breadcrumb-item::before {
            color: #6c757d;
        }

        .table-container {
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem; /* Compact table font */
        }

        .table thead th {
            background-color: var(--light-gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 0.75rem 1rem;
            text-align: left;
            border-bottom: 2px solid var(--medium-gray);
        }

        .table tbody td {
            padding: 0.75rem 1rem;
            vertical-align: middle;
            border-top: 1px solid var(--medium-gray);
        }

        .table tbody tr:hover {
            background-color: #f1f5f9;
        }

        .item-photo {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid var(--medium-gray);
        }

        .btn {
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            opacity: 0.9;
        }

        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }

        .search-box .form-control {
            border-radius: 6px;
        }

        .modal-content {
            border-radius: 8px;
            border: none;
        }

        .modal-header {
            background-color: var(--dark-gray);
            color: var(--white);
            border-bottom: none;
            padding: 1rem 1.5rem;
        }

        .modal-header .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        .modal-title {
            font-weight: 600;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 6px;
            font-size: 0.9rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.25);
        }

        .view-details-section h6 {
            font-weight: 700;
            color: var(--primary-color);
            border-bottom: 1px solid var(--medium-gray);
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
        }

        .view-details-section p {
            margin-bottom: 0.5rem;
        }

        .view-details-section p strong {
            display: inline-block;
            width: 120px;
        }

        .condition-badge {
            display: inline-block;
            padding: 0.3rem 0.75rem;
            border-radius: 50px; /* This creates the pill shape */
            font-size: 0.8rem;
            font-weight: 500;
            background-color: var(--medium-gray);
            color: var(--text-color);
            text-align: center;
            min-width: 80px;
        }

        .condition-badge.excellent {
            background-color: var(--success-color);
            color: var(--white);
        }

        .condition-badge.good {
            background-color: var(--primary-color);
            color: var(--white);
        }

        .condition-badge.fair {
            background-color: #ffc107; /* Warning Yellow */
            color: var(--dark-gray);
        }

        .condition-badge.poor {
            background-color: var(--danger-color);
            color: var(--white);
        }
    </style>
</head>
<body>

<div class="container-fluid py-4">
    <div class="dashboard-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="dashboard-title">Collateral Management</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 m-0">
                        <li class="breadcrumb-item"><a href="main_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Collateral Items</li>
                    </ol>
                </nav>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="admin_home_dashboard.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>

<div class="container-fluid">
    
    <div class="table-container">
        <div class="row mb-4 align-items-center">
            <div class="col-md-4 col-lg-3">
                <form method="GET" action="" id="searchForm">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" name="search" placeholder="Search items..." 
                               value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                        <button type="submit" class="btn btn-link search-btn">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>
            </div>
            <div class="col-md-8 col-lg-9 text-md-end mt-3 mt-md-0">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCollateralModal">
                    <i class="fas fa-plus"></i> Add New Item
                </button>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <h4>Add New Collateral Item</h4>
                <form action="save_collateral.php" method="POST" enctype="multipart/form-data">
                    <div class="row">
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr class="text-center">
                        <th class="col-id">S/NO</th>
                        <th class="col-name">Item Name</th>
                        <th class="col-value">Value</th>
                        <th class="col-condition">Condition</th>
                        <th class="col-client">Client Name</th>
                        <th class="col-guarantor">Guarantor Name</th>
                        <th class="col-date">Date Registered</th>
                        <th class="col-proof">Ownership Proof</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0) {
                        $counter = 1;
                        while($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td class='text-center'>" . $counter++ . "</td>";
                            echo "<td><span class='fw-medium'>" . htmlspecialchars($row['item_name']) . "</span></td>";
                            echo "<td class='text-end'><span class='fw-medium'>TZS " . number_format($row['item_value'], 2) . "</span></td>";

                            echo "<td class='text-center'><span class='condition-badge " . strtolower($row['item_condition']) . "'>" . htmlspecialchars($row['item_condition']) . "</span></td>";
                            echo "<td>" . htmlspecialchars($row['client_first_name'] . ' ' . $row['client_last_name']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['guarantor_first_name'] . ' ' . $row['guarantor_last_name']) . "</td>";
                            echo "<td>" . date('M d, Y H:i', strtotime($row['date_registered'])) . "</td>";
                            echo "<td class='text-center'>";
                            if ($row['ownership_proof']) {
                                echo "<button onclick='viewPdf(\"" . htmlspecialchars($row['ownership_proof']) . "\")' class='btn btn-sm btn-primary'><i class='fas fa-file-pdf'></i> View</button>";
                            } else {
                                echo "<span class='status-badge bg-light text-muted'>No PDF</span>";
                            }
                            echo "</td>";
                            echo "<td class='text-end actions-cell'>";
                            echo "<button class='btn btn-sm btn-info' title='View Details' onclick='viewDetails(" . json_encode($row) . ")'><i class='fas fa-eye'></i></button>";
                            echo "<button class='btn btn-sm btn-primary' title='Edit Item' onclick='editItem(" . json_encode($row) . ")'><i class='fas fa-edit'></i></button>";
                            echo "<button class='btn btn-sm btn-danger' title='Delete Item' onclick='deleteItem(" . $row["id"] . ")'><i class='fas fa-trash'></i></button>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='9' class='text-center'>No items found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        
    </div>
</div>

<div class="modal fade" id="addCollateralModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Collateral Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="collateralForm" action="save_collateral.php" method="POST" enctype="multipart/form-data" onsubmit="return confirmAndValidate();">
                    <div class="mb-3">
                        <label class="form-label">Select Client</label>
                        <select class="form-control" name="client_id" required>
                            <option value="">---Select Client---</option>
                            <?php foreach($clients as $client): ?>
                                <option value="<?php echo $client['id']; ?>">
                                    <?php echo htmlspecialchars($client['fname'] . ' ' . $client['mname'] . ' ' . $client['surname']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Guarantor</label>
                        <select class="form-control" name="guarantor_id" required>
                            <option value="">---Select Guarantor---</option>
                            <?php foreach($guarantors as $guarantor): ?>
                                <option value="<?php echo $guarantor['id']; ?>">
                                    <?php echo htmlspecialchars($guarantor['kin1_first_name'] . ' ' . $guarantor['kin1_last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Item Name</label>
                        <input type="text" class="form-control" name="item_name" required>
                    </div>
               
                    <div class="mb-3">
                        <label class="form-label">Item Photo</label>
                        <input type="file" class="form-control" name="item_photo" accept="image/*">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ownership Proof (PDF)</label>
                        <input type="file" class="form-control" name="ownership_proof" accept=".pdf">
                        <div class="form-text">Upload proof of ownership document in PDF format</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Value (Tshs)</label>
                        <input type="number" class="form-control" name="item_value" step="0.01" required>
                        <div class="form-text">Enter amount in TZS (Tanzanian Shillings)</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="item_description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Condition</label>
                        <select class="form-control" name="item_condition" required>
                            <option value="Excellent">Excellent</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Poor">Poor</option>
                        </select>
                    </div>
                    
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" form="collateralForm" class="btn btn-primary">Save Item</button>
            </div>
        </div>
    </div>
</div>

<script>

function editItem(item) {

    document.querySelector('select[name="client_id"]').value = item.client_id;
    document.querySelector('select[name="guarantor_id"]').value = item.guarantor_id;
    document.querySelector('input[name="item_name"]').value = item.item_name;
    document.querySelector('input[name="item_value"]').value = item.item_value;
    document.querySelector('textarea[name="item_description"]').value = item.item_description;
    document.querySelector('select[name="item_condition"]').value = item.item_condition;
    
    let idInput = document.querySelector('input[name="item_id"]');
    if (!idInput) {
        idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'item_id';
        document.getElementById('collateralForm').appendChild(idInput);
    }
    idInput.value = item.id;
    
    document.querySelector('#addCollateralModal .modal-title').textContent = 'Edit Collateral Item';
    
    $('#addCollateralModal').modal('show');
}

function deleteItem(id) {

    $('#deleteConfirmModal').modal('show');
    document.getElementById('confirmDelete').onclick = function() {
        window.location.href = 'delete_collateral.php?id=' + id;
    };
}

function validateForm() {
    var client = document.querySelector('select[name="client_id"]').value;
    var guarantor = document.querySelector('select[name="guarantor_id"]').value;
    var itemName = document.querySelector('input[name="item_name"]').value;
    var itemValue = document.querySelector('input[name="item_value"]').value;
    
    if (!client) {
        alert('Please select a client');
        return false;
    }
    if (!guarantor) {
        alert('Please select a guarantor');
        return false;
    }
    if (!itemName) {
        alert('Please enter item name');
        return false;
    }
    if (!itemValue) {
        alert('Please enter item value');
        return false;
    }
    
    return true;
}

function confirmAndValidate() {
    if (!validateForm()) {
        return false;
    }
    
    return confirm('Are you sure you want to save this collateral item?');
}
</script>

<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-4">
                    <i class="fas fa-exclamation-triangle text-warning" style="font-size: 48px;"></i>
                </div>
                <h4>Are you sure?</h4>
                <p class="text-muted">Do you really want to delete this collateral item? This process cannot be undone.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Yes, Delete It!</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Item Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="mb-3">
                        <label class="form-label">New Photo (leave empty to keep current)</label>
                        <input type="file" class="form-control" name="item_photo" accept="image/*">
                    </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" alt="Item photo" style="max-width: 100%;">
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Collateral Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editForm" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="editId">
                    <div class="mb-3">
                        <label class="form-label">Item Name</label>
                        <input type="text" class="form-control" name="item_name" id="editName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Value (Tshs)</label>
                        <input type="number" class="form-control" name="item_value" id="editValue" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="item_description" id="editDescription" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Condition</label>
                        <select class="form-control" name="item_condition" id="editCondition" required>
                            <option value="Excellent">Excellent</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Poor">Poor</option>
                        </select>
                    </div>
                    
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="updateCollateral">Update Item</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
<script>
$(document).ready(function() {
    window.viewImage = function(imagePath) {
        $('#modalImage').attr('src', imagePath);
        $('#imageModal').modal('show');
    };

    $('#addCollateralForm').on('submit', function(e) {
        e.preventDefault(); 
        
        var formData = new FormData(this);
        
        console.log('Form data:');
        for (var pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
        
        var itemName = formData.get('item_name');
        var itemValue = formData.get('item_value');
        
        if (!itemName || !itemValue) {
            Swal.fire('Error', 'Please fill in all required fields', 'error');
            return false;
        }
        
        $.ajax({
            url: 'save_collateral.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('Server response:', response);
                try {
                    var result = JSON.parse(response);
                    if (result.success) {
                        Swal.fire('Success', 'Item added successfully!', 'success')
                            .then(() => location.reload());
                    } else {
                        Swal.fire('Error', result.message || 'Failed to add item', 'error');
                    }
                } catch (e) {
                    console.error('Parse error:', e);
                    console.error('Raw response:', response);
                    Swal.fire('Error', 'Server returned invalid response', 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('Ajax error:', error);
                console.error('Status:', status);
                console.error('Response:', xhr.responseText);
                Swal.fire('Error', 'Failed to communicate with server', 'error');
            }
        });
    });

    $('.edit-item').click(function() {
        var id = $(this).data('id');
        
        $.ajax({
            url: 'get_collateral.php',
            type: 'GET',
            data: { id: id },
            success: function(response) {
                var item = JSON.parse(response);
                $('#editId').val(item.id);
                $('#editName').val(item.item_name);
                $('#editValue').val(item.item_value);
                $('#editDescription').val(item.item_description);
                $('#editCondition').val(item.item_condition);

                if (item.ownership_proof) {
                    $('#currentProof').html('<strong>Current PDF:</strong> <a href="uploads/' + item.ownership_proof + '" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-file-pdf"></i> View Current PDF</a>');
                } else {
                    $('#currentProof').html('<strong>Current PDF:</strong> <span class="text-muted">No PDF uploaded</span>');
                }
                $('#editModal').modal('show');
            }
        });
    });

    $('#updateCollateral').click(function() {
        var formData = new FormData($('#editForm')[0]);
        
        $.ajax({
            url: 'update_collateral.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                var result = JSON.parse(response);
                if (result.success) {
                    Swal.fire('Success', 'Item updated successfully!', 'success')
                        .then(() => location.reload());
                } else {
                    Swal.fire('Error', result.message, 'error');
                }
            }
        });
    });

    $('.delete-item').click(function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        
        Swal.fire({
            title: 'Delete Item?',
            text: `Are you sure you want to delete "${name}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'delete_collateral.php',
                    type: 'POST',
                    data: { id: id },
                    success: function(response) {
                        var result = JSON.parse(response);
                        if (result.success) {
                            Swal.fire('Deleted!', 'Item has been deleted.', 'success')
                                .then(() => location.reload());
                        } else {
                            Swal.fire('Error', result.message, 'error');
                        }
                    }
                });
            }
        });
    });
});
</script>

<div class="modal fade" id="pdfViewerModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">View Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="ratio ratio-16x9">
                    <iframe id="pdfViewer" src="" frameborder="0"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="viewDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Collateral Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12 mb-4">
                        <h6 class="mb-3">Client Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Full Name:</strong> <span id="view-client-name"></span></p>
                                <p><strong>Phone:</strong> <span id="view-client-phone"></span></p>
                                <p><strong>Email:</strong> <span id="view-client-email"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Gender:</strong> <span id="view-client-gender"></span></p>
                                <p><strong>Location:</strong> <span id="view-client-location"></span></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-12 mb-4">
                        <h6 class="mb-3">Guarantor Information</h6>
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

                    <div class="col-md-12">
                        <h6 class="mb-3">Collateral Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Item Name:</strong> <span id="view-item-name"></span></p>
                                <p><strong>Value:</strong> <span id="view-item-value"></span></p>
                                <p><strong>Description:</strong> <span id="view-item-description"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Condition:</strong> <span id="view-item-condition"></span></p>
                                <p><strong>Date Registered:</strong> <span id="view-date-registered"></span></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <h6 class="mb-3">Item Photo</h6>
                        <div id="view-item-photo" class="text-center"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewPdf(pdfPath) {
    document.getElementById('pdfViewer').src = pdfPath;
    new bootstrap.Modal(document.getElementById('pdfViewerModal')).show();
}

function viewDetails(item) {

    document.getElementById('view-client-name').textContent = [item.client_first_name, item.client_middle_name, item.client_last_name].filter(Boolean).join(' ');
    document.getElementById('view-client-phone').textContent = item.client_phone;
    document.getElementById('view-client-email').textContent = item.client_email;
    document.getElementById('view-client-gender').textContent = item.client_gender;
    document.getElementById('view-client-location').textContent = [item.client_street, item.client_district, item.client_region].filter(Boolean).join(', ');
    

    document.getElementById('view-guarantor-name').textContent = [item.guarantor_first_name, item.guarantor_last_name].filter(Boolean).join(' ');
    document.getElementById('view-guarantor-relationship').textContent = item.guarantor_relationship;
    document.getElementById('view-guarantor-phone').textContent = item.guarantor_phone;
    document.getElementById('view-guarantor-location').textContent = [item.guarantor_street, item.guarantor_district, item.guarantor_region].filter(Boolean).join(', ');
    

    document.getElementById('view-item-name').textContent = item.item_name;
    document.getElementById('view-item-value').textContent = 'TZS ' + parseFloat(item.item_value).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('view-item-description').textContent = item.item_description || 'Not provided';
    document.getElementById('view-item-condition').textContent = item.item_condition;
    document.getElementById('view-date-registered').textContent = item.date_registered;
    
    const photoContainer = document.getElementById('view-item-photo');
    if (item.item_photo) {
        photoContainer.innerHTML = `<img src="${item.item_photo}" class="img-fluid" style="max-height: 300px;">`;
    } else {
        photoContainer.innerHTML = '<p class="text-muted">No photo available</p>';
    }
    
    new bootstrap.Modal(document.getElementById('viewDetailsModal')).show();
}
</script>

</body>
</html>
<?php $conn->close(); ?>
