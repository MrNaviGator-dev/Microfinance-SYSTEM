<?php
session_start();
require_once 'connect.php';
include 'SmsSender.php';

// Set the content type to JSON for the response
header('Content-Type: application/json');

// --- Helper function for sending JSON response and exiting ---
function json_response($success, $data) {
    echo json_encode(['success' => $success] + $data);
    exit();
}

// --- Security and Session Check ---
if (empty($_SESSION['Admin'])) {
    // If accessed without a session, return an authentication error
    http_response_code(401); // Unauthorized
    json_response(false, ['error' => 'Authentication required.']);
}

// --- Input Validation ---
if (!isset($_GET['client_id']) || !isset($_GET['days']) || !isset($_GET['amount'])) {
    http_response_code(400); // Bad Request
    json_response(false, ['error' => 'Missing required parameters.']);
}

$client_id = filter_input(INPUT_GET, 'client_id', FILTER_VALIDATE_INT);
$days_overdue = filter_input(INPUT_GET, 'days', FILTER_VALIDATE_INT);
$amount_overdue = filter_input(INPUT_GET, 'amount', FILTER_VALIDATE_FLOAT);

if ($client_id === false || $days_overdue === false || $amount_overdue === false) {
    http_response_code(400); // Bad Request
    json_response(false, ['error' => 'Invalid parameter types.']);
}

// --- Fetch Client Details ---
try {
    $query = "SELECT fname, surname, phoneNumber FROM clients1 WHERE Id = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 'i', $client_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $client = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$client) {
        http_response_code(404); // Not Found
        json_response(false, ['error' => 'Client not found.']);
    }

    $phone = $client['phoneNumber'];
    if (empty($phone)) {
        http_response_code(400); // Bad Request
        json_response(false, ['error' => 'Client does not have a valid phone number.']);
    }

    // --- Construct and Send SMS ---
    $client_name = $client['fname'] . ' ' . $client['surname'];
    $formatted_amount = number_format($amount_overdue, 2);

    $message_text = "Dear {$client_name},\n\n" .
                    "This is a reminder that your loan payment is overdue by {$days_overdue} days. " .
                    "The outstanding amount is TSH {$formatted_amount}. " .
                    "Please make your payment as soon as possible to avoid any penalties.\n\n" .
                    "If you have already made the payment, please ignore this message.\n\n" .
                    "Thank you.";

    $sms = new SmsSender();
    $sms_result = $sms->sendSms($phone, $message_text);

    // --- Return Final Response ---
    if ($sms_result) {
        json_response(true, ['message' => 'SMS sent successfully to ' . htmlspecialchars($client_name)]);
    } else {
        http_response_code(500); // Internal Server Error
        json_response(false, ['error' => 'Failed to send SMS. Please check the system configuration.']);
    }

} catch (Exception $e) {
    // Log the actual error for debugging
    error_log('SMS Sending Error: ' . $e->getMessage());
    http_response_code(500); // Internal Server Error
    json_response(false, ['error' => 'An internal server error occurred.']);
}

?>
