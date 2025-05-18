<?php
// Connect to the database
$conn = new mysqli("localhost", "root", "", "2025");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve client_id from URL
if (isset($_GET['client_id'])) {
    $client_id = $_GET['client_id'];

    // Example query to fetch client info (or you can query payment data)
    $sql = "SELECT * FROM clients1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $client = $result->fetch_assoc();

    // Now you can use $client['fname'], $client['surname'] etc. to display client info
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Page</title>
</head>
<body>
    <h1>Client Payment Information</h1>
    <!-- Display client details here -->
    <p>Client Name: <?= $client['fname'] . ' ' . $client['surname']; ?></p>
    <!-- Form to handle payment information -->
</body>
</html>

<?php $conn->close(); ?>
