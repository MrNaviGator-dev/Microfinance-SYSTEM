<?php
require_once 'connect.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // First get the photo filename if exists
    $sql = "SELECT item_photo FROM collateral WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    // Delete the photo file if it exists
    if ($row && $row['item_photo'] && file_exists($row['item_photo'])) {
        unlink($row['item_photo']);
    }
    
    // Delete the record
    $sql = "DELETE FROM collateral WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: collateral.php?msg=deleted");
        exit;
    } else {
        die("Error deleting collateral item: " . $stmt->error);
    }
} else {
    die("No item ID specified");
}
?>
