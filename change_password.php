<?php
session_start();

if (empty($_SESSION['worker'])) {
    header("Location: home_loan_dashboard.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "2025");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$worker_id = $_SESSION['worker'];
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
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
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query = "UPDATE team_members SET password = '$hashed_password' WHERE id = '$worker_id'";
                
                if (mysqli_query($conn, $update_query)) {
                    $message = "Password updated successfully!";
                    $messageType = "success";
                } else {
                    $message = "Error updating password. Please try again.";
                    $messageType = "error";
                }
            } else {
                $message = "New passwords do not match!";
                $messageType = "error";
            }
        } else {
            $message = "Current password is incorrect!";
            $messageType = "error";
        }
    }
}

// Get user name for display
$query = "SELECT fname, lname FROM team_members WHERE id = '$worker_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    $first_name = $user['fname'];
    $last_name = $user['lname'];
} else {
    $first_name = "User";
    $last_name = "Not Found";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Loan Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f5f5f5;
        }

        .header {
            background-color: #00008B;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,139,0.2);
        }

        .container {
            max-width: 500px;
            margin: 50px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }

        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }

        .btn {
            background-color: #00008B;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }

        .btn:hover {
            background-color: #000066;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            color: #00008B;
            text-decoration: none;
        }

        .back-btn:hover {
            text-decoration: underline;
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .password-requirements {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }

        .title {
            text-align: center;
            margin-bottom: 30px;
            color: #00008B;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Loan Management System</h1>
        <div class="user-info">
            <?php echo htmlspecialchars($first_name . " " . $last_name); ?>
        </div>
    </div>

    <div class="container">
        <h2 class="title">Change Password</h2>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" onsubmit="return validateForm()">
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>

            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required>
                <div class="password-requirements">
                    Password must be at least 8 characters long
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" class="btn">Change Password</button>
        </form>

        <a href="main_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <script>
    function validateForm() {
        var newPassword = document.getElementById('new_password').value;
        var confirmPassword = document.getElementById('confirm_password').value;

        if (newPassword.length < 8) {
            alert('Password must be at least 8 characters long');
            return false;
        }

        if (newPassword !== confirmPassword) {
            alert('New passwords do not match');
            return false;
        }

        return true;
    }
    </script>
</body>
</html>
