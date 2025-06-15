<?php
session_start();
require_once 'connect.php';
include 'SmsSender.php';

if (empty($_SESSION['Admin'])) {
    header("Location: ../home_loan_dashboard.php");
    exit();
}

if (!isset($_GET['client_id']) || !isset($_GET['days']) || !isset($_GET['amount'])) {
    header("Location: tracking_delays.php");
    exit();
}

$client_id = intval($_GET['client_id']);
$days_overdue = intval($_GET['days']);
$amount_overdue = floatval($_GET['amount']);

// Fetch client details
$query = "SELECT fname, surname, phoneNumber FROM clients1 WHERE Id = ?";
$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die('Error preparing statement: ' . mysqli_error($conn));
}

if (!mysqli_stmt_bind_param($stmt, 'i', $client_id)) {
    mysqli_stmt_close($stmt);
    die('Error binding parameters: ' . mysqli_error($conn));
}

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die('Error executing query: ' . mysqli_error($conn));
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    mysqli_stmt_close($stmt);
    die('Error getting result: ' . mysqli_error($conn));
}

$client = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$client) {
    header("Location: tracking_delays.php");
    exit();
}

$message = "";
$alert_type = "";

$phone = $client['phoneNumber'];
if (empty($phone)) {
    $message = "Client does not have a phone number.";
    $alert_type = "error";
} else {
    $message = "SMS will be sent to " . htmlspecialchars($client['fname'] . ' ' . $client['surname']) . " at " . htmlspecialchars($phone) . ".";
    $alert_type = "success";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   
}

// Get default message template
$default_message = "Dear " . $client['fname'] . " " . $client['surname'] . ",\n\n";
$default_message .= "This is a reminder that your loan payment is overdue by " . $days_overdue . " days. ";
$default_message .= "The outstanding amount is TSH " . number_format($amount_overdue, 2) . ". ";
$default_message .= "Please make your payment as soon as possible to avoid any penalties.\n\n";
$default_message .= "If you have already made the payment, please ignore this message.\n\n";
$default_message .= "Thank you.";

$sms = new SmsSender();
    $destination = $phone; // Replace with your test number
    $message = $default_message;
    $result = $sms->sendSms($destination, $message);
    echo $result;
    if ($result) {
         json_encode(array("success" => "code sent via your phone number."));
    } else {
        echo json_encode(array("error" => "Failed to send SMS."));
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send SMS Alert</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Times New Roman', Times, serif;
        }
        
        body {
            background-color: #f8fafc;
            min-height: 100vh;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .client-info {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .info-item {
            padding: 1rem;
        }

        .info-label {
            color: #64748b;
            font-size: 0.875rem;
            display: block;
            margin-bottom: 0.5rem;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
        }

        .form-container {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        textarea {
            width: 100%;
            min-height: 200px;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 1.1rem;
            line-height: 1.5;
            resize: vertical;
            font-family: 'Times New Roman', Times, serif;
        }

        .button-group {
            display: flex;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #dc2626;
            color: white;
        }

        .btn-primary:hover {
            background: #991b1b;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }

        .btn-secondary:hover {
            background: #cbd5e1;
        }

        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #dcfce7;
            color: #16a34a;
        }

        .alert-error {
            background: #fee2e2;
            color: #dc2626;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1>Send SMS Alert</h1>
                <a href="tracking_delays.php" class="back-button">
                    <i class="fas fa-arrow-left"></i>
                    Back to Delays
                </a>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $alert_type; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <div class="client-info">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Client Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($client['fname'] . ' ' . $client['surname']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Phone Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($client['phoneNumber']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Days Overdue</span>
                    <span class="info-value"><?php echo $days_overdue; ?> days</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Amount Overdue</span>
                    <span class="info-value">TSH <?php echo number_format($amount_overdue, 2); ?></span>
                </div>
            </div>
        </div>

        <div class="form-container">
            <form method="POST">
                <textarea name="message" placeholder="Enter your message here..."><?php echo htmlspecialchars($default_message); ?></textarea>
                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        Send SMS
                    </button>
                    <a href="tracking_delays.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
