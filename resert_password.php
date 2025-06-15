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
        `expires_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`),
        CONSTRAINT `reset_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `team_members` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (!mysqli_query($conn, $create_table_sql)) {
        // If there's an error creating the table, display it
        $error = "Error creating reset_codes table: " . mysqli_error($conn);
    }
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
            
            // Save new OTP to database - simplify to ensure it works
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
        
        if ($user_result && mysqli_num_rows($user_result) > 0) {
            $user = mysqli_fetch_assoc($user_result);
            $user_id = $user['id'];
            
            // Check if OTP is valid - with debug information
            $otp_query = "SELECT * FROM reset_codes WHERE user_id = '$user_id' AND code = '$otp'";
            $otp_result = mysqli_query($conn, $otp_query);
            
            if (!$otp_result) {
                $error = "An error occurred. Please try again later.";
            } else if (mysqli_num_rows($otp_result) == 0) {
                // Check if OTP has expired (30 minutes)
                $expiry_check = "SELECT created_at FROM reset_codes WHERE user_id = '$user_id'";
                $expiry_result = mysqli_query($conn, $expiry_check);
                
                if ($expiry_result && mysqli_num_rows($expiry_result) > 0) {
                    $row = mysqli_fetch_assoc($expiry_result);
                    $created_time = strtotime($row['created_at']);
                    $current_time = time();
                    $time_diff = $current_time - $created_time;
                    
                    // If OTP is older than 30 minutes (1800 seconds)
                    if ($time_diff > 1800) {
                        $error = "OTP has expired. Please request a new one.";
                    } else {
                        $error = "Invalid OTP. Please check and try again.";
                    }
                } else {
                    $error = "Invalid OTP. Please check and try again.";
                }
            } else {
                // OTP is valid, proceed to reset password
                $_SESSION['reset_verified'] = true;
                header("Location: resert_password.php?step=reset");
                exit();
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
            $update_result = mysqli_query($conn, $update_query);
            
            if ($update_result) {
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
                
                // Set success message in session and redirect to index.php
                $_SESSION['password_reset_success'] = true;
                header("Location: index.php");
                exit();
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        /* @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap'); */
        
        body {
            font-family: 'Times New Roman', Times, serif;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .reset-container {
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.1);
            overflow: hidden;
            border: 2px solid #1E3A8A;
        }
        
        .card-header {
            background-color: #1E3A8A;
            color: white;
            border-bottom: none;
            padding: 1.5rem;
            text-align: center;
        }
        
        .card-header h4 {
            font-weight: 600;
            margin-bottom: 0;
            font-size: 1.5rem;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .form-control {
            height: 50px;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            border: 1px solid #dee2e6;
            font-size: 0.95rem;
        }
        
        .form-control:focus {
            border-color: #1E3A8A;
            box-shadow: 0 0 0 0.25rem rgba(30, 58, 138, 0.25);
        }
        
        .form-label {
            font-weight: 500;
            color: #4b5563;
            margin-bottom: 0.5rem;
        }
        
        .btn-primary {
            background-color: #1E3A8A;
            border: none;
            height: 50px;
            font-weight: 600;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(30, 58, 138, 0.2);
        }
        
        .alert {
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: none;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background-color: #d1fae5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        
        .password-container {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
            z-index: 10;
        }
        
        .logo-section {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .logo-section img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            padding: 10px;
            background-color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
        }
        
        .logo-section h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1E3A8A;
            margin-bottom: 0.5rem;
        }
        
        .logo-section p {
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            color: #1E3A8A;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .otp-info {
            background-color: #eff6ff;
            border: 1px solid #dbeafe;
            color: #1e40af;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }
        
        .otp-input {
            letter-spacing: 0.5rem;
            font-weight: 600;
            text-align: center;
            font-size: 1.2rem;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="text-center mb-4">
            <h2 class="text-primary">Password Reset</h2>
            <p class="text-muted">Enter your details below</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-circle me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                <?php echo $success; ?>
                <div class="mt-4">
                    <a href="index.php" class="btn btn-primary w-100">Go to Login</a>
                </div>
            </div>
        <?php else: ?>
        
        <div class="card">
            <div class="card-header">
                <?php if ($step == 'request'): ?>
                    <h4><i class="bi bi-envelope me-2"></i>Request Password Reset</h4>
                <?php elseif ($step == 'verify'): ?>
                    <h4><i class="bi bi-shield-lock me-2"></i>Verify OTP</h4>
                <?php elseif ($step == 'reset'): ?>
                    <h4><i class="bi bi-key me-2"></i>Set New Password</h4>
                <?php endif; ?>
            </div>
            <div class="card-body">
                
                <?php if ($step == 'request'): ?>
                    <form method="post" action="resert_password.php?step=request">
                        <div class="mb-4">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" class="form-control" id="email" name="email" required 
                                       placeholder="Enter your registered email">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-send me-2"></i>Send Reset OTP
                        </button>
                    </form>
                    <button onclick="window.location.href='index.php';" class="btn btn-outline-secondary btn-sm d-block mx-auto mt-4">
                        <i class="bi bi-arrow-left me-1"></i>Back to Login
                    </button>
                
                <?php elseif ($step == 'verify'): ?>
                    <div class="otp-info">
                        <i class="bi bi-info-circle me-2"></i>
                        We've sent a 6-digit OTP to <strong><?php echo $_SESSION['reset_email']; ?></strong>
                        <p class="mt-2 mb-0 small">Please check your email inbox and spam folder.</p>
                    </div>
                    <form method="post" action="resert_password.php?step=verify">
                        <div class="mb-4">
                            <label for="otp" class="form-label">Enter OTP</label>
                            <input type="text" class="form-control otp-input" id="otp" name="otp" required 
                                   placeholder="······" maxlength="6" pattern="[0-9]{6}">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-shield-check me-2"></i>Verify OTP
                        </button>
                    </form>
                    <button onclick="window.location.href='resert_password.php';" class="btn btn-outline-secondary btn-sm d-block mx-auto mt-4">
                        <i class="bi bi-arrow-left me-1"></i>Back to Request
                    </button>
                
                <?php elseif ($step == 'reset'): ?>
                    <form method="post" action="resert_password.php?step=reset">
                        <div class="mb-4 password-container">
                            <label for="password" class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" class="form-control" id="password" name="password" required 
                                       placeholder="Enter new password" minlength="6">
                                <i class="toggle-password bi bi-eye-slash" toggle="#password"></i>
                            </div>
                            <div class="form-text">Password must be at least 6 characters long</div>
                        </div>
                        <div class="mb-4 password-container">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-lock-fill"></i>
                                </span>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                                       placeholder="Confirm new password" minlength="6">
                                <i class="toggle-password bi bi-eye-slash" toggle="#confirm_password"></i>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-lg me-2"></i>Reset Password
                        </button>
                    </form>
                <?php endif; ?>
                
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButtons = document.querySelectorAll('.toggle-password');
            
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('toggle');
                    const input = document.querySelector(targetId);
                    
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.classList.remove('bi-eye-slash');
                        this.classList.add('bi-eye');
                    } else {
                        input.type = 'password';
                        this.classList.remove('bi-eye');
                        this.classList.add('bi-eye-slash');
                    }
                });
            });
        });
    </script>
</body>
</html>
