<?php
require_once 'connect.php';

// Create payments table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_number VARCHAR(50) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    payment_method VARCHAR(50) NOT NULL,
    client_id INT,
    FOREIGN KEY (client_id) REFERENCES clients1(id) ON DELETE SET NULL
)";

if ($conn->query($create_table_sql)) {
    echo "Payments table created or already exists successfully";
} else {
    echo "Error creating payments table: " . $conn->error;
}
