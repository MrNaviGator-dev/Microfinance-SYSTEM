<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

// Connection
$conn = new mysqli("localhost", "root", "", "2025");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get current mission
$missionText = "";
$getMission = $conn->query("SELECT * FROM about_us_mission LIMIT 1");
if ($getMission->num_rows > 0) {
    $missionText = $getMission->fetch_assoc()['mission'];
}

// Handle mission update
if (isset($_POST['save_mission'])) {
    $mission = $conn->real_escape_string($_POST['mission']);
    $conn->query("UPDATE about_us_mission SET mission='$mission' WHERE id=1");
    $success_mission = "Mission updated successfully!";
}

// Handle team member update
if (isset($_POST['save_team_member'])) {
    $id = $_POST['id'];
    $name = $conn->real_escape_string($_POST['name']);
    $position = $conn->real_escape_string($_POST['position']);
    $targetDir = "../uploads/team/";

    if ($_FILES['photo']['name'] != "") {
        $photoName = basename($_FILES["photo"]["name"]);
        $newFileName = time() . "_" . $photoName;
        $targetFile = $targetDir . $newFileName;
        $relativePath = "uploads/team/" . $newFileName;

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFile)) {
            $conn->query("UPDATE team_members_about SET name='$name', position='$position', photo='$relativePath' WHERE id=$id");
            $success_team = "Team member updated successfully!";
        } else {
            $success_team = "Failed to upload photo.";
        }
    } else {
        $conn->query("UPDATE team_members_about SET name='$name', position='$position' WHERE id=$id");
        $success_team = "Team member updated successfully!";
    }
}

// Fetch team member details
$id = $_GET['id'];
$teamMemberQuery = $conn->query("SELECT * FROM team_members_about WHERE id=$id");
$teamMember = $teamMemberQuery->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Team Member - About Us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c699a;
            --secondary: #48829e;
            --success: #54b192;
            --danger: #e76f51;
            --warning: #f4a261;
            --info: #48829e;
            --light: #f8f9fa;
            --dark: #1b263b;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e3e8ec 100%);
            min-height: 100vh;
            color: var(--dark);
            font-family: 'Times New Roman', Times, serif;
        }

        .container {
            max-width: 900px;
        }

        .page-title {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 1rem;
            text-align: center;
            font-family: 'Times New Roman', Times, serif;
        }

        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(44, 105, 154, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(72, 130, 158, 0.15);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .card h5 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-control {
            border: 2px solid rgba(44, 105, 154, 0.1);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 105, 154, 0.1);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 700;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-primary {
            background: var(--gradient);
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(44, 105, 154, 0.25);
        }

        .btn-secondary {
            background: #fff;
            color: var(--primary);
            border: 2px solid rgba(44, 105, 154, 0.1);
        }

        .btn-secondary:hover {
            background: rgba(44, 105, 154, 0.05);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .circle {
            width: 120px;
            height: 120px;
            border-radius: 20px;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 8px 25px rgba(44, 105, 154, 0.2);
            transition: all 0.3s ease;
        }

        .circle:hover {
            transform: scale(1.05) rotate(2deg);
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .alert-success {
            background: rgba(84, 177, 146, 0.1);
            color: var(--success);
        }

        .divider {
            height: 2px;
            background: linear-gradient(to right, rgba(44, 105, 154, 0.1), rgba(44, 105, 154, 0.05), rgba(44, 105, 154, 0.1));
            margin: 2rem 0;
            border-radius: 1px;
        }
    </style>
</head>
<body>
<div class="container py-5">
    <h2 class="page-title">Edit Team Member</h2>

    <?php if (isset($success_team)): ?>
        <div class="alert alert-success"><?= $success_team ?></div>
    <?php endif; ?>
    <?php if (isset($success_mission)): ?>
        <div class="alert alert-success"><?= $success_mission ?></div>
    <?php endif; ?>

    <!-- Mission Statement Form -->
    <form method="POST" class="card">
        <h5><i class="fas fa-bullseye"></i> Edit Mission Statement</h5>
        <div class="mb-3">
            <label class="form-label fw-semibold mb-2">Mission Statement</label>
            <textarea name="mission" class="form-control" rows="3" required><?= $missionText ?></textarea>
        </div>
        <button type="submit" name="save_mission" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Mission Statement
        </button>
    </form>

    <div class="divider"></div>

    <!-- Team Member Edit Form -->
    <form method="POST" enctype="multipart/form-data" class="card">
        <h5><i class="fas fa-user-edit"></i> Edit Team Member Details</h5>
        <input type="hidden" name="id" value="<?= $teamMember['id'] ?>">

        <div class="mb-3">
            <label class="form-label fw-semibold mb-2">Full Name</label>
            <input type="text" name="name" class="form-control" value="<?= $teamMember['name'] ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold mb-2">Position/Title</label>
            <input type="text" name="position" class="form-control" value="<?= $teamMember['position'] ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold mb-2">Current Photo</label><br>
            <img src="../<?= $teamMember['photo'] ?>" class="circle mb-2 shadow" alt="Team Member">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold mb-2">New Photo (Optional)</label>
            <input type="file" name="photo" class="form-control">
        </div>

        <button type="submit" name="save_team_member" class="btn btn-primary">
            <i class="fas fa-save"></i> Save Team Member
        </button>
    </form>

    <div class="text-center mt-4">
        <a href="edit_about_us.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Admin Panel
        </a>
    </div>
</div>
</body>
</html>
