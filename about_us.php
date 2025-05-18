<?php
// Kishaunganisha na database
$conn = new mysqli("localhost", "root", "", "2025");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch Mission
$mission = "";
$result = $conn->query("SELECT mission FROM about_us_mission LIMIT 1");
if ($result->num_rows > 0) {
    $mission = $result->fetch_assoc()['mission'];
}

// Fetch Team Members
$team = $conn->query("SELECT * FROM team_members_about");
?>

<!DOCTYPE html>
<html>
<head>
    <title>About Us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .navbar {
            background: #00008B;
            padding: 1rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            color: white;
            font-weight: 600;
            font-size: 1.25rem;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .back-btn:hover {
            color: rgba(255,255,255,0.9);
            transform: translateX(-2px);
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #00008B;
            margin-bottom: 0.5rem;
            position: relative;
            display: inline-block;
        }

        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: #00008B;
            border-radius: 2px;
        }

        .team-member {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }

        .team-member:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .circle {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #00008B;
            padding: 4px;
            background: white;
            transition: all 0.3s ease;
        }

        .team-member:hover .circle {
            transform: scale(1.05);
            border-color: #1a365d;
        }

        .member-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1a365d;
            margin: 1rem 0 0.25rem;
        }

        .member-position {
            color: #00008B;
            font-weight: 500;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .mission-box {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 2px solid #00008B;
            position: relative;
            overflow: hidden;
        }

        .mission-box:before {
            content: '\201C';
            position: absolute;
            top: 20px;
            left: 20px;
            font-size: 5rem;
            color: rgba(0,0,139,0.1);
            font-family: serif;
            line-height: 1;
        }

        .mission-text {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #2d3748;
            text-align: left;
            position: relative;
            z-index: 1;
        }

        .section-subtitle {
            color: #00008B;
            font-weight: 600;
            font-size: 1.5rem;
            margin-bottom: 2rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar mb-4">
        <div class="container">
            <span class="navbar-brand mx-auto">About Us</span>
        </div>
    </nav>

    <div class="container py-4">
        <!-- About Us Title -->
        <div class="text-center mb-5">
            <h1 class="section-title">About Us</h1>
            <p class="text-muted mt-4">Meet our dedicated team of professionals</p>
        </div>

        <!-- Meet the Team -->
        <h2 class="section-subtitle text-center mb-4">Our Team</h2>
        <div class="row justify-content-center g-4">
            <?php while ($member = $team->fetch_assoc()): ?>
            <div class="col-md-3">
                <div class="team-member text-center">
                    <img src="<?= $member['photo'] ?>" alt="<?= $member['name'] ?>" class="circle">
                    <h3 class="member-name"><?= $member['name'] ?></h3>
                    <div class="member-position"><?= $member['position'] ?></div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Mission Statement -->
        <div class="mt-5 pt-5">
            <h2 class="section-subtitle text-center mb-4">Our Mission</h2>
            <div class="mission-box mx-auto" style="max-width: 900px;">
                <p class="mission-text"><?= nl2br($mission) ?></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
