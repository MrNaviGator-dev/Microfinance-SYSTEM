<?php
session_start();
require_once 'connect.php';
require_once 'LoanApprovalSMS.php'; // Include the SMS class

date_default_timezone_set('Africa/Dar_es_Salaam');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate that client_id is present
    if (!isset($_POST['client_id']) || empty($_POST['client_id'])) {
        $_SESSION['error_message'] = 'Client ID is missing. Please select a client first.';
        header('Location: apply_for_loan.php');
        exit();
    }

    // Receive data from the form
    $client_id = $_POST['client_id'];
    $loan_type = $_POST['loan_type'];
    $amount = $_POST['amount'];
    $repayment_period = $_POST['repayment_period'];
    $purpose = $_POST['purpose'];
    $total_repayment = $_POST['total_repayment'];
    $daily_payment = $_POST['daily_payment'];
    $staff_registrar_id = $_SESSION['worker'];
    $application_date = date('Y-m-d H:i:s');

    // SQL query to insert loan application, now including client_id
    $query = "INSERT INTO loan_applications (client_id, loan_type, amount, repayment_period, purpose, total_repayment, daily_payment, application_date, staff_registrar_id)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($query)) {
        // Bind parameters (i for client_id, s for string, d for double)
        $stmt->bind_param("isdisdssi", $client_id, $loan_type, $amount, $repayment_period, $purpose, $total_repayment, $daily_payment, $application_date, $staff_registrar_id);

        if ($stmt->execute()) {
            // --- SMS Sending Logic ---
            $client_phone = '';
            $phone_query = "SELECT phone_number FROM clients1 WHERE Id = ? LIMIT 1";
            if ($phone_stmt = $conn->prepare($phone_query)) {
                $phone_stmt->bind_param('i', $client_id);
                $phone_stmt->execute();
                $phone_result = $phone_stmt->get_result();
                if ($client_row = $phone_result->fetch_assoc()) {
                    $client_phone = $client_row['phone_number'];
                }
                $phone_stmt->close();
            }

            if (!empty($client_phone)) {
                try {
                    $smsSender = new SmsSender();
                    $message = "Ombi lako la mkopo limetumwa. Tafadhali subiri kuidhinishwa. Meneja atajulishwa kupitia SMS.";
                    $sms_response = $smsSender->sendSms($client_phone, $message);
                    // You can optionally log the $sms_response
                } catch (Exception $e) {
                    // Log SMS sending error, but don't block the user
                }
            }
            // --- End SMS Sending Logic ---

            $_SESSION['success_message'] = 'Loan application submitted successfully! The client has been notified.';
            header('Location: main_dashboard.php');
            exit();
        } else {
            $_SESSION['error_message'] = 'Database Error: Could not submit application. ' . $stmt->error;
            header('Location: apply_for_loan.php?client_id=' . urlencode($client_id));
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = 'Database Prepare Error: ' . $conn->error;
        header('Location: apply_for_loan.php?client_id=' . urlencode($client_id));
        exit();
    }
}

$conn->close();
?>
