<?php
session_start();
require_once("connect.php");
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './PHPMailer/src/PHPMailer.php';
require './PHPMailer/src/SMTP.php';
require './PHPMailer/src/Exception.php';

// Check if user is logged in
if (!isset($_SESSION['temp_user_id']) && !isset($_SESSION['temp_user_type']) && !isset($_SESSION['temp_user_email'])) {
    header("Location: index.php");
    exit();
}

$error = "";
$user_id = $_SESSION['temp_user_id'];
$user_type = $_SESSION['temp_user_type'];
$email = $_SESSION['temp_user_email'];

// Check if verification_codes table exists, if not create it
$check_table_sql = "SHOW TABLES LIKE 'verification_codes'";
$table_exists = mysqli_query($conn, $check_table_sql);

if (mysqli_num_rows($table_exists) == 0) {
    // Create verification_codes table if it doesn't exist
    $create_table_sql = "CREATE TABLE `verification_codes` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `code` varchar(6) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`),
        CONSTRAINT `verification_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `team_members` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (!mysqli_query($conn, $create_table_sql)) {
        $error = "Error creating verification_codes table: " . mysqli_error($conn);
    }
}

// Handle resend OTP request
if (isset($_GET['resend']) && $_GET['resend'] == 'true') {
    // Reset the OTP sent flag to trigger a new OTP generation
    unset($_SESSION['otp_sent']);
}

// If OTP not yet sent, generate and send it
if (!isset($_SESSION['otp_sent'])) {
    // Generate 6-digit OTP
    $otp = sprintf("%06d", mt_rand(100000, 999999));
    
    // Delete any existing OTP for this user
    $delete_query = "DELETE FROM verification_codes WHERE user_id = '$user_id'";
    mysqli_query($conn, $delete_query);
    
    // Save new OTP to database
    $insert_query = "INSERT INTO verification_codes (user_id, code) VALUES ('$user_id', '$otp')";
    
    if (mysqli_query($conn, $insert_query)) {
        // Get user's name
        $name_query = "SELECT fname, lname FROM team_members WHERE id = '$user_id'";
        $name_result = mysqli_query($conn, $name_query);
        $user = mysqli_fetch_assoc($name_result);
        $fullname = $user['fname'] . ' ' . $user['lname'];
        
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
            $mail->Subject = "Login Verification Code";
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>
                    <h2 style='color: #0056b3;'>Login Verification</h2>
                    <p>Dear $fullname,</p>
                    <p>Your verification code for LoanPortal login is:</p>
                    <p style='font-size: 24px; font-weight: bold; color: #0056b3; text-align: center; padding: 10px; background-color: #f8f9fa; border-radius: 5px;'>$otp</p>
                    <p>This code will expire in 10 minutes.</p>
                    <p>If you did not attempt to login, please contact the administrator immediately.</p>
                    <p>Thank you,<br>LoanPortal Team</p>
                </div>
            ";
            
            $mail->send();
            $_SESSION['otp_sent'] = true;
        } catch (Exception $e) {
            $error = "Email could not be sent. Error: " . $mail->ErrorInfo;
        }
    } else {
        $error = "Database error. Please try again.";
    }
}

// Process OTP verification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['otp'])) {
    $entered_otp = mysqli_real_escape_string($conn, $_POST['otp']);
    
    // Check if OTP is valid
    $otp_query = "SELECT * FROM verification_codes WHERE user_id = '$user_id' AND code = '$entered_otp'";
    $otp_result = mysqli_query($conn, $otp_query);
    
    if ($otp_result && mysqli_num_rows($otp_result) > 0) {
        // OTP is valid, delete it and proceed to dashboard
        $delete_query = "DELETE FROM verification_codes WHERE user_id = '$user_id'";
        mysqli_query($conn, $delete_query);
        
        // Set proper session variables
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_user_type']);
        unset($_SESSION['temp_user_email']);
        unset($_SESSION['otp_sent']);
        
        if ($user_type == "Admin") {
            $_SESSION['Admin'] = $email;
            header("Location: admin/admin_home_dashboard.php");
            exit();
        } else {
            $_SESSION['worker'] = $user_id;
            header("Location: main_dashboard.php");
            exit();
        }
    } else {
        // Check if OTP has expired (10 minutes)
        $expiry_check = "SELECT created_at FROM verification_codes WHERE user_id = '$user_id'";
        $expiry_result = mysqli_query($conn, $expiry_check);
        
        if ($expiry_result && mysqli_num_rows($expiry_result) > 0) {
            $row = mysqli_fetch_assoc($expiry_result);
            $created_time = strtotime($row['created_at']);
            $current_time = time();
            $time_diff = $current_time - $created_time;
            
            // If OTP is older than 10 minutes (600 seconds)
            if ($time_diff > 600) {
                $error = "Verification code has expired. Please request a new one.";
            } else {
                $error = "Invalid verification code. Please try again.";
            }
        } else {
            $error = "Invalid verification code. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Login | LoanPortal</title>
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
        
        .verify-container {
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
        
        .resend-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            color: #1E3A8A;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .resend-link:hover {
            text-decoration: underline;
        }
        
        .lock-icon {
            font-size: 3rem;
            color: #1E3A8A;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <div class="text-center mb-4">
            <i class="bi bi-shield-lock lock-icon"></i>
            <h2 class="text-primary">Two-Factor Authentication</h2>
            <p class="text-muted">Please verify your identity to continue</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-circle me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h4><i class="bi bi-shield-check me-2"></i>Verify Your Identity</h4>
            </div>
            <div class="card-body">
                <div class="otp-info">
                    <i class="bi bi-info-circle me-2"></i>
                    We've sent a 6-digit verification code to <strong><?php echo $email; ?></strong>
                    <p class="mt-2 mb-0 small">Please check your email inbox and spam folder.</p>
                </div>
                
                <form method="post" action="verify_otp.php">
                    <div class="mb-4">
                        <label for="otp" class="form-label">Enter Verification Code</label>
                        <input type="text" class="form-control otp-input" id="otp" name="otp" required 
                               placeholder="······" maxlength="6" pattern="[0-9]{6}" autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="bi bi-shield-check me-2"></i>Verify & Continue
                    </button>
                </form>
                
                <a href="verify_otp.php?resend=true" class="resend-link">
                    <i class="bi bi-arrow-repeat me-1"></i>Resend Verification Code
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
