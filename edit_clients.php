<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "2025";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if ID is provided in the URL
if (isset($_GET['id'])) {
    $client_id = $_GET['id'];

    // Fetch the client data from the database
    $sql = "SELECT * FROM clients1 c1 JOIN clients2 c2 ON c1.id = c2.id WHERE c1.id = '$client_id'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
    } else {
        echo "Client not found!";
        exit;
    }
} else {
    echo "Invalid request!";
    exit;
}

// Handle form submission for editing data
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and sanitize form data
    $fname = $_POST['fname'];
    $mname = $_POST['mname'];
    $surname = $_POST['surname'];
    $phoneNumber = $_POST['phoneNumber'];
    $email = $_POST['email'];
    $dob = $_POST['DOB'];
    $gender = $_POST['gender'];
    $region = $_POST['region'];
    $district = $_POST['district'];
    $street = $_POST['street'];
    $occupation = $_POST['occupation'];
    $address = $_POST['address'];
    $id_type = $_POST['id_type'];
    $id_number = $_POST['id_number'];

    // Handle the file uploads for passport photo and ID attachment
    $passport_photo = $_FILES['passport_photo'];
    $id_attachment = $_FILES['id_attachment'];

    // Validate and move the passport photo (image)
    if ($passport_photo['error'] == 0) {
        $photo_ext = pathinfo($passport_photo['name'], PATHINFO_EXTENSION);
        $allowed_photo_ext = ['jpg', 'jpeg', 'png'];
        if (in_array($photo_ext, $allowed_photo_ext)) {
            $passport_photo_path = 'uploads/' . time() . '_passport.' . $photo_ext;
            move_uploaded_file($passport_photo['tmp_name'], $passport_photo_path);
        } else {
            echo "Invalid passport photo format.";
            exit;
        }
    }

    // Validate and move the ID attachment (PDF)
    if ($id_attachment['error'] == 0) {
        $attachment_ext = pathinfo($id_attachment['name'], PATHINFO_EXTENSION);
        if ($attachment_ext == 'pdf') {
            $id_attachment_path = 'uploads/' . time() . '_id.' . $attachment_ext;
            move_uploaded_file($id_attachment['tmp_name'], $id_attachment_path);
        } else {
            echo "Only PDF files are allowed for ID attachment.";
            exit;
        }
    }

    // Update the client record in the database with the file paths
    $update_sql = "UPDATE clients1 c1 
                   JOIN clients2 c2 ON c1.id = c2.id
                   SET c1.fname = '$fname', c1.mname = '$mname', c1.surname = '$surname', 
                       c1.phoneNumber = '$phoneNumber', c1.email = '$email', c1.DOB = '$dob', 
                       c1.gender = '$gender', c1.region = '$region', c1.district = '$district', 
                       c1.street = '$street', c2.occupation = '$occupation', c2.address = '$address', 
                       c2.id_type = '$id_type', c2.id_number = '$id_number',
                       c2.passport_photo = '$passport_photo_path', c2.id_attachment = '$id_attachment_path'
                   WHERE c1.id = '$client_id'";

    if ($conn->query($update_sql) === TRUE) {
        header("location: view.php");
    } else {
        echo "Error updating record: " . $conn->error;
    }
}

?>

<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Client</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #003366;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-top: 50px;
        }
        h3 {
            text-align: center;
            font-size: 2rem;
            color: #003366;
            font-weight: bold;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .file-upload input[type="file"] {
            padding: 10px;
            background-color: #f8f9fa;
            border: 1px solid #ced4da;
            border-radius: 4px;
            width: 100%;
        }
        .no-attachment {
            color: #6c757d;
            font-size: 14px;
            margin-top: 10px;
        }

        /* Layout for Form */
        .form-row {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        /* Adjustments for input fields */
        .form-row .col-md-4 {
            margin-bottom: 15px;
        }

        /* File upload section to be on the right */
        .form-row .col-md-4.file-attachment-right {
            flex: 1;
            max-width: 300px;
        }

        /* File upload section to be on the left */
        .form-row .col-md-4.file-attachment-left {
            flex: 1;
            max-width: 300px;
        }

        /* Style for Submit Button Container */
        .submit-btn-container {
            display: flex;
            justify-content: center; /* Centers button horizontally */
            align-items: center; /* Centers button vertically */
            margin-top: 30px;
        }

        /* Style for the Update button */
        .submit-btn-container button {
            background-color: #e74c3c; /* Red color */
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 1.2rem;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .submit-btn-container button:hover {
            background-color: #c0392b; /* Darker red on hover */
        }
        .submit-btn-container button:focus {
            outline: none;
            box-shadow: 0 0 10px rgba(231, 76, 60, 0.6); /* Light red glow effect when focused */
        }
        .submit-btn-container button:active {
            background-color: #c0392b; /* Darker red when clicked */
            box-shadow: none;
        }

        /* Dark Blue color for label text */
        label {
            color: #003366; /* Dark blue */
        }
    </style>
</head>
<body>
    <div class="container">
        <h3>Edit Client: <?php echo $row['fname'] . " " . $row['mname'] . " " . $row['surname']; ?></h3>
        <form action="edit_clients.php?id=<?php echo $client_id; ?>" method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="fname">First Name</label>
                        <input type="text" class="form-control" id="fname" name="fname" value="<?php echo $row['fname']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="mname">Middle Name</label>
                        <input type="text" class="form-control" id="mname" name="mname" value="<?php echo $row['mname']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="surname">Surname</label>
                        <input type="text" class="form-control" id="surname" name="surname" value="<?php echo $row['surname']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="text" class="form-control" id="phoneNumber" name="phoneNumber" value="<?php echo $row['phoneNumber']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo $row['email']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="passport_photo">Passport Photo (Image)</label>
                        <input type="file" class="form-control" id="passport_photo" name="passport_photo" accept="image/*">
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-group">
                        <label for="DOB">Date of Birth</label>
                        <input type="date" class="form-control" id="DOB" name="DOB" value="<?php echo $row['DOB']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select class="form-control" id="gender" name="gender" required>
                            <option value="Male" <?php echo ($row['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($row['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="region">Region</label>
                        <input type="text" class="form-control" id="region" name="region" value="<?php echo $row['region']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="district">District</label>
                        <input type="text" class="form-control" id="district" name="district" value="<?php echo $row['district']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="street">Street</label>
                        <input type="text" class="form-control" id="street" name="street" value="<?php echo $row['street']; ?>" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-group">
                        <label for="occupation">Occupation</label>
                        <input type="text" class="form-control" id="occupation" name="occupation" value="<?php echo $row['occupation']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea class="form-control" id="address" name="address" required><?php echo $row['address']; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="id_type">ID Type</label>
                        <input type="text" class="form-control" id="id_type" name="id_type" value="<?php echo $row['id_type']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="id_number">ID Number</label>
                        <input type="text" class="form-control" id="id_number" name="id_number" value="<?php echo $row['id_number']; ?>" required>
                    </div>

                    <!-- Add ID Attachment Below Street -->
                    <div class="form-group">
                        <label for="id_attachment">ID Attachment (PDF)</label>
                        <input type="file" class="form-control" id="id_attachment" name="id_attachment" accept=".pdf">
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="submit-btn-container">
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Close the connection
$conn->close();
?>
