<?php

session_start();
if (empty($_SESSION['Admin'])) {
	header("location:../home_loan_dashboard.php");
}


require_once("connect.php");

if (isset($_POST["submit"])) {
    $first = $_POST['first'];
    $last = $_POST['last'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $gender = $_POST['gender'];
    $position = $_POST['position'];
    $region = $_POST['region'];
    $district = $_POST['district'];
    $street = $_POST['street'];
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    
    // Check if email already exists in the database
    $email_check_query = "SELECT * FROM admin WHERE email='$email' LIMIT 1";
    $result = mysqli_query($conn, $email_check_query);
    $user = mysqli_fetch_assoc($result);

    if ($user) { // If the email is found in the database
        $_SESSION['error'] = "Email already registered!";
    } else {
        // Password and Confirm Password match validation
        if ($password !== $cpassword) {
            $_SESSION['error'] = "Passwords do not match!";
        } else {
            // Password validation: uppercase, lowercase, special character, number
            if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/", $password)) {
                $_SESSION['error'] = "Password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number, and one special character.";
            } else {
                // Password Hashing
                $harsh_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert into database
                $insert = "INSERT INTO admin(fname, lname, phoneNumber, email, gender, position, region, district, street, password) 
                           VALUES('$first','$last','$phone','$email','$gender','$position','$region','$district','$street','$harsh_password')";

                 $team="INSERT INTO team_members(fname,lname,email,password,utype) VALUES ('$first','$last','$email','$harsh_password','Admin')";

                 $query=mysqli_query($conn,$team);
                
                $sql = mysqli_query($conn, $insert);
                if ($sql) {
                    $_SESSION['success'] = "Registration successful!";
                } else {
                    $_SESSION['error'] = "Registration failed. Please try again.";
                }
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
    <title>Registration Form</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #2ec4b6;
            --error-color: #e63946;
            --text-color: #2b2d42;
            --bg-color: #f8f9fa;
            --input-bg: #ffffff;
            --border-color: #e9ecef;
        }

        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-color);
            font-family: 'Inter', sans-serif;
            padding: 20px;
            margin: 0;
        }

        .form-container {
            max-width: 800px;
            width: 100%;
            background-color: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            background-color: var(--input-bg);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-control:hover, .form-select:hover {
            border-color: var(--primary-color);
            transform: translateY(-1px);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }

        .btn-blue {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: auto;
            min-width: 200px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-blue:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(67, 97, 238, 0.2);
        }

        .btn-blue:active {
            transform: translateY(0);
        }

        .error-message, .success-message {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .error-message {
            background-color: rgba(230, 57, 70, 0.1);
            color: var(--error-color);
            border: 1px solid var(--error-color);
        }

        .success-message {
            background-color: rgba(46, 196, 182, 0.1);
            color: var(--success-color);
            border: 1px solid var(--success-color);
        }

        h2 {
            color: var(--primary-color);
            font-weight: 700;
            text-align: center;
            margin-bottom: 2rem;
            font-size: 2rem;
            position: relative;
            padding-bottom: 1rem;
        }

        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border-radius: 2px;
        }

        .form-check-input {
            width: 1.2em;
            height: 1.2em;
            margin-top: 0.2em;
            cursor: pointer;
            border: 2px solid var(--border-color);
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .form-check-label {
            cursor: pointer;
            user-select: none;
        }

        .back-btn {
            background-color: white;
            color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--primary-color);
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 200px;
            justify-content: center;
        }

        .back-btn:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.2);
        }

        @media (max-width: 768px) {
            .form-container {
                padding: 1.5rem;
            }

            .d-flex.justify-content-between {
                flex-direction: column;
            }

            .back-btn, .btn-blue {
                width: 100%;
            }
        }
    </style>
</head>
<body>


    <div class="form-container">
        <h2 class="mb-4">Admin Registration</h2>

        <?php
        if (isset($_SESSION['error'])) { 
            echo "<div class='error-message'><i class='fas fa-exclamation-circle'></i>" . $_SESSION['error'] . "</div>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) { 
            echo "<div class='success-message'><i class='fas fa-check-circle'></i>" . $_SESSION['success'] . "</div>";
            unset($_SESSION['success']);
        }
        ?>

        <form action="" method="post" id="registrationForm">
            <!-- Form fields here... -->
           
            <!-- Row 1 -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="firstname" class="form-label">First Name</label>
                    <input type="text" id="firstname" class="form-control" name="first" placeholder="fill admin's First Name" required>
                </div>
                <div class="col-md-4">
                    <label for="lastname" class="form-label">Last Name</label>
                    <input type="text" id="lastname" class="form-control" name="last" placeholder="Fill admin's Last Name" required>
                </div>
                <div class="col-md-4">
                    <label for="phonenumber" class="form-label">Phone Number</label>
                    <input type="tel" id="phonenumber" class="form-control" name="phone" placeholder="e.g +255714273546" required>
                </div>
            </div>
            <!-- Row 2 -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" class="form-control" name="email" placeholder="Fill admin's Email address" required>
                </div>
                <div class="col-md-4">
                    <label for="gender" class="form-label">Gender</label>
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
                    <label for="position" class="form-label">Position</label>
                    <select name="position" id="position" class="form-control" placeholder="admin's position e.g secretary" required>
                    <option value="">--select admin's position--</option>
                    <option value="manager">manager</option>
                    <option value="chairman">chairman</option>
                    <option value="chairwoman">chairwoman</option>
                    <option value="secretary">secretary</option>
                    <option value="agent">agent</option>
                    <option value="other">other</option>
                    </select>
                </div>
            </div>
            <!-- Row 3 -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="region" class="form-label">Region</label>
                    <select name="region" id="region" class="form-select" required>
                    <option value="">--Region of residence--</option>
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
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="district" class="form-label">District</label>
                    <select name="district" id="district" class="form-select" required>
                        <option value="">--District of residence--</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="street" class="form-label">Street</label>
                    <input type="text" id="street" class="form-control" name="street" placeholder="Fill Street of residence" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" class="form-control" name="password" placeholder="Enter a strong password" required>
                </div>
                <div class="col-md-4">
                    <label for="confirmPassword" class="form-label">Confirm Password</label>
                    <input type="password" id="confirmPassword" class="form-control" name="cpassword" placeholder="Confirm Password" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4 gap-3">
                <a href="admin_home_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button type="submit" class="btn-blue" name="submit">
                    <i class="fas fa-user-plus"></i> Register Admin
                </button>
            </div>

<div class="text-center mt-4">
    <div class="text-muted mb-2">
        <small><i class="fas fa-shield-alt"></i> All information will be securely stored</small>
    </div>
    <div class="text-muted">
        <small><i class="fas fa-info-circle"></i> All fields are required</small>
    </div>
</div>

            
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Data for regions and districts
        const regions = {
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
            "KUSINI PEMBA": ["CHAKECHAKE"],
        };

        // Elements
        const regionSelect = document.getElementById('region');
        const districtSelect = document.getElementById('district');

        // Populate districts based on region selection
        regionSelect.addEventListener('change', () => {
            const selectedRegion = regionSelect.value;
            districtSelect.innerHTML = '<option value="">Select District</option>'; // Clear previous districts
            
            if (selectedRegion && regions[selectedRegion]) {
                regions[selectedRegion].forEach(district => {
                    const option = document.createElement('option');
                    option.value = district.toLowerCase();
                    option.textContent = district;
                    districtSelect.appendChild(option);
                });
            }
        });
    </script>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('registrationForm').addEventListener('submit', function(event) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            // Password and Confirm Password match check
            if (password !== confirmPassword) {
                event.preventDefault();
                alert('Passwords do not match!');
                return;
            }

            // Password strength check (Uppercase, Lowercase, Number, Special character)
            const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
            if (!passwordRegex.test(password)) {
                event.preventDefault();
                alert('Password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number, and one special character.');
                return;
            }
        });
    </script>
</body>
</html>
