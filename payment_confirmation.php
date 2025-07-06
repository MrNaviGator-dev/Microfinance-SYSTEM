<?php
session_start();
require_once 'connect.php';
require_once 'confirmPaymentSms.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get payment details from POST
    $client_id = $_POST['client_id'];
    $payment_amount = $_POST['payment_amount'];
    $loan_id = $_POST['loan_id'];
    
    // Get client and loan details
    $query = "SELECT c.fname, c.surname, c.phoneNumber, 
                     l.amount as loan_amount, 
                     l.daily_payment, 
                     l.repayment_period, 
                     l.application_date
              FROM clients1 c 
              JOIN loan_applications l ON c.Id = l.client_id 
              WHERE c.Id = ? AND l.id = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $client_id, $loan_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        // Insert payment record
        $insert_query = "INSERT INTO payments (client_id, loan_id, amount, payment_date, payment_status) 
                        VALUES (?, ?, ?, NOW(), 'completed')";
        
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, "iid", $client_id, $loan_id, $payment_amount);
        
        if (mysqli_stmt_execute($stmt)) {
            // Create SMS message
            $client_name = $row['fname'] . ' ' . $row['surname'];
            $phone_number = $row['phoneNumber'];
            
            $message = "Habari $client_name,\n\n";
            $message .= "Asante kwa malipo ya mkopo wako ya Tshs. " . number_format($payment_amount) . "\n";
            $message .= "Maelezo ya malipo:\n";
            $message .= "- Malipo ya leo: Tshs. " . number_format($payment_amount) . "\n";
            $message .= "- Malipo ya kila siku: Tshs. " . number_format($row['daily_payment']) . "\n";
            
            // Send SMS using confirmPaymentSms.php
            $smsSender = new SmsSender();
            $accessToken = $smsSender->getAccessToken();
            
            // Prepare SMS data
            $smsData = [
                "to" => $phone_number,
                "message" => $message,
                "sender" => $smsSender::SENDER_ID
            ];
            
            // Send SMS
            $ch = curl_init($smsSender::API_URL);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($smsData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Authorization: Bearer " . $accessToken,
                "Content-Type: application/json"
            ]);
            
            $smsResponse = curl_exec($ch);
            curl_close($ch);
            
            // Log the payment confirmation
            $log_query = "INSERT INTO payment_confirmations (client_id, loan_id, payment_amount, sms_status, sms_response) 
                         VALUES (?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($conn, $log_query);
            mysqli_stmt_bind_param($stmt, "iidss", $client_id, $loan_id, $payment_amount, 
                                  curl_getinfo($ch, CURLINFO_HTTP_CODE) == 200 ? 'success' : 'failed', 
                                  $smsResponse);
            mysqli_stmt_execute($stmt);
            
            echo json_encode(['success' => true, 'message' => 'Payment confirmed and SMS sent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to record payment']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Client or loan not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

mysqli_close($conn);
