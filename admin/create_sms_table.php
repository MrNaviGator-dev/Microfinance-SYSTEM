<?php
// Database configuration
$host = 'localhost';
$db   = '2025';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create sms_messages table
    $sql = "CREATE TABLE IF NOT EXISTS sms_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone_number VARCHAR(20) NOT NULL,
        message TEXT NOT NULL,
        sent_at DATETIME NOT NULL,
        status ENUM('pending', 'sent', 'failed') DEFAULT 'pending'
    )";

    $pdo->exec($sql);
    echo "SMS messages table created successfully!";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
