<?php
// This is a redirect file to point to the actual download_payments.php in the parent directory
// First, make sure no output has been sent before
if (ob_get_level()) {
    ob_end_clean();
}

// Get any parameters from the URL
$query_string = $_SERVER['QUERY_STRING'];

// Redirect to the actual file in the parent directory
header("Location: ../download_payments.php" . ($query_string ? "?$query_string" : ""));
exit;
?>
