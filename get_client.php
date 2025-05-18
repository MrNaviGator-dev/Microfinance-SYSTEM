<?php
session_start();
header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $conn = new mysqli("localhost", "root", "", "2025");

    if ($conn->connect_error) {
        die(json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]));
    }

    $id = intval($_GET['id']);

    // Prepare the SQL query to get data from both tables
    $sql = "SELECT 
                c1.*,
                c2.id_type,
                c2.occupation,
                c2.address,
                c2.id_number,
                c2.id_attachment,
                c2.passport_photo
            FROM 
                clients1 c1
            LEFT JOIN 
                clients2 c2 ON c1.id = c2.id
            WHERE 
                c1.id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $client = $result->fetch_assoc();
        
        // Clean sensitive data
        unset($client['password']); // Remove password if it exists
        
        // Format date
        if (isset($client['DOB'])) {
            $client['DOB'] = date('Y-m-d', strtotime($client['DOB']));
        }

        echo json_encode([
            'success' => true,
            'client' => $client
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Client not found'
        ]);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No client ID provided'
    ]);
}
?>
