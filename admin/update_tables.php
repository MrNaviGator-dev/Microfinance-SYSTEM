<?php
require_once '../connect.php';

// Add status columns to clients1 table
$sql = "ALTER TABLE clients1 
        ADD COLUMN IF NOT EXISTS application_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        ADD COLUMN IF NOT EXISTS admin_remarks TEXT";
if (mysqli_query($conn, $sql)) {
    echo "Updated clients1 table successfully<br>";
} else {
    echo "Error updating clients1 table: " . mysqli_error($conn) . "<br>";
}

// Add status columns to filled_applications table
$sql = "ALTER TABLE filled_applications 
        ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        ADD COLUMN IF NOT EXISTS admin_remarks TEXT";
if (mysqli_query($conn, $sql)) {
    echo "Updated filled_applications table successfully";
} else {
    echo "Error updating filled_applications table: " . mysqli_error($conn);
}
?>
