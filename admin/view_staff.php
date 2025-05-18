<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Fetch all staff members
$query = "SELECT * FROM team_members ORDER BY fname ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Staff Members</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        h2 {
            color: #000080;
            margin-bottom: 20px;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .staff-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .staff-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .staff-card:hover {
            transform: translateY(-5px);
        }

        .staff-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .staff-avatar {
            width: 60px;
            height: 60px;
            background: #e8f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .staff-avatar i {
            font-size: 30px;
            color: #000080;
        }

        .staff-details h3 {
            color: #000080;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .staff-details p {
            color: #666;
            font-size: 14px;
            margin: 0;
        }

        .staff-contact {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .staff-contact p {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
            font-size: 14px;
            margin: 5px 0;
        }

        .staff-contact i {
            color: #000080;
            width: 20px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background-color: #000080;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: background-color 0.3s ease;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            background-color: #000066;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            margin-left: 10px;
        }

        .role-admin {
            background-color: #ffd700;
            color: #000;
        }

        .role-staff {
            background-color: #e8f0ff;
            color: #000080;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="admin_home_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>

        <h2><i class="fas fa-users"></i> Staff Members</h2>

        <div class="staff-grid">
            <?php while($row = mysqli_fetch_assoc($result)): ?>
                <div class="staff-card">
                    <div class="staff-info">
                        <div class="staff-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="staff-details">
                            <h3>
                                <?php echo htmlspecialchars($row['fname'] . ' ' . $row['lname']); ?>
                                <?php if($row['email'] === $_SESSION['Admin']): ?>
                                    <span class="role-badge role-admin">Admin</span>
                                <?php else: ?>
                                    <span class="role-badge role-staff">Staff</span>
                                <?php endif; ?>
                            </h3>
                            <p><?php echo htmlspecialchars($row['position'] ?? 'Staff Member'); ?></p>
                        </div>
                    </div>
                    <div class="staff-contact">
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($row['email']); ?></p>
                        <?php if(!empty($row['phone'])): ?>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($row['phone']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
