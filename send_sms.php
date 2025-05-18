<?php
header('Content-Type: application/json');

// AfricasTalking API configuration
require_once __DIR__ . '/vendor/autoload.php';
use AfricasTalking\SDK\AfricasTalking;

// Initialize the SDK
$username = "YOUR_USERNAME";    // Your Africa's Talking Username
$apiKey = "YOUR_API_KEY";      // Your Africa's Talking API Key

$AT = new AfricasTalking($username, $apiKey);

// Database configuration
$host = 'localhost';
$db   = '2025';
$user = 'root';
$pass = '';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (empty($_POST['phone']) || empty($_POST['message'])) {
        throw new Exception('Phone number and message are required');
    }

    $phone = $_POST['phone'];
    $message = $_POST['message'];

    // Connect to database
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Save SMS to database
    $stmt = $pdo->prepare("INSERT INTO sms_messages (phone_number, message, sent_at, status) VALUES (?, ?, NOW(), 'sent')");
    $stmt->execute([$phone, $message]);

    // Get the SMS service
    $sms = $AT->sms();

    // Send the message
    try {
        $result = $sms->send([
            'to'      => $phone,
            'message' => $message,
            'from'    => 'YOUR_SENDER_ID'  // Your registered sender ID
        ]);

        if($result['status'] === 'success') {
            // Update SMS status in database
            $stmt = $pdo->prepare("UPDATE sms_messages SET status = 'sent' WHERE phone_number = ? AND message = ? ORDER BY sent_at DESC LIMIT 1");
            $stmt->execute([$phone, $message]);
        } else {
            throw new Exception('Failed to send SMS through provider');
        }
    } catch (Exception $e) {
        // Update SMS status to failed
        $stmt = $pdo->prepare("UPDATE sms_messages SET status = 'failed' WHERE phone_number = ? AND message = ? ORDER BY sent_at DESC LIMIT 1");
        $stmt->execute([$phone, $message]);
        throw new Exception('SMS Gateway Error: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'SMS sent successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
