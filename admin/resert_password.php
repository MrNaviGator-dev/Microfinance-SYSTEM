<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './PHPMailer/src/PHPMailer.php';
require './PHPMailer/src/SMTP.php';
require './PHPMailer/src/Exception.php';
require './connect.php';

// Check if reset_codes table exists, if not create it
$check_table_sql = "SHOW TABLES LIKE 'reset_codes'";
$table_exists = mysqli_query($conn, $check_table_sql);

if (mysqli_num_rows($table_exists) == 0) {
    // Create reset_codes table if it doesn't exist
    $create_table_sql = "CREATE TABLE `reset_codes` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `code` varchar(6) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `expires_at` timestamp NOT NULL DEFAULT (current_timestamp() + INTERVAL 30 MINUTE),
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`),
        CONSTRAINT `reset_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `team_members` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    mysqli_query($conn, $create_table_sql);
}

$error = "";
$success = "";
$step = isset($_GET['step']) ? $_GET['step'] : 'request';

// Step 1: Request password reset
if ($step == 'request') {
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        
        // Check if email exists in team_members table
        $query = "SELECT id, fname, lname, email, utype FROM team_members WHERE email = '$email'";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            $user_id = $user['id'];
            $fullname = $user['fname'] . ' ' . $user['lname'];
            
            // Generate 6-digit OTP
            $otp = sprintf("%06d", mt_rand(100000, 999999));
            
            // Delete any existing OTP for this user
            $delete_query = "DELETE FROM reset_codes WHERE user_id = '$user_id'";
            mysqli_query($conn, $delete_query);
            
            // Save new OTP to database
            $insert_query = "INSERT INTO reset_codes (user_id, code) VALUES ('$user_id', '$otp')";
            
            if (mysqli_query($conn, $insert_query)) {
                // Send email with OTP
                $mail = new PHPMailer(true);
                
                try {
                    // SMTP server settings
                    $mail->isSMTP();
                    $mail->Host = "smtp.gmail.com";
                    $mail->SMTPAuth = true;
                    $mail->Username = "hurumamwansembo@gmail.com";
                    $mail->Password = "vctwiimlviznmjnj"; // App password
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;
                    
                    // Email settings
                    $mail->setFrom("hurumamwansembo@gmail.com", "LoanPortal");
                    $mail->addAddress($email, $fullname);
                    
                    $mail->isHTML(true);
                    $mail->Subject = "Password Reset OTP";
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>
                            <h2 style='color: #0056b3;'>Password Reset Request</h2>
                            <p>Dear $fullname,</p>
                            <p>We received a request to reset your password for your LoanPortal account.</p>
                            <p>Your One-Time Password (OTP) is: <strong style='font-size: 18px; color: #0056b3;'>$otp</strong></p>
                            <p>This OTP will expire in 30 minutes.</p>
                            <p>If you did not request a password reset, please ignore this email or contact support if you have concerns.</p>
                            <p>Thank you,<br>LoanPortal Team</p>
                        </div>
                    ";
                    
                    if ($mail->send()) {
                        // Store email in session for verification step
                        $_SESSION['reset_email'] = $email;
                        
                        // Redirect to verify OTP page
                        header("Location: resert_password.php?step=verify");
                        exit();
                    } else {
                        $error = "Failed to send email. Please try again.";
                    }
                } catch (Exception $e) {
                    $error = "Email could not be sent. Error: " . $mail->ErrorInfo;
                }
            } else {
                $error = "Database error. Please try again.";
            }
        } else {
            $error = "Email not found in our records.";
        }
    }
}

// Step 2: Verify OTP
if ($step == 'verify') {
    if (!isset($_SESSION['reset_email'])) {
        header("Location: resert_password.php");
        exit();
    }
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['otp'])) {
        $otp = mysqli_real_escape_string($conn, $_POST['otp']);
        $email = $_SESSION['reset_email'];
        
        // Get user ID from email
        $user_query = "SELECT id FROM team_members WHERE email = '$email'";
        $user_result = mysqli_query($conn, $user_query);
        
        if (mysqli_num_rows($user_result) > 0) {
            $user = mysqli_fetch_assoc($user_result);
            $user_id = $user['id'];
            
            // Check if OTP is valid and not expired
            $otp_query = "SELECT * FROM reset_codes WHERE user_id = '$user_id' AND code = '$otp' AND expires_at > NOW()";
            $otp_result = mysqli_query($conn, $otp_query);
            
            if (mysqli_num_rows($otp_result) > 0) {
                // OTP is valid, proceed to reset password
                $_SESSION['reset_verified'] = true;
                header("Location: resert_password.php?step=reset");
                exit();
            } else {
                $error = "Invalid or expired OTP. Please try again.";
            }
        } else {
            $error = "User not found.";
        }
    }
}

// Step 3: Reset Password
if ($step == 'reset') {
    if (!isset($_SESSION['reset_email']) || !isset($_SESSION['reset_verified'])) {
        header("Location: resert_password.php");
        exit();
    }
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['password']) && isset($_POST['confirm_password'])) {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $email = $_SESSION['reset_email'];
        
        if ($password != $confirm_password) {
            $error = "Passwords do not match.";
        } else if (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update the password in the database
            $update_query = "UPDATE team_members SET password = '$hashed_password' WHERE email = '$email'";
            
            if (mysqli_query($conn, $update_query)) {
                // Delete used OTP
                $user_query = "SELECT id FROM team_members WHERE email = '$email'";
                $user_result = mysqli_query($conn, $user_query);
                $user = mysqli_fetch_assoc($user_result);
                $user_id = $user['id'];
                
                $delete_query = "DELETE FROM reset_codes WHERE user_id = '$user_id'";
                mysqli_query($conn, $delete_query);
                
                // Clear session variables
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_verified']);
                
                $success = "Password reset successful. You can now login with your new password.";
            } else {
                $error = "Failed to update password. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | LoanPortal</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 50px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            background-color: #0056b3;
            color: white;
            border-radius: 10px 10px 0 0 !important;
            padding: 20px;
        }
        .btn-primary {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        .btn-primary:hover {
            background-color: #004494;
            border-color: #004494;
        }
        .form-control {
            height: 45px;
            border-radius: 5px;
        }
        .alert {
            border-radius: 5px;
        }
        .password-container {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 10px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="text-center mb-4">
                    <h2>LoanPortal</h2>
                    <p>Staff Password Reset</p>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                        <div class="mt-3">
                            <a href="index.php" class="btn btn-primary btn-block">Go to Login</a>
                        </div>
                    </div>
                <?php else: ?>
                
                <div class="card">
                    <div class="card-header">
                        <?php if ($step == 'request'): ?>
                            <h4 class="mb-0">Request Password Reset</h4>
                        <?php elseif ($step == 'verify'): ?>
                            <h4 class="mb-0">Verify OTP</h4>
                        <?php elseif ($step == 'reset'): ?>
                            <h4 class="mb-0">Set New Password</h4>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        
                        <?php if ($step == 'request'): ?>
                            <form method="post" action="resert_password.php?step=request">
                                <div class="form-group">
                                    <label for="email">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required placeholder="Enter your registered email">
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">Send Reset OTP</button>
                            </form>
                            <div class="mt-3 text-center">
                                <a href="index.php">Back to Login</a>
                            </div>
                        
                        <?php elseif ($step == 'verify'): ?>
                            <p>We've sent a 6-digit OTP to <strong><?php echo $_SESSION['reset_email']; ?></strong></p>
                            <form method="post" action="resert_password.php?step=verify">
                                <div class="form-group">
                                    <label for="otp">Enter OTP</label>
                                    <input type="text" class="form-control" id="otp" name="otp" required placeholder="Enter 6-digit OTP" maxlength="6" pattern="[0-9]{6}">
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">Verify OTP</button>
                            </form>
                            <div class="mt-3 text-center">
                                <a href="resert_password.php">Back to Request</a>
                            </div>
                        
                        <?php elseif ($step == 'reset'): ?>
                            <form method="post" action="resert_password.php?step=reset">
                                <div class="form-group password-container">
                                    <label for="password">New Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required placeholder="Enter new password" minlength="6">
                                    <i class="toggle-password fas fa-eye-slash" toggle="#password"></i>
                                </div>
                                <div class="form-group password-container">
                                    <label for="confirm_password">Confirm Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required placeholder="Confirm new password" minlength="6">
                                    <i class="toggle-password fas fa-eye-slash" toggle="#confirm_password"></i>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
                            </form>
                        <?php endif; ?>
                        
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Toggle password visibility
        $(document).on('click', '.toggle-password', function() {
            const input = $($(this).attr('toggle'));
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                $(this).removeClass('fa-eye-slash').addClass('fa-eye');
            } else {
                input.attr('type', 'password');
                $(this).removeClass('fa-eye').addClass('fa-eye-slash');
            }
        });
    </script>
</body>
</html>
