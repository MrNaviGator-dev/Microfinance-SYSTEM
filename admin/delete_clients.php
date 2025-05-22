<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "2025";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    $_SESSION['error'] = "Connection failed: " . $conn->connect_error;
    header("Location: view.php");
    exit;
}

// Check if ID is provided in the URL
if (isset($_GET['id'])) {
    $client_id = $conn->real_escape_string($_GET['id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete from clients2 first (child table)
        $delete_sql2 = "DELETE FROM clients2 WHERE id = '$client_id'";
        if (!$conn->query($delete_sql2)) {
            throw new Exception("Error deleting from clients2: " . $conn->error);
        }
        
        // Then delete from clients1 (parent table)
        $delete_sql = "DELETE FROM clients1 WHERE id = '$client_id'";
        if (!$conn->query($delete_sql)) {
            throw new Exception("Error deleting from clients1: " . $conn->error);
        }
        
        // If we get here, both deletes were successful
        $conn->commit();
        $_SESSION['success'] = "Client record deleted successfully!";
        
    } catch (Exception $e) {
        // Something went wrong, rollback the transaction
        $conn->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
} else {
    $_SESSION['error'] = "No client ID provided!";
}

$conn->close();

// Redirect back to the clients list page
header("Location: view.php");
exit;
?>
