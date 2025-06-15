<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

require_once("connect.php");

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if(isset($_POST["btn"])) {
    // Sanitize input data
    $first = mysqli_real_escape_string($conn, trim($_POST['first']));
    $middle = mysqli_real_escape_string($conn, trim($_POST['middle']));
    $last = mysqli_real_escape_string($conn, trim($_POST['last']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $date = mysqli_real_escape_string($conn, trim($_POST['date']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $gender = mysqli_real_escape_string($conn, trim($_POST['gender']));
    $region = mysqli_real_escape_string($conn, trim($_POST['region']));
    $district = mysqli_real_escape_string($conn, trim($_POST['district']));
    $position = mysqli_real_escape_string($conn, trim($_POST['position']));
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];

    $error = false;
    $errorMessage = "";

    // Check if email already exists
    $checkEmailQuery = "SELECT * FROM staffs WHERE email = ?";
    $stmt = mysqli_prepare($conn, $checkEmailQuery);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $checkEmailResult = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($checkEmailResult) > 0) {
        $error = true;
        $errorMessage = "Email already exists. Please register a unique email address.";
    }
    // Check if passwords match
    else if ($password !== $cpassword) {
        $error = true;
        $errorMessage = "Password and Confirm Password do not match.";
    }
    // Validate strong password
    else if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
        $error = true;
        $errorMessage = "Password must be at least 8 characters long, contain at least one uppercase letter, one lowercase letter, one number, and one special character.";
    }

    if (!$error) {
        // Start transaction
        mysqli_begin_transaction($conn);
        try {
            // Hash the password
            $hashPassword = password_hash($password, PASSWORD_DEFAULT);

            // Prepare and execute staff insert
            $insertStaff = "INSERT INTO staffs (fname, mname, lname, phoneNumber, DOB, email, gender, region, district, position, password) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtStaff = mysqli_prepare($conn, $insertStaff);
            mysqli_stmt_bind_param($stmtStaff, "sssssssssss", 
                $first, $middle, $last, $phone, $date, $email, 
                $gender, $region, $district, $position, $hashPassword
            );
            $resultStaff = mysqli_stmt_execute($stmtStaff);

            // Prepare and execute team member insert
            $insertTeam = "INSERT INTO team_members (fname, lname, email, password, utype) 
                           VALUES (?, ?, ?, ?, 'worker')";
            $stmtTeam = mysqli_prepare($conn, $insertTeam);
            mysqli_stmt_bind_param($stmtTeam, "ssss", 
                $first, $last, $email, $hashPassword
            );
            $resultTeam = mysqli_stmt_execute($stmtTeam);

            if ($resultStaff && $resultTeam) {
                mysqli_commit($conn);
                $message = "Staff member registered successfully!!!";
            } else {
                throw new Exception("Failed to insert records");
            }

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errorMessage = "Error occurred: " . $e->getMessage() . ". Please try again.";
        }
    }

    if ($errorMessage) {
        echo "<script>alert('" . addslashes($errorMessage) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Registration | Loan Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4caf50;
            --error-color: #f44336;
            --text-color: #333;
            --light-bg: #f8f9fa;
        }

        body {
            background: linear-gradient(135deg, #f6f9fc 0%, #ecf3f9 100%);
            font-family: 'Times New Roman', Times, serif;
            color: var(--text-color);
            min-height: 100vh;
        }

        .form-container {
            margin: 2rem auto;
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            max-width: 1000px;
            position: relative;
            border: 1px solid rgba(67, 97, 238, 0.1);
        }

        .form-title {
            font-size: 1.8rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 2rem;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-title i {
            font-size: 2rem;
        }

        .form-control {
            border: 2px solid #e0e0e0;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            background-color: #f8f9fa;
        }

        .form-control:hover {
            background-color: white;
            border-color: var(--primary-color);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(67, 97, 238, 0.1);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .input-group-text {
            background-color: #f8f9fa;
            border: 2px solid #e0e0e0;
            color: var(--primary-color);
            border-radius: 10px 0 0 10px;
            border-right: none;
            padding: 0.75rem 1rem;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }

        .input-group:focus-within .input-group-text {
            border-color: var(--primary-color);
            background-color: white;
        }

        .form-label {
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #4a5568;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            background-color: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-select:hover {
            background-color: white;
            border-color: var(--primary-color);
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(67, 97, 238, 0.1);
        }

        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .btn-custom {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            min-width: 200px;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(67, 97, 238, 0.2);
        }

        .back-btn {
            background-color: white;
            color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--primary-color);
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            margin-top: 1rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .back-btn:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .success-message {
            font-style: italic;
            color: #155724;
            padding: 15px;
            margin-top: 20px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 10px;
            text-align: center;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-check-input {
            width: 1.2em;
            height: 1.2em;
            margin-top: 0.2em;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .form-check-input:hover {
            transform: scale(1.1);
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .row {
            margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
            .form-container {
                margin: 1rem;
                padding: 1.5rem;
            }

            .btn-custom {
                width: 100%;
            }
        }
        /* Success message styling */
    .success-message {
        font-style: italic;
        color: #155724;
        padding: 15px;
        margin-top: 20px;
        margin-bottom: 30px;
        text-align: center;
        font-size: 16px;
        font-weight: bold;
        font-family: 'Times New Roman', Times, serif;
    }
    </style>
</head>
<body>


<div class="container">
    <div class="form-container">
 

        <h2 class="form-title"><i class="fas fa-user-plus"></i> Add New Staff Member</h2>
        

                <!-- Display success message after form submission -->
<?php if (isset($message)) { ?>
    <div class="success-message">
        <?php echo $message; ?>
    </div>
<?php } ?>
       
        
        <form action="" method="post" id="registrationForm">
            <!-- Form Fields for Staff Information -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="first" class="form-label">First Name</label>
                    <input type="text" class="form-control" id="first" name="first" placeholder="Staff's first name" required>
                </div>
                <div class="col-md-4">
                    <label for="middle" class="form-label">Middle Name</label>
                    <input type="text" class="form-control" id="middle" name="middle" placeholder="Staff's middle name" required>
                </div>
                <div class="col-md-4">
                    <label for="last" class="form-label">Last Name</label>
                    <input type="text" class="form-control" id="last" name="last" placeholder="Staff's last name" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="phone" class="form-label">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                        <input type="tel" class="form-control" id="phone" name="phone" placeholder="e.g 255716294829" pattern="^255[0-9]{9}$" title="Please enter a valid phone number starting with 255 followed by 9 digits" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="date" class="form-label">Date of Birth</label>
                    <input type="date" class="form-control" id="date" name="date" required>
                </div>
                <div class="col-md-4">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" placeholder="Staff's email address" required>
                    </div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Gender</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="gender" id="male" value="Male" required>
                        <label class="form-check-label" for="male">Male</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="gender" id="female" value="Female">
                        <label class="form-check-label" for="female">Female</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="region" class="form-label">Region</label>
                    <select name="region" id="region" class="form-select" required>
                        <option value="">--Region of residence--</option>
                        <!-- Options for Regions will be here -->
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
                        <option value="">--District of residence--</option>
                    </select>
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

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="position" class="form-label">Position</label>
                    <select name="position" id="position" class="form-select" required>
                        <option value="">--Select Position--</option>
                        <option value="Branch Manager">Branch Manager</option>
                        <option value="Operations Manager">Operations Manager</option>
                        <option value="Loan Officer">Loan Officer</option>
                        <option value="Customer Service Representative">Customer Service Representative</option>
                        <option value="Financial Advisor">Financial Advisor</option>
                        <option value="Credit Analyst">Credit Analyst</option>
                        <option value="Collections Officer">Collections Officer</option>
                        <option value="Administrative Assistant">Administrative Assistant</option>
                        <option value="Risk Manager">Risk Manager</option>
                        <option value="Compliance Officer">Compliance Officer</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" name="password" id="password" placeholder="Enter password" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="cpassword" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" name="cpassword" id="confirmPassword" placeholder="Confirm password" required>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4">
                <a href="admin_home_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button type="submit" name="btn" class="btn-custom">
                    <i class="fas fa-user-plus me-2"></i> Register Staff Member
                </button>
            </div>

            <div class="text-center mt-4">
                <div class="text-muted mb-2">
                    <small><i class="fas fa-shield-alt"></i> All information will be securely stored</small>
                </div>
                <div class="text-muted">
                    <small><i class="fas fa-info-circle"></i> All Fields are required</small>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
