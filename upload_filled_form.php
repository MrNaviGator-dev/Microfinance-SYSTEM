<?php
session_start();
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $success = false;
    $message = '';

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
                $sql = "INSERT INTO filled_applications (name, phone, email, form_path, submission_date) 
                        VALUES (?, ?, ?, ?, NOW())";
                
                if ($stmt = mysqli_prepare($conn, $sql)) {
                    mysqli_stmt_bind_param($stmt, "ssss", $name, $phone, $email, $file_path);
                    if (mysqli_stmt_execute($stmt)) {
                        $success = true;
                        $_SESSION['upload_success'] = true;
                        header('Location: client_dashboard.php');
                        exit;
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
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 139, 0.15);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }

        .btn-primary:hover {
            background-color: #000066;
        }

        .back-link {
            display: inline-block;
            margin-top: 1rem;
            color: var(--primary-color);
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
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
                <div class="alert alert-danger"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="upload-info">
                <h5><i class="bi bi-info-circle"></i> Requirements:</h5>
                <ul class="mb-0">
                    <li>Application form must be in PDF format</li>
                    <li>Maximum file size: 5MB</li>
                    <li>Make sure all required fields are filled in the form</li>
                </ul>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="tel" class="form-control" id="phone" name="phone" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>

                <div class="mb-4">
                    <label for="application_form" class="form-label">Upload Filled Application Form (PDF)</label>
                    <input type="file" class="form-control" id="application_form" name="application_form" accept=".pdf" required>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-upload"></i> Submit Application
                    </button>
                </div>
            </form>

            <div class="text-center mt-3">
                <a href="loan_application_dashboard.php" class="back-link">
                    <i class="bi bi-arrow-left"></i> Back to Application Options
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
