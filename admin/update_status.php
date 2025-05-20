<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

// Database connection
require_once("../connect.php");

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    if (empty($_POST['client_id']) || empty($_POST['status']) || empty($_POST['remarks'])) {
        // Redirect back with error
        header("location:view_applications.php?error=Missing required fields");
        exit();
    }
    
    $client_id = intval($_POST['client_id']);
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];
    $admin_username = $_SESSION['Admin'];
    
    // Validate status
    $valid_statuses = ['Pending', 'Approved', 'Rejected'];
    if (!in_array($status, $valid_statuses)) {
        header("location:view_applications.php?error=Invalid status");
        exit();
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update client status in clients1 table
        $update_query = "UPDATE clients1 SET status = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        
        if (!$update_stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $update_stmt->bind_param("si", $status, $client_id);
        $success = $update_stmt->execute();
        
        if (!$success) {
            throw new Exception("Execute failed: " . $update_stmt->error);
        }
        
        // Check if status_history table exists, if not create it
        $check_table = $conn->query("SHOW TABLES LIKE 'status_history'");
        if ($check_table->num_rows === 0) {
            $create_table_query = "CREATE TABLE status_history (
                id INT(11) NOT NULL AUTO_INCREMENT,
                client_id INT(11) NOT NULL,
                status VARCHAR(50) NOT NULL,
                remarks TEXT,
                admin_username VARCHAR(100),
                timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY client_id (client_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            
            $create_result = $conn->query($create_table_query);
            if (!$create_result) {
                throw new Exception("Could not create status_history table: " . $conn->error);
            }
        }
        
        // Add to status history
        $history_query = "INSERT INTO status_history (client_id, status, remarks, admin_username) VALUES (?, ?, ?, ?)";
        $history_stmt = $conn->prepare($history_query);
        
        if (!$history_stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $history_stmt->bind_param("isss", $client_id, $status, $remarks, $admin_username);
        $history_success = $history_stmt->execute();
        
        if (!$history_success) {
            throw new Exception("Execute failed: " . $history_stmt->error);
        }
        
        // Commit transaction
        $conn->commit();
        
        // Redirect with success message
        header("location:view_application_details.php?id=$client_id&success=Status updated successfully");
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        // Redirect with error message
        header("location:view_application_details.php?id=$client_id&error=Failed to update status: " . $e->getMessage());
        exit();
    }
} else {
    // Not a POST request, redirect to applications page
    header("location:view_applications.php");
    exit();
}
?>
