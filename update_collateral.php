<?php
require_once 'connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['item_id'])) {
    $item_id = $_POST['item_id'];
    $item_name = $_POST['item_name'];
    $item_value = $_POST['item_value'];
    $item_description = $_POST['item_description'];
    $item_condition = $_POST['item_condition'];
    $client_id = $_POST['client_id'];
    $guarantor_id = $_POST['guarantor_id'];
    
    // Handle file upload if new photo is provided
    if (!empty($_FILES['item_photo']['name'])) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES["item_photo"]["name"], PATHINFO_EXTENSION));
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($_FILES["item_photo"]["tmp_name"], $target_file)) {
            // Delete old photo if exists
            $sql = "SELECT item_photo FROM collateral WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $item_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            if ($row && $row['item_photo'] && file_exists($row['item_photo'])) {
                unlink($row['item_photo']);
            }
            
            // Update with new photo
            $sql = "UPDATE collateral SET 
                    item_name = ?, 
                    item_value = ?, 
                    item_description = ?, 
                    item_condition = ?, 
                    client_id = ?, 
                    guarantor_id = ?,
                    item_photo = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sdssissi", $item_name, $item_value, $item_description, $item_condition, $client_id, $guarantor_id, $target_file, $item_id);
        }
    } else {
        // Update without changing photo
        $sql = "UPDATE collateral SET 
                item_name = ?, 
                item_value = ?, 
                item_description = ?, 
                item_condition = ?, 
                client_id = ?, 
                guarantor_id = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdsssii", $item_name, $item_value, $item_description, $item_condition, $client_id, $guarantor_id, $item_id);
    }
    
    if ($stmt->execute()) {
        header("Location: collateral.php?msg=updated");
        exit;
    } else {
        die("Error updating collateral item: " . $stmt->error);
    }
} else {
    die("Invalid request");
}
?>
