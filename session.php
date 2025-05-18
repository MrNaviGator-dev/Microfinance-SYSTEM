<?php
// Start the session
session_start();

// Check if user is not logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page
    header("Location: login.php");
    exit();
}

// Set session timeout to 30 minutes
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) {
    // Last request was more than 30 minutes ago
    session_unset();     // unset $_SESSION variable for this page
    session_destroy();   // destroy session data
    header("Location: login.php");
    exit();
}

// Update last activity timestamp
$_SESSION['LAST_ACTIVITY'] = time();
