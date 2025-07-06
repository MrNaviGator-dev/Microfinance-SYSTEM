<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam');
require_once 'connect.php';

// Check if it's 5:30 PM
$current_time = date('H:i');
if ($current_time === '17:30') {
    // Get all clients with delayed payments
    $query = "SELECT
        c.Id as client_id,
        c.fname,
        c.surname,
        c.phoneNumber,
        l.amount as loan_amount,
        l.total_repayment,
        l.daily_payment,
        l.repayment_period,
        l.application_date,
        COALESCE(p.total_paid, 0) as total_paid,
        -- Calculate days passed within the loan term up to today
        GREATEST(0, DATEDIFF(
            LEAST(CURDATE(), DATE_ADD(DATE_ADD(l.application_date, INTERVAL 1 DAY), INTERVAL l.repayment_period - 1 DAY)),
            DATE_ADD(l.application_date, INTERVAL 1 DAY)
        ) + 1) as days_for_calculation
    FROM clients1 c
    JOIN loan_applications l ON c.Id = l.client_id
    LEFT JOIN (
        SELECT client_id, SUM(amount) as total_paid
        FROM payments
        GROUP BY client_id
    ) p ON c.Id = p.client_id
    WHERE l.status = 'Approved'
    AND l.repayment_period > 0
    AND l.application_date <= CURDATE()
    AND (
        -- Calculate expected payment amount based on days passed
        (days_for_calculation * l.daily_payment) > total_paid
        OR total_paid IS NULL
    )
    AND (
        -- Only include clients who haven't paid today
        NOT EXISTS (
            SELECT 1 FROM payments 
            WHERE client_id = c.Id 
            AND DATE(payment_date) = CURDATE()
        )
    )";

    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $client_name = $row['fname'] . ' ' . $row['surname'];
            $phone_number = $row['phoneNumber'];
            $expected_payment = $row['days_for_calculation'] * $row['daily_payment'];
            $remaining = $expected_payment - $row['total_paid'];
            
            // Format the reminder message
            $message = "Habari $client_name,

Kumbuka kuleta malipo ya mkopo wako leo. 

Maelezo:
- Malipo ya leo: Tshs. " . number_format($row['daily_payment']) . "
- Malipo yaliyofikiwa: Tshs. " . number_format($row['total_paid']) . "
- Malipo yanayotakiwa: Tshs. " . number_format($expected_payment) . "
- Malipo yanayobaki: Tshs. " . number_format($remaining) . "

Kumbuka kuleta malipo ya mkopo wako leo. 

Asante,
Loan Management System";

            // Send SMS using your SMS gateway API here
            // Example (you'll need to replace this with your actual SMS gateway code):
            $sms_api_url = "YOUR_SMS_GATEWAY_URL";
            $data = array(
                'to' => $phone_number,
                'message' => $message,
                'sender' => 'LOANPORTAL'
            );
            
            // Log the reminder attempt
            $log_query = "INSERT INTO payment_reminders (client_id, message_sent, sent_date) 
                         VALUES ('" . $row['client_id'] . "', 1, NOW())";
            mysqli_query($conn, $log_query);
        }
    }
}

// Close connection
mysqli_close($conn);
