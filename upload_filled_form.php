<?php
session_start();
require_once 'connect.php';

// Initialize variables
$success = false;
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get form data
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);

    // Handle file upload
    if (isset($_FILES['application_form']) && $_FILES['application_form']['error'] == 0) {
        $file_name = $_FILES['application_form']['name'];
        $file_tmp = $_FILES['application_form']['tmp_name'];
        $file_size = $_FILES['application_form']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // Allow PDF files only
        if ($file_ext == 'pdf' && $file_size <= 5242880) { // 5MB max
            $upload_dir = "uploads/filled_forms/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $new_file_name = uniqid() . '_' . $name . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp, $file_path)) {
                // Save to database
                $sql = "INSERT INTO filled_applications (name, phone, email, form_path, submission_date, status) 
                        VALUES (?, ?, ?, ?, NOW(), 'Pending')";
                
                if ($stmt = mysqli_prepare($conn, $sql)) {
                    mysqli_stmt_bind_param($stmt, "ssss", $name, $phone, $email, $file_path);
                    if (mysqli_stmt_execute($stmt)) {
                        $success = true;
                        $_SESSION['upload_success'] = true;
                        $_SESSION['upload_message'] = "Your application has been successfully submitted! Your application status is currently PENDING. Please regularly check your application status for admin approval.";
                        // Don't redirect immediately - we'll show the success message first
                    } else {
                        $message = "Error saving to database. Please try again.";
                    }
                    mysqli_stmt_close($stmt);
                }
            } else {
                $message = "Error uploading file. Please try again.";
            }
        } else {
            $message = "Please upload a PDF file less than 5MB in size.";
        }
    } else {
        $message = "Please select a file to upload.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Filled Application</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #00008B;
            --primary-light: rgba(0, 0, 139, 0.1);
            --text-dark: #2c3e50;
            --background-color: #f4f5f7;
            --success-color: #28a745;
        }
        
        /* Success Checkmark Animation */
        .success-checkmark {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
        }
        .success-checkmark .check-icon {
            width: 80px;
            height: 80px;
            position: relative;
            border-radius: 50%;
            box-sizing: content-box;
            border: 4px solid var(--success-color);
        }
        .success-checkmark .check-icon::before {
            top: 3px;
            left: -2px;
            width: 30px;
            transform-origin: 100% 50%;
            border-radius: 100px 0 0 100px;
        }
        .success-checkmark .check-icon::after {
            top: 0;
            left: 30px;
            width: 60px;
            transform-origin: 0 50%;
            border-radius: 0 100px 100px 0;
            animation: rotate-circle 4.25s ease-in;
        }
        .success-checkmark .check-icon::before, .success-checkmark .check-icon::after {
            content: '';
            height: 100px;
            position: absolute;
            background: #fff;
            transform: rotate(-45deg);
        }
        .success-checkmark .check-icon .icon-line {
            height: 5px;
            background-color: var(--success-color);
            display: block;
            border-radius: 2px;
            position: absolute;
            z-index: 10;
        }
        .success-checkmark .check-icon .icon-line.line-tip {
            top: 46px;
            left: 14px;
            width: 25px;
            transform: rotate(45deg);
            animation: icon-line-tip 0.75s;
        }
        .success-checkmark .check-icon .icon-line.line-long {
            top: 38px;
            right: 8px;
            width: 47px;
            transform: rotate(-45deg);
            animation: icon-line-long 0.75s;
        }
        .success-checkmark .check-icon .icon-circle {
            top: -4px;
            left: -4px;
            z-index: 10;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            position: absolute;
            box-sizing: content-box;
            border: 4px solid var(--success-color);
        }
        .success-checkmark .check-icon .icon-fix {
            top: 8px;
            width: 5px;
            left: 26px;
            z-index: 1;
            height: 85px;
            position: absolute;
            transform: rotate(-45deg);
            background-color: #fff;
        }
        @keyframes rotate-circle {
            0% { transform: rotate(-45deg); }
            5% { transform: rotate(-45deg); }
            12% { transform: rotate(-405deg); }
            100% { transform: rotate(-405deg); }
        }
        @keyframes icon-line-tip {
            0% { width: 0; left: 1px; top: 19px; }
            54% { width: 0; left: 1px; top: 19px; }
            70% { width: 50px; left: -8px; top: 37px; }
            84% { width: 17px; left: 21px; top: 48px; }
            100% { width: 25px; left: 14px; top: 46px; }
        }
        @keyframes icon-line-long {
            0% { width: 0; right: 46px; top: 54px; }
            65% { width: 0; right: 46px; top: 54px; }
            84% { width: 55px; right: 0px; top: 35px; }
            100% { width: 47px; right: 8px; top: 38px; }
        }

        body {
            background: linear-gradient(135deg, #f6f9fc 0%, #ecf3f9 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            padding: 2rem 0;
        }

        .upload-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .form-title {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-control {
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 139, 0.15);
            background-color: white;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .input-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            z-index: 10;
        }
        
        .input-with-icon {
            padding-left: 2.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 0.85rem 2rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 139, 0.2);
        }

        .btn-primary:hover {
            background-color: #000066;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 139, 0.25);
        }
        
        .btn-primary i {
            margin-right: 8px;
        }
        
        .custom-file-upload {
            border: 2px dashed rgba(0, 0, 139, 0.2);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background-color: rgba(0, 0, 139, 0.03);
            margin-bottom: 1.5rem;
        }
        
        .custom-file-upload:hover,
        .custom-file-upload-highlight {
            border-color: var(--primary-color);
            background-color: rgba(0, 0, 139, 0.06);
        }
        
        .custom-file-upload i {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .custom-file-upload p {
            margin-bottom: 0;
            color: var(--text-dark);
        }
        
        .file-name {
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: var(--primary-color);
            font-weight: 500;
            display: none;
        }

        .back-link {
            display: inline-block;
            margin-top: 1.5rem;
            color: var(--primary-color);
            background-color: rgba(0, 0, 139, 0.08);
            border: 1px solid rgba(0, 0, 139, 0.2);
            border-radius: 8px;
            padding: 0.6rem 1.2rem;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .back-link:hover {
            background-color: rgba(0, 0, 139, 0.15);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 139, 0.1);
            color: var(--primary-color);
            text-decoration: none;
        }
        
        .back-link i {
            margin-right: 6px;
            transition: transform 0.2s ease;
        }
        
        .back-link:hover i {
            transform: translateX(-3px);
        }

        .upload-info {
            background: var(--primary-light);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="upload-container">
            <h2 class="form-title">
                <i class="bi bi-cloud-upload"></i>
                Upload Filled Application
            </h2>

            <?php if (!empty($message)): ?>
                <div class="alert alert-danger mb-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div id="success-container" class="text-center py-5">
                    <div class="success-checkmark">
                        <div class="check-icon">
                            <span class="icon-line line-tip"></span>
                            <span class="icon-line line-long"></span>
                            <div class="icon-circle"></div>
                            <div class="icon-fix"></div>
                        </div>
                    </div>
                    <h3 class="text-success mb-4">Application Submitted Successfully!</h3>
                    <p class="mb-4">Your application has been successfully submitted. Please regularly check your application status for admin approval.</p>
                    <button id="redirect-btn" class="btn btn-primary btn-lg px-5">
                        <i class="bi bi-check-circle me-2"></i>Continue to Dashboard
                    </button>
                </div>
            <?php else: ?>
            
            <div class="upload-info">
                <h5><i class="bi bi-info-circle"></i> Requirements:</h5>
                <ul class="mb-0">
                    <li>Application form must be in PDF format</li>
                    <li>Maximum file size: 5MB</li>
                    <li>Make sure all required fields are filled in the form</li>
                </ul>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="input-group">
                    <label for="name" class="form-label">Full Name</label>
                    <div class="position-relative">
                        <i class="bi bi-person input-icon"></i>
                        <input type="text" class="form-control input-with-icon" id="name" name="name" placeholder="Enter your full name" required>
                    </div>
                </div>

                <div class="input-group">
                    <label for="phone" class="form-label">Phone Number</label>
                    <div class="position-relative">
                        <i class="bi bi-telephone input-icon"></i>
                        <input type="tel" class="form-control input-with-icon" id="phone" name="phone" placeholder="Enter your phone number" required>
                    </div>
                </div>

                <div class="input-group">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="position-relative">
                        <i class="bi bi-envelope input-icon"></i>
                        <input type="email" class="form-control input-with-icon" id="email" name="email" placeholder="Enter your email address" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="application_form" class="form-label">Upload Filled Application Form</label>
                    <input type="file" class="form-control d-none" id="application_form" name="application_form" accept=".pdf" required>
                    <div class="custom-file-upload" id="file-upload-area">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <p>Drag and drop your PDF file here or <span class="text-primary">click to browse</span></p>
                        <div class="file-name" id="file-name"></div>
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-upload"></i> Submit Application
                    </button>
                </div>
            </form>

            <div class="text-center mt-4">
                <a href="loan_application_dashboard.php" class="back-link">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle custom file upload
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.getElementById('application_form');
            const fileUploadArea = document.getElementById('file-upload-area');
            const fileName = document.getElementById('file-name');
            
            // Click on the upload area to trigger file input
            fileUploadArea.addEventListener('click', function() {
                fileInput.click();
            });
            
            // Handle file selection
            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    fileName.textContent = file.name;
                    fileName.style.display = 'block';
                    
                    if (file.type !== 'application/pdf') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Invalid File Type',
                            text: 'Please upload a PDF file only.',
                            confirmButtonColor: '#00008B'
                        });
                        this.value = '';
                        fileName.style.display = 'none';
                    } else if (file.size > 5242880) { // 5MB
                        Swal.fire({
                            icon: 'error',
                            title: 'File Too Large',
                            text: 'File size must be less than 5MB.',
                            confirmButtonColor: '#00008B'
                        });
                        this.value = '';
                        fileName.style.display = 'none';
                    }
                }
            });
            
            // Handle drag and drop
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            ['dragenter', 'dragover'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, unhighlight, false);
            });
            
            function highlight() {
                fileUploadArea.classList.add('custom-file-upload-highlight');
            }
            
            function unhighlight() {
                fileUploadArea.classList.remove('custom-file-upload-highlight');
            }
            
            fileUploadArea.addEventListener('drop', handleDrop, false);
            
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                fileInput.files = files;
                
                if (files && files[0]) {
                    const file = files[0];
                    fileName.textContent = file.name;
                    fileName.style.display = 'block';
                    
                    if (file.type !== 'application/pdf') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Invalid File Type',
                            text: 'Please upload a PDF file only.',
                            confirmButtonColor: '#00008B'
                        });
                        fileInput.value = '';
                        fileName.style.display = 'none';
                    } else if (file.size > 5242880) { // 5MB
                        Swal.fire({
                            icon: 'error',
                            title: 'File Too Large',
                            text: 'File size must be less than 5MB.',
                            confirmButtonColor: '#00008B'
                        });
                        fileInput.value = '';
                        fileName.style.display = 'none';
                    }
                }
            }
        });
        
        // Redirect to dashboard when button is clicked
        document.addEventListener('DOMContentLoaded', function() {
            const redirectBtn = document.getElementById('redirect-btn');
            if (redirectBtn) {
                redirectBtn.addEventListener('click', function() {
                    window.location.href = 'client_dashboard.php';
                });
            }
        });
    </script>
</body>
</html>
