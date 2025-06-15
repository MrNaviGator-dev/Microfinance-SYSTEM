<?php
session_start();
require_once("connect.php");

$errorMessage = "";
$successMessage = "";

// Check if coming from password reset
if(isset($_SESSION['password_reset_success'])) {
    $successMessage = "Password reset successful. You can now login with your new password.";
    unset($_SESSION['password_reset_success']);
}

if(isset($_POST["login"])){
    $email = $_POST['email'];
    $password = $_POST['password'];

    if(empty($email) || empty($password)){
        $errorMessage = "You must fill Username and Password";
    } else {
        $select = "SELECT id, password, utype FROM team_members WHERE email='$email'";
        $sql = mysqli_query($conn, $select);

        if($sql && mysqli_num_rows($sql) > 0){
            $result = mysqli_fetch_array($sql);
            $pass = $result['password'];
            $utype = $result['utype'];
            $user_id = $result['id']; // Fetch user ID

            if(password_verify($password, $pass)){
                // Store user information in temporary session variables
                $_SESSION['temp_user_id'] = $user_id;
                $_SESSION['temp_user_type'] = $utype;
                $_SESSION['temp_user_email'] = $email;
                
                // Reset OTP sent flag to ensure a new OTP is generated
                unset($_SESSION['otp_sent']);
                
                // Redirect to verification page
                header("location:verify_otp.php");
                die();
            } else {
                $errorMessage = "Wrong username or password";
            }
        } else {
            $errorMessage = "User not found";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LMS login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        /* @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap'); */
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            font-family: 'Times New Roman', Times, serif;
        }
        .login-container {
            background-color: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.1);
            text-align: center;
            width: 380px;
            border: 2px solid #1E3A8A;
        }
        .logo-heading {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1E3A8A;
            margin-bottom: 1rem;
        }
        .login-container img {
            width: 70px;
            margin-bottom: 1.5rem;
            border-radius: 50%;
            padding: 10px;
            background-color: #f8f9fa;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .login-container h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1E3A8A;
            margin-bottom: 1.5rem;
        }
        .input-group {
            margin-bottom: 1.5rem;
        }
        .input-group-text {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #1E3A8A;
        }
        .form-control {
            border: 1px solid #dee2e6;
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }
        .form-control:focus {
            border-color: #1E3A8A;
            box-shadow: 0 0 0 0.2rem rgba(30, 58, 138, 0.25);
        }
        .btn-primary {
            background-color: #1E3A8A;
            border: none;
            padding: 0.7rem 1.8rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(30, 58, 138, 0.2);
        }
        .forgot-password {
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #4b5563;
        }
        .forgot-password a {
            color: #1E3A8A;
            text-decoration: none;
            font-weight: 500;
        }
        .forgot-password a:hover {
            text-decoration: underline;
        }
        .error-message {
            background-color: #fee2e2;
            color: #dc2626;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            border: 1px solid #fecaca;
        }
        .success-message {
            background-color: #d1fae5;
            color: #047857;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            border: 1px solid #a7f3d0;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            z-index: 10;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <p class="logo-heading">Welcome Back!</p>
        <img src="images/loan_logo.jpeg" alt="Loan Logo">
        <h1>Loan Management System</h1>

        <?php if($errorMessage != ""): ?>
            <div class="error-message">
                <i class="bi bi-exclamation-circle me-2"></i>
                <?php echo $errorMessage; ?>
            </div>
        <?php endif; ?>
        
        <?php if($successMessage != ""): ?>
            <div class="success-message">
                <i class="bi bi-check-circle me-2"></i>
                <?php echo $successMessage; ?>
            </div>
        <?php endif; ?>
        
        <form action="index.php" method="POST">
            <div class="input-group">
                <span class="input-group-text">
                    <i class="bi bi-person"></i>
                </span>
                <input type="text" class="form-control" placeholder="Enter your username" name="email" required>
            </div>
            <div class="input-group position-relative">
                <span class="input-group-text">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" class="form-control" id="password" placeholder="Enter your password" name="password" required>
                <span class="password-toggle" onclick="togglePasswordVisibility()">
                    <i class="bi bi-eye-slash" id="togglePassword"></i>
                </span>
            </div>
            <button type="submit" class="btn btn-primary w-100" name="login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
            <div class="forgot-password">
                <span>Forgot your password? </span>
                <a href="resert_password.php">Reset here</a>
            </div>
        </form>
        <div class="text-center mt-3" style="font-size: 0.9rem;">
            Go back to <a href="home_loan_dashboard.php" style="color: #1E3A8A; text-decoration: none; font-weight: 500;">Homepage</a>
        </div>
    </div>
    
    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePassword');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            }
        }
    </script>
</body>
</html>
