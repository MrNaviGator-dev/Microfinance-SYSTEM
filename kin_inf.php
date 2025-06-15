<?php

session_start();
if (empty($_SESSION['worker'])) {
	header("location:home_loan_dashboard.php");
}


require_once("connect.php");
$message = ""; // Kwa ujumbe wa makosa

if (isset($_POST["btn4"])) {

    $kin1_first_name = $_POST['kin1_first_name'];
    $kin1_last_name = $_POST['kin1_last_name'];
    $kin1_relationship = $_POST['kin1_relationship'];
    $kin1_phone_number = $_POST['kin1_phone_number'];
    $kin1_region = $_POST['kin1_region'];
    $kin1_district = isset($_POST['kin1_district']) ? $_POST['kin1_district'] : '';
    $kin1_street = $_POST['kin1_street'];

    if (empty($kin1_first_name) || empty($kin1_last_name) || empty($kin1_relationship) || empty($kin1_phone_number)
        || empty($kin1_region) || empty($kin1_district) || empty($kin1_street)) {

        $message = "Please fill the blanks"; // Ujumbe wa makosa
    } else {
        $insert = "INSERT INTO guarantor(kin1_first_name, kin1_last_name, kin1_relationship, 
        kin1_phone_number, kin1_region, kin1_district, kin1_street) 
        VALUES('$kin1_first_name', '$kin1_last_name', '$kin1_relationship', '$kin1_phone_number',
        '$kin1_region', '$kin1_district', '$kin1_street')";

        $sql = mysqli_query($conn, $insert);

        if($sql) {
            $message = "<div class='success-message'>Successfully submitted. Please provide customer's collaterals in the next section.</div>";
        } else {
            $message = "<div class='error-message'>Error, please check!</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guarantor Information</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #000080;
            --primary-light: rgba(0, 0, 139, 0.1);
            --text-dark: #2c3e50;
            --text-light: #6c757d;
            --success: #28a745;
            --border-color: #e1e5ea;
        }

        body {
            background: linear-gradient(135deg, #f6f9fc 0%, #ecf3f9 100%);
            color: var(--text-dark);
            font-family: 'Times New Roman', Times, serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 0;
        }

        .container {
            max-width: 1000px;
            margin-top: 2rem;
            margin-bottom: 2rem;
        }

        .card {
            width: 95%;
            max-width: 900px;
            padding: 40px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 139, 0.1);
            margin: 0 auto;
            position: relative;
        }

        .card-header {
            background: none;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }

        .card-title {
            background: var(--primary-color);
            color: white;
            padding: 15px 25px;
            border-radius: 12px;
            text-align: center;
            font-family: 'Times New Roman', Times, serif;
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 139, 0.2);
        }

        .form-label {
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 0.5rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-control {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .required::after {
            content: '*';
            color: var(--danger-color);
            margin-left: 4px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            border-radius: 12px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 139, 0.2);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
        }

        .alert {
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background-color: #ecfdf5;
            border-color: #a7f3d0;
            color: var(--success-color);
        }

        .alert-danger {
            background-color: #fef2f2;
            border-color: #fecaca;
            color: var(--danger-color);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .row {
            margin-bottom: 1rem;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
        }
        .btn-submit:hover {
            background-color: #0056b3;
            transform: scale(1.05);
        }
        h2 {
            text-align: center;
            color: white;
            background-color: #007bff;
            padding: 5px;
            border-radius: 5px;
            font-family: 'Times New Roman', Times, serif;
            font-weight: 700;
            margin-bottom: 25px;
        }
        h4 {
            color: #333;
            margin-top: 30px;
            margin-bottom: 20px;
            font-family: 'Times New Roman', Times, serif;
            font-weight: 700;
        }
        /* Success message */
        .success-message {
            font-style: italic;
            color: #155724;
            padding: 10px;
            margin-top: 10px;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
        }
        /* Error message */
        .error-message {
            color: red;
            font-weight: bold;
            margin-top: 10px;
            text-align: center;
        }
        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
        }
        select:focus, input[type="text"]:focus, input[type="number"]:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
        }
        /* Back Button Positioning */
        .back-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #007bff;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .back-btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>


<div class="container py-4">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Guarantor Information</h2>
            <p class="text-secondary mb-0">Please fill in the guarantor's details carefully</p>
        </div>

        <?php if ($message): ?>
            <?php if (strpos($message, 'success') !== false): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $message; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <form id="nextKinForm" action="" method="POST" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="kin1FirstName" class="form-label required">First Name</label>
                    <input type="text" class="form-control" id="kin1FirstName" name="kin1_first_name" placeholder="Enter guarantor's first name" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="kin1LastName" class="form-label required">Last Name</label>
                    <input type="text" class="form-control" id="kin1LastName" name="kin1_last_name" placeholder="Enter guarantor's last name" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="kin1Relationship" class="form-label required">Relationship</label>
                    <select class="form-control" name="kin1_relationship" id="kin1Relationship" required>
                        <option value="">---Select Relationship---</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Brother">Brother</option>
                        <option value="Sister">Sister</option>
                        <option value="Uncle">Uncle</option>
                        <option value="Aunt">Aunt</option>
                        <option value="Wife">Wife</option>
                        <option value="Neighbour">Neighbour</option>
                        <option value="Community leader">Community leader</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="kin1PhoneNumber" class="form-label required">Phone Number</label>
                    <input type="number" class="form-control" id="kin1PhoneNumber" name="kin1_phone_number" placeholder="e.g +255628847642" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="kin1Region" class="form-label required">Region</label>
                    <select class="form-control" id="kin1Region" name="kin1_region" required>
                        <option value="">---Select guarantor's region---</option>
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
                <div class="col-md-6 mb-3">
                    <label for="kin1District" class="form-label required">District</label>
                    <select class="form-control" id="kin1District" name="kin1_district" required>
                        <option value="">---Select guarantor's District---</option>
                    </select>
                </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="kin1Street" class="form-label required">Street</label>
                <input type="text" class="form-control" id="kin1Street" name="kin1_street" placeholder="Enter guarantor's street of residence" required>
            </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mt-4">
            <a href="main_dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
            <button type="submit" class="btn btn-primary" name="btn4">
                <i class="fas fa-save me-2"></i>Submit Information
            </button>
        </div>
    </form>
</div>

<script>
    const districts = {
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

    const regionSelect = document.getElementById('kin1Region');
    const districtSelect = document.getElementById('kin1District');

    regionSelect.addEventListener('change', function() {
        const selectedRegion = regionSelect.value;
        const selectedDistricts = districts[selectedRegion] || [];
        districtSelect.innerHTML = "<option value=''>---Select District---</option>";

        selectedDistricts.forEach(district => {
            const option = document.createElement('option');
            option.value = district;
            option.textContent = district;
            districtSelect.appendChild(option);
        });
    });
</script>
</body>
</html>
