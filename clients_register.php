<?php
// Start session to track user progress through registration steps
session_start();

// Reset any existing client registration data if user is starting fresh
if (!isset($_POST["btn"])) {
    // Clear previous registration data but preserve login state
    $worker = isset($_SESSION['worker']) ? $_SESSION['worker'] : null;
    session_unset();
    if ($worker) $_SESSION['worker'] = $worker;
}

error_reporting(0);
require_once("connect.php");

if(isset($_POST["btn"])) {
    $first = $_POST['first'];
    $middle = $_POST['middle'];
    $last = $_POST['last'];
    
    // Process phone number to ensure it has +255 prefix
    $phone = $_POST['phone'];
    // Remove any spaces, dashes or other non-digit characters except +
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    // Check if phone already starts with +255
    if (strpos($phone, '+255') !== 0) {
        // If number starts with 0, remove it and add +255
        if (strpos($phone, '0') === 0) {
            $phone = '+255' . substr($phone, 1);
        } 
        // If number starts with 255, add a + sign
        else if (strpos($phone, '255') === 0) {
            $phone = '+' . $phone;
        }
        // Otherwise just add +255 prefix
        else {
            $phone = '+255' . $phone;
        }
    }
    
    $date = $_POST['date'];
    $email = $_POST['email'];
    $gender = $_POST['gender'];
    $region = $_POST['region'];
    $district = $_POST['district'];
    $street = $_POST['street'];  // Added street

    // Check if email already exists
    $checkEmailQuery = "SELECT * FROM clients1 WHERE email='$email'";
    $checkEmailResult = mysqli_query($conn, $checkEmailQuery);

    if(mysqli_num_rows($checkEmailResult) > 0) {
        echo "<script>alert('Email already exists. Please register with a unique email address.');</script>";
    } else {
        // Insert data into database
        $insert = "INSERT INTO clients1(fname, mname, surname, phoneNumber, DOB, email, gender, region, district, street) 
                   VALUES('$first', '$middle', '$last', '$phone', '$date', '$email', '$gender', '$region', '$district', '$street')";

        $sql = mysqli_query($conn, $insert);

        if($sql) {
            $client_id = mysqli_insert_id($conn);
            $_SESSION['client_id'] = $client_id;
            // Set success message to display
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    showSuccessModal();
                });
            </script>";
        } else {
            echo "<script>alert('Error occurred, please try again.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Form</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    /* Modern Custom Styling */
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
        font-family: 'Inter', sans-serif;
        min-height: 100vh;
        color: var(--text-dark);
    }

    .form-container {
        margin: 30px auto;
        background: white;
        padding: 40px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 139, 0.1);
        max-width: 900px;
        width: 95%;
        position: relative;
    }

    .form-title {
        font-size: 28px;
        font-weight: 600;
        text-align: center;
        margin-bottom: 30px;
        background: var(--primary-color);
        color: white;
        padding: 15px 25px;
        border-radius: 12px;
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

    .form-control, .form-select, .input-group-text {
        border: 2px solid var(--border-color);
        padding: 12px;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-size: 14px;
    }

    .input-group .form-control {
        border-left: none;
    }

    .input-group-text {
        background: white;
        color: var(--text-light);
        border-right: none;
        font-weight: 500;
    }

    .form-control:focus {
        border-color: #00008B;
        box-shadow: 0 0 0 3px rgba(0, 0, 139, 0.1);
    }

    .form-label {
        font-weight: 500;
        color: #2c3e50;
        margin-bottom: 8px;
    }

    .form-select {
        border: 2px solid #e1e5ea;
        padding: 12px;
        border-radius: 8px;
        cursor: pointer;
    }

    .form-select:focus {
        border-color: #00008B;
        box-shadow: 0 0 0 3px rgba(0, 0, 139, 0.1);
    }

    .form-check-input:checked {
        background-color: #00008B;
        border-color: #00008B;
    }

    .btn-custom {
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

    .btn-custom i {
        font-size: 18px;
    }

    .btn-custom:hover {
        background: #000066;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 139, 0.2);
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

    .success-message {
        background: #d4edda;
        color: #155724;
        padding: 15px 25px;
        margin: 20px 0 30px;
        text-align: center;
        font-size: 16px;
        font-weight: 500;
        border-radius: 8px;
        border-left: 4px solid #28a745;
    }

    /* Responsive Adjustments */
    @media (max-width: 768px) {
        .form-container {
            padding: 25px;
            margin: 15px auto;
        }

        .form-title {
            font-size: 24px;
            padding: 12px 20px;
        }
    }
    </style>
</head>
<body>

<div class="container">
    <div class="form-container">
        <h2 class="form-title"><i class="fas fa-user-plus me-2"></i>Client Registration</h2>
        <form action="" method="post" id="registrationForm">

        <!-- Display success message after form submission -->
        <?php if (isset($message)) { ?>
            <div class="success-message">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
            </div>
        <?php } ?>

        <!-- Personal Information Section -->
        <div class="mb-4">
            <h5 class="section-title"><i class="fas fa-user me-2"></i>Personal Information</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="first" class="form-label">First Name</label>
                    <input type="text" class="form-control" id="first" name="first" placeholder="Enter first name" required>
                </div>
                <div class="col-md-4">
                    <label for="middle" class="form-label">Middle Name</label>
                    <input type="text" class="form-control" id="middle" name="middle" placeholder="Enter middle name" required>
                </div>
                <div class="col-md-4">
                    <label for="last" class="form-label">Surname</label>
                    <input type="text" class="form-control" id="last" name="last" placeholder="Enter surname" required>
                </div>
            </div>
        </div>

        <!-- Contact Information Section -->
        <div class="mb-4">
            <h5 class="section-title"><i class="fas fa-address-card me-2"></i>Contact Information</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="phone" class="form-label">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text">+255</span>
                        <input type="tel" class="form-control" id="phone" name="phone" placeholder="712345678" pattern="[0-9]{9}" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="date" class="form-label">Date of Birth</label>
                    <input type="date" class="form-control" id="date" name="date" required>
                </div>
                <div class="col-md-4">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="example@email.com" required>
                </div>
            </div>
        </div>

        <!-- Additional Information Section -->
        <div class="mb-4">
            <h5 class="section-title"><i class="fas fa-info-circle me-2"></i>Additional Information</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Gender</label>
                    <div class="d-flex gap-4">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="gender" id="male" value="Male" required>
                            <label class="form-check-label" for="male"><i class="fas fa-male me-1"></i>Male</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="gender" id="female" value="Female">
                            <label class="form-check-label" for="female"><i class="fas fa-female me-1"></i>Female</label>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <label for="region" class="form-label">Region</label>
                    <select name="region" id="region" class="form-select" required>
                        <option value="">Select your region</option>
                        <option value="Dar es Salaam">Dar es Salaam</option>
                        <option value="Arusha">Arusha</option>
                        <option value="Dodoma">Dodoma</option>
                        <option value="Mbeya">Mbeya</option>
                        <option value="Mwanza">Mwanza</option>
                        <option value="Songwe">Songwe</option>
                        <option value="Geita">Geita</option>
                        <option value="Iringa">Iringa</option>
                        <option value="Kagera">Kagera</option>
                        <option value="Katavi">Katavi</option>
                        <option value="Kigoma">Kigoma</option>
                        <option value="Kilimanjaro">Kilimanjaro</option>
                        <option value="Lindi">Lindi</option>
                        <option value="Manyara">Manyara</option>
                        <option value="Mara">Mara</option>
                        <option value="Morogoro">Morogoro</option>
                        <option value="Mtwara">Mtwara</option>
                        <option value="Mwanza">Mwanza</option>
                        <option value="Njombe">Njombe</option>
                        <option value="Pwani">Pwani</option>
                        <option value="Rukwa">Rukwa</option>
                        <option value="Ruvuma">Ruvuma</option>
                        <option value="Shinyanga">Shinyanga</option>
                        <option value="Simiyu">Simiyu</option>
                        <option value="Singida">Singida</option>
                        <option value="Tanga">Tanga</option>
                        <option value="Tabora">Tabora</option>
                        <option value="MJINI MAGHARIBI">MJINI MAGHARIBI</option>
                        <option value="KUSINI UNGUJA">KUSINI UNGUJA</option>
                        <option value="KASKAZINI UNGUJA">KASKAZINI UNGUJA</option>
                        <option value="KASKAZINI PEMBA">KASKAZINI PEMBA</option>
                        <option value="KUSINI PEMBA">KUSINI PEMBA</option>
                        <!-- Add other regions here -->
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="district" class="form-label">District</label>
                    <select name="district" id="district" class="form-select" required>
                        <option value="">--Select District--</option>
                    </select>
                </div>
            </div>

            <!-- Row 4: Street Address -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="street" class="form-label">Street Address</label>
                    <input type="text" class="form-control" id="street" name="street" placeholder="Enter your street address" required>
                </div>
            </div>

            <script>
                // Define regions and districts
                const regionDistricts = {
                    "Dar es Salaam": ["Ilala", "Temeke", "Kinondoni", "Ubungo", "Kigamboni"],
            "Arusha": ["Arusha City", "Meru", "Karatu", "Monduli", "Longido"],
            "Dodoma": ["Dodoma Urban", "Kondoa", "Bahi", "Chamwino", "Kongwa"],
            "Mbeya": ["Mbeya Urban", "Chunya", "Kyela", "Mbarali", "Rungwe"],
            "Mwanza": ["Nyamagana", "Ilemela", "Sengerema", "Misungwi", "Ukerewe"],
            "Songwe": ["Tunduma", "Momba", "Mbozi", "Songwe", "Ileje"],
            "Geita": ["Geita", "Bukombe", "Chato", "Mbogwe", "Nyang'hwale", "Simiyu"],
            "Iringa": ["Iringa", "Mafinga", "Kilolo", "Mufindi", "Wanging'ombe"],
            "Kagera": ["Bukoba", "Muleba", "Ngara", "Karagwe", "missenyi","Biharamulo","Kyerwa","rubya"],
            "Katavi": ["Mpanda", "Mlele", "Tanganyika", "Kalambo", "Nsimbo"],
            "Kigoma": ["Kigoma", "Uvinza", "Kasulu", "Buhingwe", "Kibondo","Tanganyika","Kakonko","Nyundo"],
            "Kilimanjaro": ["Hai", "Moshi", "Rombo", "Same", "Siha","Maweni"],
            "Lindi": ["Lindi", "Liwale", "Nachingwea", "Ruangwa", "Kilwa","Mtwara"],
            "Manyara": ["Arusha", "Babati", "Hanang'", "Kiteto", "Mbulu","Simanjiro"],
            "Mara": ["Musoma", "Bunda", "Serengeti", "Tarime", "Rorya"],
            "Morogoro": ["Morogoro", "Kilosa", "Mvomero", "Ulanga", "Gairo","Kilombero","Mahenge"],
            "Mtwara": ["Mtwara", "Nanyumbu", "Masasi", "Newala", "Tandahimba","Mlimba"],
            "Mwanza": ["Mwanza", "Ilemela", "Ukerewe", "Misungwi", "Magu","Kwimba","Sengerema"],
            "Pwani": ["Kibiti", "Mkuranga", "Kisarawe", "Rufiji", "Bagamoyo","Mafia","Coast"],
            "Rukwa": ["Sumbawanga", "Kalambo", "Nkasi", "Tanganyika"],
            "Ruvuma": ["Songea", "Mbinga", "Nyasa", "Namtumbo","Tunduru","Magu","Ruvuma"],
            "Shinyanga": ["Shinyanga", "Kishapu", "Kahama", "Msalala","Ushetu","Nyang'hwale"],
            "Simiyu": ["Simiyu", "Busega", "Maswa", "Meatu","Itilima","Bariadi"],
            "Singida": ["Singida", "Ikungi", "Manyoni", "Mkalama","Iramba","Chamwino"],
            "Tanga": ["Tanga", "Korogwe", "Muheza", "Lushoto","Handeni","Pangani","Kilindi","Mkinga"],
            "Tabora": ["Sikonge", "Tabora Mjini", "Urambo", "Igunga","Kaliua","Nzega Mjini","Nzega Vijijini","Uyui"],
            "MJINI MAGHARIBI": ["MAGHARIBI UNGUJA", "MELI NNE", "MJINI UNGUJA"],
            "KUSINI UNGUJA": ["WILAYA YA KATI"],
            "KASKAZINI UNGUJA": ["KASKAZINI B"],
            "KASKAZINI PEMBA": ["Wete"],
            "KUSINI PEMBA": ["Mtwara","Tunduru"]
                    // Add other regions and their districts here
                };

                const districtSelect = document.getElementById("district");
                const regionSelect = document.getElementById("region");

                regionSelect.addEventListener("change", function() {
                    districtSelect.innerHTML = "<option value=''>--Select District--</option>";

                    const selectedRegion = regionSelect.value;
                    if (selectedRegion && regionDistricts[selectedRegion]) {
                        regionDistricts[selectedRegion].forEach(function (district) {
                            const option = document.createElement('option');
                            option.value = district;
                            option.textContent = district;
                            districtSelect.appendChild(option);
                        });
                    }
                });
            </script>

            <div class="button-container">
                <a href="loan_application_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button type="submit" name="btn" class="submit-btn">
                    <i class="fas fa-save me-2"></i> NEXT>>>
                </button>
            </div>
        </form>
    </div>
</div>
    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 15px; overflow: hidden; box-shadow: 0 15px 30px rgba(0,0,139,0.2);">
                <div class="modal-header" style="background: linear-gradient(135deg, #000080, #0000CD); border: none; padding: 20px;">
                    <h5 class="modal-title text-white fw-bold" id="successModalLabel" style="font-size: 1.3rem;"><i class="fas fa-check-circle me-2"></i>Registration Complete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-5">
                    <div class="success-animation">
                        <div class="checkmark-circle">
                            <i class="fas fa-check-circle text-success" style="font-size: 5rem; animation: scale-up 0.5s ease-in-out;"></i>
                        </div>
                    </div>
                    <h4 class="mt-4 fw-bold" style="color: #000080;">Congratulations!</h4>
                    <p class="my-3" style="font-size: 1.1rem;">Your personal information has been successfully saved.</p>
                    <p class="mb-0 text-muted">Please click the button below to continue with document uploads.</p>
                </div>
                <div class="modal-footer d-flex justify-content-center border-0 pb-4">
                    <button type="button" class="btn btn-primary px-5 py-2 fw-bold" 
                            style="background: #000080; border: none; border-radius: 8px; font-size: 1.1rem; box-shadow: 0 4px 15px rgba(0,0,139,0.2); transition: all 0.3s ease;"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(0,0,139,0.3)';"
                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(0,0,139,0.2)';"
                            onclick="window.location.href='clients_upload.php';">
                        <i class="fas fa-arrow-right me-2"></i>Continue to Documents
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    @keyframes scale-up {
        0% { transform: scale(0); opacity: 0; }
        60% { transform: scale(1.2); }
        100% { transform: scale(1); opacity: 1; }
    }
    
    .success-animation {
        margin: 0 auto;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    
    .checkmark-circle {
        animation: scale-up 0.5s cubic-bezier(0.19, 1, 0.22, 1) 0s forwards;
    }
    </style>

    <!-- Bootstrap & jQuery Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showSuccessModal() {
            const successModal = new bootstrap.Modal(document.getElementById('successModal'));
            successModal.show();
        }
    </script>
</body>
</html>
