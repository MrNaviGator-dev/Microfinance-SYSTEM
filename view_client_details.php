<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "2025");

// Check connection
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

// Check if client ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("<div class='alert alert-danger'>Invalid client ID</div>");
}

$clientId = intval($_GET['id']);

// Prepare the SQL query with proper JOIN to get all fields from both tables
$sql = "SELECT 
            c1.*, 
            c2.*
        FROM 
            clients1 c1
        LEFT JOIN 
            clients2 c2 ON c1.id = c2.id
        WHERE 
            c1.id = ?";

// Prepare and execute the statement
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $clientId);
$stmt->execute();
$result = $stmt->get_result();

// Check if client exists
if ($result->num_rows === 0) {
    die("<div class='alert alert-danger'>Client not found</div>");
}

// Fetch client data
$client = $result->fetch_assoc();

// Clean file paths for security
$passportPath = getFileUrl($client['passport_photo'] ?? '');
$idPath = getFileUrl($client['id_attachment'] ?? '');

// Determine if ID document is a PDF
$idIsPdf = false;
if (!empty($idPath)) {
    $extension = strtolower(pathinfo($idPath, PATHINFO_EXTENSION));
    $idIsPdf = ($extension === 'pdf');
}

// Get back to client list URL
$backUrl = "view.php" . (isset($_GET['search']) ? "?search=" . urlencode($_GET['search']) : "");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Client Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a237e;
            --primary-dark: #0d1257;
            --secondary-color: #475569;
            --success-color: #16a34a;
            --warning-color: #ca8a04;
            --danger-color: #dc2626;
            --background-color: #f1f5f9;
            --surface-color: #ffffff;
            --text-color: #1e293b;
            --text-light: #64748b;
        }
        
        body {
            background-color: var(--background-color);
            color: var(--text-color);
            font-family: 'Times New Roman', Times, serif;
        }
        
        .client-details-container {
            background: var(--surface-color);
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            padding: 2rem;
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        
        .back-button {
            text-decoration: none;
            color: #ffffff;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.5rem;
            border-radius: 6px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(15, 44, 89, 0.2);
            font-family: 'Times New Roman', Times, serif;
            font-size: 1.1rem;
        }
        
        .back-button:hover {
            background-color: var(--primary-dark);
            box-shadow: 0 3px 6px rgba(0,0,0,0.15);
            transform: translateY(-1px);
        }
        
        h1 {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            letter-spacing: 0.5px;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .section-title {
            color: #ffffff;
            background-color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            padding: 0.5rem 1rem;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            border-radius: 4px;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .detail-card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            padding: 1.5rem;
            height: 100%;
        }
        
        .info-row {
            margin-bottom: 1rem;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 0.25rem;
            font-size: 1rem;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .info-value {
            font-weight: 500;
            font-size: 1.1rem;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .document-container {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            min-height: 250px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .document-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            text-align: center;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-family: 'Times New Roman', Times, serif;
        }
        
        .document-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .document-pdf {
            width: 100%;
            height: 300px;
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .not-available {
            color: var(--text-light);
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row mt-4">
            <div class="col-12">
                <a href="<?= $backUrl ?>" class="back-button">
                    <i class="fas fa-arrow-left"></i> Back to Client List
                </a>
            </div>
        </div>
        
        <div class="client-details-container">
            <div class="row mb-4">
                <div class="col-md-8">
                    <h1>
                        <?= htmlspecialchars($client['fname'] . ' ' . ($client['mname'] ? $client['mname'] . ' ' : '') . $client['surname']) ?>
                    </h1>
                </div>
            </div>
            
            <div class="row">
                <!-- Main client information on the left -->
                <div class="col-md-8">
                    <div class="detail-card mb-4">
                        <h3 class="section-title">Personal Information</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">First Name</div>
                                    <div class="info-value"><?= htmlspecialchars($client['fname'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Surname</div>
                                    <div class="info-value"><?= htmlspecialchars($client['surname'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Middle Name</div>
                                    <div class="info-value"><?= htmlspecialchars($client['mname'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Phone Number</div>
                                    <div class="info-value"><?= htmlspecialchars($client['phoneNumber'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Email</div>
                                    <div class="info-value"><?= htmlspecialchars($client['email'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Date of Birth</div>
                                    <div class="info-value"><?= htmlspecialchars($client['DOB'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Gender</div>
                                    <div class="info-value"><?= htmlspecialchars($client['gender'] ?? '-') ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <h3 class="section-title mt-4">Address Information</h3>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-row">
                                    <div class="info-label">Region</div>
                                    <div class="info-value"><?= htmlspecialchars($client['region'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-row">
                                    <div class="info-label">District</div>
                                    <div class="info-value"><?= htmlspecialchars($client['district'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-row">
                                    <div class="info-label">Street</div>
                                    <div class="info-value"><?= htmlspecialchars($client['street'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="info-row">
                                    <div class="info-label">Address</div>
                                    <div class="info-value"><?= htmlspecialchars($client['address'] ?? '-') ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <h3 class="section-title mt-4">Identification & Occupation</h3>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-row">
                                    <div class="info-label">ID Type</div>
                                    <div class="info-value"><?= htmlspecialchars($client['id_type'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-row">
                                    <div class="info-label">ID Number</div>
                                    <div class="info-value"><?= htmlspecialchars($client['id_number'] ?? '-') ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-row">
                                    <div class="info-label">Occupation</div>
                                    <div class="info-value"><?= htmlspecialchars($client['occupation'] ?? '-') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="detail-card mb-4">
                        <h3 class="section-title">Documents</h3>
                        
                        <!-- Passport Photo -->
                        <div class="mb-3">
                            <div class="info-label mb-2">Passport Photo</div>
                            <div class="document-container p-2">
                                <?php if (!empty($passportPath) && file_exists($passportPath)): ?>
                                    <img src="<?= htmlspecialchars($passportPath) ?>" class="document-image" alt="Passport Photo">
                                <?php else: ?>
                                    <p class="not-available">No passport photo available</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- ID Document -->
                        <div>
                            <div class="info-label mb-2">ID Document</div>
                            <div class="document-container p-2">
                                <?php if (!empty($idPath) && file_exists($idPath)): ?>
                                    <?php if ($idIsPdf): ?>
                                        <iframe src="<?= htmlspecialchars($idPath) ?>" class="document-pdf"></iframe>
                                    <?php else: ?>
                                        <img src="<?= htmlspecialchars($idPath) ?>" class="document-image" alt="ID Document">
                                    <?php endif; ?>
                                <?php else: ?>
                                    <p class="not-available">No ID document available</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
