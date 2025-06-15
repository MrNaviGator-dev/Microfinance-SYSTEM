<?php
// Connection yako
$conn = new mysqli("localhost", "root", "", "2025");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
$success = "";
if (isset($_POST['save'])) {
    // Handle Mission
    $mission = $conn->real_escape_string($_POST['mission']);
    $checkMission = $conn->query("SELECT * FROM about_us_mission");
    if ($checkMission->num_rows > 0) {
        $conn->query("UPDATE about_us_mission SET mission='$mission' WHERE id=1");
    } else {
        $conn->query("INSERT INTO about_us_mission (mission) VALUES ('$mission')");
    }

    // Handle Team Member
    if (!empty($_POST['name']) && $_FILES['photo']['name'] != "") {
        $name = $conn->real_escape_string($_POST['name']);
        $position = $conn->real_escape_string($_POST['position']);

        $targetDir = "../uploads/team/"; // physical location
        $photoName = basename($_FILES["photo"]["name"]);
        $uniqueName = time() . "_" . $photoName;
        $relativePath = "uploads/team/" . $uniqueName; // path to be saved in DB
        $fullPath = $targetDir . $uniqueName;

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $fullPath)) {
            $conn->query("INSERT INTO team_members_about (name, position, photo) VALUES ('$name', '$position', '$relativePath')");
            $success = "Data saved successfully!";
        } else {
            $success = "Mission saved, but failed to upload photo.";
        }
    } else {
        $success = "Mission updated successfully!";
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $getPhoto = $conn->query("SELECT photo FROM team_members_about WHERE id = $id");
    if ($getPhoto->num_rows > 0) {
        $photoData = $getPhoto->fetch_assoc();
        $photoPath = "../" . $photoData['photo']; // actual file path

        if ($conn->query("DELETE FROM team_members_about WHERE id = $id")) {
            if (file_exists($photoPath)) {
                unlink($photoPath);
            }
            echo "<div class='alert alert-success'>Team member deleted successfully!</div>";
        } else {
            echo "<div class='alert alert-danger'>Failed to delete team member.</div>";
        }
    }
}

// Get current mission
$missionText = "";
$getMission = $conn->query("SELECT * FROM about_us_mission LIMIT 1");
if ($getMission->num_rows > 0) {
    $missionText = $getMission->fetch_assoc()['mission'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>About Us Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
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
            max-width: 1200px;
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

        .circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 8px 20px rgba(44, 105, 154, 0.15);
            border: 4px solid white;
            transition: transform 0.3s ease;
        }

        .circle:hover {
            transform: scale(1.05);
        }

        .position-text {
            font-size: 0.95rem;
            color: var(--secondary);
            margin: 0.5rem 0;
            font-weight: 700;
            font-family: 'Times New Roman', Times, serif;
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

        .form-control, .form-select {
            border: 2px solid rgba(44, 105, 154, 0.1);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 105, 154, 0.1);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-primary {
            background: var(--gradient);
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(44, 105, 154, 0.2);
        }

        .team-member-card {
            background: linear-gradient(145deg, #ffffff, #f3f4f6);
            border-radius: 20px;
            padding: 2rem 1.5rem;
            text-align: center;
            transition: all 0.4s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
            font-family: 'Times New Roman', Times, serif;
        }

        .team-member-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            opacity: 0.1;
            border-radius: 20px 20px 100% 100%;
        }

        .team-member-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(44, 105, 154, 0.15);
        }

        .member-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
            margin: 1.2rem 0 0.5rem;
            position: relative;
        }

        .member-name::after {
            content: '';
            display: block;
            width: 40px;
            height: 3px;
            background: var(--gradient);
            margin: 8px auto;
            border-radius: 2px;
        }

        .btn-group-sm {
            margin-top: 1.5rem;
            display: flex;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-group-sm .btn {
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.3s ease;
        }

        .btn-group-sm .btn:hover {
            transform: translateY(-2px);
        }

        .btn-group-sm .btn-outline-primary {
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-group-sm .btn-outline-primary:hover {
            background: var(--gradient);
            border-color: transparent;
            color: white;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-group-sm .btn-outline-danger:hover {
            background: var(--danger);
            border-color: var(--danger);
            color: white;
        }

        .position-text {
            background: rgba(44, 105, 154, 0.1);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--primary);
            margin: 0.5rem 0 1rem;
        }

        .circle {
            width: 130px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            font-family: 'Times New Roman', Times, serif;
            padding: 0.5rem 1.5rem;
            border: 2px solid var(--primary);
            border-radius: 12px;
            background: rgba(44, 105, 154, 0.05);
        }

        .back-btn:hover {
            transform: translateX(-5px);
            color: white;
            background: var(--gradient);
            border-color: transparent;
        }
    </style>
</head>
<body>
<div class="container py-5">

    <h2 class="page-title">Edit About Us Page</h2>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-4">
                <h3 class="section-title"><i class="bi bi-bullseye"></i> Mission Statement</h3>
                <textarea name="mission" class="form-control" rows="4" required placeholder="Enter your organization's mission statement..."><?= $missionText ?></textarea>
            </div>

            <hr class="my-4">

            <h3 class="section-title"><i class="bi bi-person-plus"></i> Add New Team Member</h3>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Watson Boniface">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Position/Title</label>
                    <input type="text" name="position" class="form-control" placeholder="e.g. Loan Officer">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Photo</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>
            </div>

            <div class="text-end">
                <button type="submit" name="save" class="btn btn-primary">
                    <i class="bi bi-save"></i> Save Changes
                </button>
            </div>
    </form>

    <hr class="my-5">

    <div class="card">
        <h3 class="section-title mb-4">
            <i class="bi bi-people-fill"></i> Current Team Members
            <small class="text-muted ms-2" style="font-size: 1rem;">Manage your team</small>
        </h3>
        <div class="row g-4">
            <?php
            $team = $conn->query("SELECT * FROM team_members_about");
            if ($team->num_rows > 0):
                while ($member = $team->fetch_assoc()):
            ?>
            <div class="col-lg-3 col-md-4 col-sm-6">
                <div class="team-member-card">
                    <img src="../<?= $member['photo'] ?>" class="circle" alt="<?= $member['name'] ?>">
                    <h5 class="member-name"><?= $member['name'] ?></h5>
                    <div class="position-text">
                        <i class="bi bi-briefcase-fill"></i>
                        <?= $member['position'] ?>
                    </div>
                    <div class="btn-group-sm">
                        <a href="edit_team_member.php?id=<?= $member['id'] ?>" class="btn btn-outline-primary" title="Edit Member">
                            <i class="bi bi-pencil-fill"></i> Edit
                        </a>
                        <a href="?delete=<?= $member['id'] ?>" class="btn btn-outline-danger" 
                           onclick="return confirm('Are you sure you want to delete <?= htmlspecialchars($member['name']) ?>?')" 
                           title="Delete Member">
                            <i class="bi bi-trash-fill"></i> Delete
                        </a>
                    </div>
                </div>
            </div>
            <?php 
                endwhile;
            else:
            ?>
            <div class="col-12 text-center py-5">
                <div class="text-muted">
                    <i class="bi bi-people" style="font-size: 3rem;"></i>
                    <h4 class="mt-3">No Team Members Yet</h4>
                    <p>Start by adding your first team member above.</p>
                </div>
            </div>
            <?php endif; ?>
    </div>

    <div class="text-center mt-4">
        <a href="admin_home_dashboard.php" class="back-btn">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

</div>
</body>
</html>
