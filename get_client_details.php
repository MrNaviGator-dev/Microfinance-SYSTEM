<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "2025");

// Check connection
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]));
}

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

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

// Validate the client ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid client ID']);
    exit;
}

$client_id = intval($_GET['id']);

// Log the received client ID for debugging
error_log("Processing client ID: " . $client_id);

// Prepare the SQL query with proper JOIN to get all fields from both tables
// Explicitly listing all columns to avoid duplicates
$sql = "SELECT 
            c1.id, c1.fname, c1.mname, c1.surname, c1.phoneNumber, c1.email, c1.DOB, c1.gender, c1.region, c1.district, c1.street, c1.status,
            c2.id_type, c2.occupation, c2.address, c2.id_number, c2.id_attachment, c2.passport_photo
        FROM 
            clients1 c1
        LEFT JOIN 
            clients2 c2 ON c1.id = c2.id
        WHERE 
            c1.id = ?";

// Prepare and execute the statement
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $client_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if client exists
if ($result->num_rows === 0) {
    error_log("Client not found: " . $client_id);
    echo json_encode(['success' => false, 'message' => 'Client not found']);
    exit;
}

// Fetch client data
$client = $result->fetch_assoc();
error_log("Client data fetched: " . json_encode($client));

// Clean file paths for security
if (!empty($client['passport_photo'])) {
    $client['passport_photo'] = getFileUrl($client['passport_photo']);
}
if (!empty($client['id_attachment'])) {
    $client['id_attachment'] = getFileUrl($client['id_attachment']);
}

// Return client data as JSON
header('Content-Type: application/json');
// Make sure to encode for older PHP versions without spread operator
$response = ['success' => true, 'data' => $client];
echo json_encode($response);

// Close the connection
$conn->close();
?>
