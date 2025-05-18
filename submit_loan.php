<?php
session_start();
include 'connect.php';

// Set timezone
date_default_timezone_set('Africa/Dar_es_Salaam');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Pokea data kutoka fomu
    $loan_type = $_POST['loan_type'];
    $amount = $_POST['amount'];
    $repayment_period = $_POST['repayment_period'];
    $purpose = $_POST['purpose'];
    $total_repayment = $_POST['total_repayment'];
    $daily_payment = $_POST['daily_payment'];
    $staff_registrar_id = $_SESSION['worker'];

    // Tarehe ya leo
    $application_date = date('Y-m-d H:i:s');

    // Debug: Angalia kama data zimepatikana
    echo "<pre>";
    var_dump($loan_type, $amount, $repayment_period, $purpose, $total_repayment, $daily_payment, $application_date, $staff_registrar_id);
    echo "</pre>";

    // SQL query
    $query = "INSERT INTO loan_applications (loan_type, amount, repayment_period, purpose, total_repayment, daily_payment, application_date, staff_registrar_id)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($query)) {
        // Bind param (correct format: s = string, d = decimal, i = integer)
        $stmt->bind_param("sdissssi", $loan_type, $amount, $repayment_period, $purpose, $total_repayment, $daily_payment, $application_date, $staff_registrar_id);

        // Execute
        if ($stmt->execute()) {
            echo "<script>alert('Loan application submitted successfully!'); window.location.href='main_dashboard.php';</script>";
        } else {
            // Error ndani ya execute()
            echo "Execute Error: " . $stmt->error;
        }

        $stmt->close();
    } else {
        // Error kwenye prepare()
        echo "Prepare Error: " . $conn->error;
    }
}

$conn->close();
?>
