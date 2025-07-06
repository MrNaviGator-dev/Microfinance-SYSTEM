<?php
require_once 'connect.php';

// Create payment reminders table
$query = "CREATE TABLE IF NOT EXISTS payment_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    message_sent TINYINT(1) DEFAULT 0,
    sent_date DATETIME,
    FOREIGN KEY (client_id) REFERENCES clients1(Id)
)";

if (mysqli_query($conn, $query)) {
    echo "Payment reminders table created successfully";
} else {
    echo "Error creating table: " . mysqli_error($conn);
}

mysqli_close($conn);
