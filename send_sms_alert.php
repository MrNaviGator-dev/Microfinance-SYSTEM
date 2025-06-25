<?php
session_start();
require_once 'connect.php';
include "smsSender.php";

header('Content-Type: application/json');

function send_json_response($data) {
    echo json_encode($data);
    exit();
}

if (empty($_SESSION['worker'])) {
    send_json_response(['success' => false, 'error' => 'Authentication required.']);
}

if (!isset($_GET['client_id']) || !isset($_GET['days']) || !isset($_GET['amount'])) {
    send_json_response(['success' => false, 'error' => 'Missing required parameters.']);
}

$client_id = intval($_GET['client_id']);
$days_overdue = intval($_GET['days']);
$amount_overdue = floatval($_GET['amount']);

// Fetch client details
$query = "SELECT fname, surname, phoneNumber FROM clients1 WHERE Id = ?";
$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    send_json_response(['success' => false, 'error' => 'Database error: ' . mysqli_error($conn)]);
}

mysqli_stmt_bind_param($stmt, 'i', $client_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$client = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$client) {
    send_json_response(['success' => false, 'error' => 'Client not found.']);
}

$phone = $client['phoneNumber'];

// Construct the message
$default_message = "Dear " . $client['fname'] . " " . $client['surname'] . ",\n\n";
$default_message .= "This is a reminder that your loan payment is overdue by " . $days_overdue . " days. ";
$default_message .= "The outstanding amount is TSH " . number_format($amount_overdue, 2) . ". ";
$default_message .= "Please make your payment as soon as possible to avoid any penalties.\n\n";
$default_message .= "If you have already made the payment, please ignore this message.\n\n";
$default_message .= "Thank you.";

// Send the SMS
$sms = new SmsSender();
$sms_sent_result_json = $sms->sendSms($phone, $default_message);
$sms_sent_result = json_decode($sms_sent_result_json, true);

// Check if the SMS was sent successfully.
if (isset($sms_sent_result['success']) && $sms_sent_result['success'] === true) {
    // Log the SMS to the database
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'sms_logs'");
    if ($check_table && mysqli_num_rows($check_table) == 0) {
        $create_table = "CREATE TABLE IF NOT EXISTS sms_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            client_id INT NOT NULL,
            message TEXT NOT NULL,
            sent_date DATETIME NOT NULL,
            FOREIGN KEY (client_id) REFERENCES clients1(Id)
        )";
        mysqli_query($conn, $create_table);
    }
    
    $log_query = "INSERT INTO sms_logs (client_id, message, sent_date) VALUES (?, ?, NOW())";
    $log_stmt = mysqli_prepare($conn, $log_query);
    if ($log_stmt) {
        mysqli_stmt_bind_param($log_stmt, 'is', $client_id, $default_message);
        mysqli_stmt_execute($log_stmt);
        mysqli_stmt_close($log_stmt);
    }
    
    send_json_response(['success' => true]);
} else {
    $error_message = isset($sms_sent_result['message']) ? $sms_sent_result['message'] : 'Failed to send SMS.';
    send_json_response(['success' => false, 'error' => $error_message, 'details' => $sms_sent_result_json]);
}

?>
