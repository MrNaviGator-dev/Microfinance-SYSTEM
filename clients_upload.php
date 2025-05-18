<?php
session_start();

// Verify if user has a client_id (coming from registration)
if (!isset($_SESSION['client_id'])) {
    // Redirect back to registration if client_id doesn't exist
    header('Location: clients_register.php');
    exit;
}

// Store client_id for use in queries
$client_id = $_SESSION['client_id'];

// Unganisho la database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "2025"; // Jina la database ni loan

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Pokea data kutoka kwenye fomu
        $id_type = htmlspecialchars($_POST['id_type']);
        $occupation = htmlspecialchars($_POST['occupation']);
        $address = htmlspecialchars($_POST['address']);
        $id_number = htmlspecialchars($_POST['id_number']);

        // Pokea attachment ya kitambulisho
        if (isset($_FILES['id_attachment']) && $_FILES['id_attachment']['error'] == 0) {
            $file_name = $_FILES['id_attachment']['name'];
            $file_tmp = $_FILES['id_attachment']['tmp_name'];
            $file_size = $_FILES['id_attachment']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if ($file_ext == 'pdf' && $file_size <= 2097152) { // PDF pekee, Max 2MB
                $upload_dir = "uploads/";
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $new_file_name = uniqid() . '.' . $file_ext;
                $file_path = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp, $file_path)) {
                    // Pokea Passport Size ikiwa ipo
                    if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] == 0) {
                        $photo_name = $_FILES['passport_photo']['name'];
                        $photo_tmp = $_FILES['passport_photo']['tmp_name'];
                        $photo_size = $_FILES['passport_photo']['size'];
                        $photo_ext = strtolower(pathinfo($photo_name, PATHINFO_EXTENSION));

                        $allowed_photo_types = ['jpg', 'jpeg', 'png'];
                        if (in_array($photo_ext, $allowed_photo_types) && $photo_size <= 2097152) {
                            $photo_new_name = uniqid() . '.' . $photo_ext;
                            $photo_path = $upload_dir . $photo_new_name;
                            move_uploaded_file($photo_tmp, $photo_path);
                        } else {
                            $_SESSION['message'] = "<div class='text-center'><p class='text-danger fw-bold fst-italic'>Passport size photo must be JPG, JPEG, or PNG, and under 2MB.</p></div>";
                            exit;
                        }
                    } else {
                        $photo_path = null; // Hakuna picha imeambatanishwa
                    }

                    // Hifadhi data kwenye database
                    // Store client_id in session but don't use it in the query since the column doesn't exist
                    $stmt = $conn->prepare("INSERT INTO clients2 (id_type, occupation, address, id_number, id_attachment, passport_photo)
                                            VALUES (:id_type, :occupation, :address, :id_number, :id_attachment, :passport_photo)");
                    $stmt->bindParam(':id_type', $id_type);
                    $stmt->bindParam(':occupation', $occupation);
                    $stmt->bindParam(':address', $address);
                    $stmt->bindParam(':id_number', $id_number);
                    $stmt->bindParam(':id_attachment', $file_path);
                    $stmt->bindParam(':passport_photo', $photo_path);

                    $stmt->execute();
                    $_SESSION['upload_success'] = true;
                    $_SESSION['show_success_modal'] = true;
                    // Keep client_id in session but mark documents as completed
                    $_SESSION['documents_completed'] = true;
                    
                    // Uncomment this line to bypass the modal and redirect directly
                    // header('Location: clients_kin_inf.php'); exit;
                    
                    echo "<script>
                        window.onload = function() {
                            showSuccessModal();
                        };
                    </script>";
                } else {
                    $_SESSION['message'] = "<div class='text-center'><p class='text-danger fw-bold fst-italic'>Failed to upload the ID attachment.</p></div>";
                }
            } else {
                $_SESSION['message'] = "<div class='text-center'><p class='text-danger fw-bold fst-italic'>Invalid file type for ID attachment. Please upload a PDF file under 2MB.</p></div>";
            }
        } else {
            $_SESSION['message'] = "<div class='text-center'><p class='text-danger fw-bold fst-italic'>Please attach a valid ID file (PDF only).</p></div>";
        }
    }
} catch (PDOException $e) {
    $_SESSION['message'] = "<div class='text-center'><p class='text-danger fw-bold fst-italic'>Error: " . $e->getMessage() . "</p></div>";
}

$conn = null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Documents Upload</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap');

    :root {
        --primary-color: #00008B;
        --primary-light: rgba(0, 0, 139, 0.1);
        --text-dark: #2c3e50;
        --text-light: #6c757d;
        --success: #28a745;
        --border-color: #e1e5ea;
    }
        body {
            background: linear-gradient(135deg, #f6f9fc 0%, #ecf3f9 100%);
            color: var(--text-dark);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 0;
        }

        .form-container {
            width: 95%;
            max-width: 900px;
            padding: 40px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 139, 0.1);
            margin: 0 auto;
            position: relative;
        }

        .form-heading {
            background: var(--primary-color);
            color: white;
            padding: 15px 25px;
            border-radius: 12px;
            text-align: center;
            font-weight: 600;
            font-size: 28px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 139, 0.2);
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
        }

        .section-title i {
            background: var(--primary-light);
            padding: 8px;
            border-radius: 8px;
            margin-right: 10px;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            border: 2px solid var(--border-color);
            padding: 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        .file-upload {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            background: #fafbfc;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .file-upload:hover {
            border-color: var(--primary-color);
            background: var(--primary-light);
        }

        .file-upload i {
            font-size: 24px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .button-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
        }

        .back-btn {
            background: #f8f9fa;
            color: #333;
            padding: 10px 20px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: #e9ecef;
            text-decoration: none;
            color: #333;
        }

        .submit-btn {
            background: #000080;
            color: white;
            padding: 10px 30px;
            border: none;
            border-radius: 5px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background: #000066;
            transform: translateY(-2px);
        }

        .file-upload-text {
            font-size: 14px;
            color: var(--text-light);
            text-align: center;
        }

        .file-upload input[type='file'] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .btn-submit {
            background: var(--primary-color);
            color: white;
            padding: 14px 35px;
            border-radius: 8px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
        }

        .btn-submit:hover {
            background: #000066;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 139, 0.2);
        }

        .btn-submit i {
            font-size: 18px;
        }


    </style>
</head>
<body>

    <div class="container d-flex justify-content-center">
        <div class="form-container">

            <h2 class="form-heading">Important Attachments for a Loan Applicant</h2>
                <?php
                if (isset($_SESSION['message'])) {
                    echo $_SESSION['message'];
                    unset($_SESSION['message']);
                }
                ?>
            <form action="" method="POST" enctype="multipart/form-data">
                <!-- Personal Information Section -->
                <div class="mb-4">
                    <h3 class="section-title"><i class="fas fa-user"></i>Personal Information</h3>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label for="id_type" class="form-label">ID Type</label>
                            <select id="id_type" name="id_type" class="form-select" required>
                                <option value="" disabled selected>Select ID Type</option>
                                <option value="Voter ID">Voter ID</option>
                                <option value="National ID">National ID (NIDA)</option>
                                <option value="Passport">Passport</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="occupation" class="form-label">Occupation</label>
                            <input type="text" id="occupation" name="occupation" class="form-control" placeholder="e.g software engineer" required>
                        </div>
                    </div>
                    <div class="row g-4 mt-2">
                        <div class="col-md-6">
                            <label for="address" class="form-label">Address</label>
                            <textarea id="address" name="address" class="form-control" rows="3" placeholder="e.g P.O.BOX 172, TUNDUMA." required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="id_number" class="form-label">ID Number</label>
                            <input type="text" id="id_number" name="id_number" class="form-control" required>
                        </div>
                    </div>
                </div>

                <!-- Document Upload Section -->
                <div class="mb-4">
                    <h3 class="section-title"><i class="fas fa-file-upload"></i>Document Upload</h3>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">ID Document (PDF only, max 2MB)</label>
                            <div class="file-upload">
                                <i class="fas fa-file-pdf"></i>
                                <input type="file" name="id_attachment" accept=".pdf" required>
                                <div class="file-upload-text">
                                    <span>Drop your ID document here or click to browse</span>
                                    <br>
                                    <small>Supported format: PDF</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Passport Photo (JPG, JPEG, PNG, max 2MB)</label>
                            <div class="file-upload">
                                <i class="fas fa-image"></i>
                                <input type="file" name="passport_photo" accept=".jpg,.jpeg,.png" required>
                                <div class="file-upload-text">
                                    <span>Drop your passport photo here or click to browse</span>
                                    <br>
                                    <small>Supported formats: JPG, JPEG, PNG</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="button-container">
                    <a href="client_dashboard.php" class="back-btn">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <button type="submit" name="btn" class="submit-btn">
                        <i class="fas fa-save me-2"></i> Save Documents
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 10px; box-shadow: 0 5px 15px rgba(0, 0, 139, 0.2);">
                <div class="modal-header" style="background: #000080; color: white; border: none;">
                    <h5 class="modal-title" id="successModalLabel">Success</h5>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                    <h4 class="mt-3">Well Done!</h4>
                    <p>You have successfully filled additional information and required documents.</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <a href="clients_kin_inf.php" class="btn btn-primary px-5 py-2" style="background-color: #000080; color: white; font-weight: bold; border: none;">
                        <i class="fas fa-arrow-right me-2"></i> OK
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showSuccessModal() {
            const successModal = new bootstrap.Modal(document.getElementById('successModal'));
            successModal.show();
        }
        
        <?php if(isset($_SESSION['upload_success']) && $_SESSION['upload_success']): ?>
        // Show modal if session indicates success
        document.addEventListener('DOMContentLoaded', function() {
            showSuccessModal();
            <?php unset($_SESSION['upload_success']); ?>
        });
        <?php endif; ?>
    </script>
</body>
</html>
