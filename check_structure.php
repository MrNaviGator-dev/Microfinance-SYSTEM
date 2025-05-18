<?php
require_once 'connect.php';

$query = "DESCRIBE loan_applications";
$result = mysqli_query($conn, $query);

if ($result) {
    echo "Table Structure:\n";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "{$row['Field']} - {$row['Type']}\n";
    }
} else {
    echo "Error: " . mysqli_error($conn);
}
?>
