<?php
// Start the session to access session data
session_start();

// Store login status if needed
$worker = isset($_SESSION['worker']) ? $_SESSION['worker'] : null;

// Clear registration-specific session variables
unset($_SESSION['client_id']);
unset($_SESSION['upload_success']);
unset($_SESSION['show_success_modal']);
unset($_SESSION['documents_completed']);
unset($_SESSION['registration_complete']);
unset($_SESSION['message']);

// Restore login state
if ($worker) {
    $_SESSION['worker'] = $worker;
}

// Return success response
header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>
