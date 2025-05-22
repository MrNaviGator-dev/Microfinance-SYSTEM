<?php
require_once 'connect.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $sql = "SELECT item_photo FROM collateral WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row && $row['item_photo'] && file_exists($row['item_photo'])) {
        unlink($row['item_photo']);
    }
    
    $sql = "DELETE FROM collateral WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: view_collaterals.php?msg=deleted");
        exit;
    } else {
        die("Error deleting collateral item: " . $stmt->error);
    }
} else {
    die("No item ID specified");
}
?>
