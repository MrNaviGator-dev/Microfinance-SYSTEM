<?php
$conn = new mysqli("localhost", "root", "", "2025");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename=loan_applications.csv');

$output = fopen("php://output", "w");

// Headers
fputcsv($output, ['S/NO', 'Client Name', 'Registrar', 'Loan Type', 'Amount', 'Repayment Period', 'Purpose', 'Total Repayment', 'Daily Payment', 'Status']);

$sql = "SELECT la.*, 
        c1.fname AS client_fname, c1.surname AS client_lname,
        s.fname AS staff_fname, s.lname AS staff_lname
        FROM loan_applications la
        JOIN clients1 c1 ON la.client_id = c1.id
        JOIN staffs s ON la.staff_registrar_id = s.id";

$result = $conn->query($sql);
$count = 1;

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $count++,
        $row['client_fname'] . ' ' . $row['client_lname'],
        $row['staff_fname'] . ' ' . $row['staff_lname'],
        $row['loan_type'],
        number_format($row['amount'], 2),
        $row['repayment_period'] . ' days',
        $row['purpose'],
        number_format($row['total_repayment'], 2),
        number_format($row['daily_payment'], 2),
        $row['status']
    ]);
}

fclose($output);
$conn->close();
?>
