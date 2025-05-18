<?php
session_start();

if (empty($_SESSION['worker'])) {
    echo json_encode(['status' => 'error', 'message' => 'Session expired. Please login again.']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "2025");
if (!$conn) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit();
}

$worker_id = $_SESSION['worker'];
$current_password = mysqli_real_escape_string($conn, $_POST['current_password']);
$new_password = mysqli_real_escape_string($conn, $_POST['new_password']);
$confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);

// Verify current password
$query = "SELECT password FROM team_members WHERE id = '$worker_id'";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    
    if (password_verify($current_password, $row['password'])) {
        // Check if new passwords match
        if ($new_password === $confirm_password) {
            if (strlen($new_password) < 8) {
                echo json_encode(['status' => 'error', 'message' => 'Password must be at least 8 characters long.']);
                exit();
            }

            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE team_members SET password = '$hashed_password' WHERE id = '$worker_id'";
            
            if (mysqli_query($conn, $update_query)) {
                echo json_encode(['status' => 'success', 'message' => 'Password updated successfully!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Error updating password. Please try again.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'New passwords do not match!']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect!']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'User not found.']);
}

mysqli_close($conn);
?>
