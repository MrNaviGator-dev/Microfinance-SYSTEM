<?php
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $item_name = $_POST['item_name'];
    $item_value = $_POST['item_value'];
    $item_description = $_POST['item_description'];
    $item_condition = $_POST['item_condition'];
    $client_id = $_POST['client_id'];
    $guarantor_id = $_POST['guarantor_id'];
    $item_photo = '';
    $ownership_proof = '';

    $photo_dir = "uploads/collateral/photos/";
    $proof_dir = "uploads/collateral/proofs/";
    $admin_photo_dir = "admin/uploads/collateral/photos/";
    $admin_proof_dir = "admin/uploads/collateral/proofs/";
    
    
    $dirs = [$photo_dir, $proof_dir, $admin_photo_dir, $admin_proof_dir];
    foreach ($dirs as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
    }

    if (isset($_FILES['item_photo']) && $_FILES['item_photo']['error'] == 0) {
        $file_extension = strtolower(pathinfo($_FILES["item_photo"]["name"], PATHINFO_EXTENSION));
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $photo_dir . $new_filename;

        
        $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
        if (in_array($file_extension, $allowed_types)) {
            if (move_uploaded_file($_FILES["item_photo"]["tmp_name"], $target_file)) {
                
                $admin_target_file = $admin_photo_dir . $new_filename;
                copy($target_file, $admin_target_file);
                $item_photo = $target_file; 
            }
        }
    }

    if (isset($_FILES['ownership_proof']) && $_FILES['ownership_proof']['error'] == 0) {
        $file_extension = strtolower(pathinfo($_FILES["ownership_proof"]["name"], PATHINFO_EXTENSION));
        if ($file_extension === 'pdf') {
            $new_filename = uniqid() . '.pdf';
            $target_file = $proof_dir . $new_filename;
            if (move_uploaded_file($_FILES["ownership_proof"]["tmp_name"], $target_file)) {

                $admin_target_file = $admin_proof_dir . $new_filename;
                copy($target_file, $admin_target_file);
                $ownership_proof = $target_file; 
            }
        }
    }

    $is_update = isset($_POST['item_id']) && !empty($_POST['item_id']);
    
    if ($is_update) {
        $item_id = $_POST['item_id'];
        $get_item_sql = "SELECT item_photo, ownership_proof FROM collateral WHERE id = ?";
        $stmt = $conn->prepare($get_item_sql);
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing_item = $result->fetch_assoc();
        
        if (empty($item_photo) && isset($existing_item['item_photo'])) {
            $item_photo = $existing_item['item_photo'];
        }
        if (empty($ownership_proof) && isset($existing_item['ownership_proof'])) {
            $ownership_proof = $existing_item['ownership_proof'];
        }
        
        $sql = "UPDATE collateral 
                SET item_name = ?, 
                    item_value = ?, 
                    item_description = ?, 
                    item_condition = ?, 
                    item_photo = ?, 
                    ownership_proof = ?, 
                    client_id = ?, 
                    guarantor_id = ? 
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdssssiis", $item_name, $item_value, $item_description, $item_condition, 
                         $item_photo, $ownership_proof, $client_id, $guarantor_id, $item_id);
        
        $message = 'updated';
    } else {
        $sql = "INSERT INTO collateral (item_name, item_value, item_description, item_condition, 
                                       item_photo, ownership_proof, client_id, guarantor_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdssssii", $item_name, $item_value, $item_description, $item_condition, 
                         $item_photo, $ownership_proof, $client_id, $guarantor_id);
        
        $message = 'added';
    }

    if ($stmt->execute()) {
        echo "<script>
            alert('Collateral item " . $message . " successfully!');
            window.location.href = 'collateral.php';
        </script>";
    } else {
        echo "<script>
            alert('Error " . ($is_update ? 'updating' : 'adding') . " collateral item: " . addslashes($stmt->error) . "');
            window.history.back();
        </script>";
    }

    $stmt->close();
}

$conn->close();
?>
