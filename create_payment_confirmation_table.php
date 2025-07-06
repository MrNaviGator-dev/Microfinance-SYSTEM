<?php
require_once 'connect.php';

// Create payment confirmations table
$query = "CREATE TABLE IF NOT EXISTS payment_confirmations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    loan_id INT NOT NULL,
    payment_amount DECIMAL(10,2) NOT NULL,
    sms_status VARCHAR(20),
    sms_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients1(Id),
    FOREIGN KEY (loan_id) REFERENCES loan_applications(id)
)";

if (mysqli_query($conn, $query)) {
    echo "Payment confirmations table created successfully";
} else {
    echo "Error creating table: " . mysqli_error($conn);
}

mysqli_close($conn);
