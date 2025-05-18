<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli("localhost", "root", "", "2025");

    if ($conn->connect_error) {
        die(json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]));
    }

    // Get client ID
    $id = intval($_POST['id']);

    // Start transaction
    $conn->begin_transaction();

    try {
        // Update clients1 table
        $stmt = $conn->prepare("UPDATE clients1 SET 
            fname = ?, 
            mname = ?, 
            surname = ?, 
            phoneNumber = ?, 
            DOB = ?, 
            email = ?, 
            gender = ?, 
            region = ?, 
            district = ?, 
            street = ?
            WHERE id = ?");

        $stmt->bind_param("ssssssssssi", 
            $_POST['fname'],
            $_POST['mname'],
            $_POST['surname'],
            $_POST['phoneNumber'],
            $_POST['DOB'],
            $_POST['email'],
            $_POST['gender'],
            $_POST['region'],
            $_POST['district'],
            $_POST['street'],
            $id
        );
        $stmt->execute();
        $stmt->close();

        // Handle file uploads and update clients2 table
        $id_attachment_path = null;
        $passport_photo_path = null;

        // Handle ID attachment upload
        if (isset($_FILES['id_attachment']) && $_FILES['id_attachment']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES['id_attachment']['name'], PATHINFO_EXTENSION));
            if ($file_ext == 'pdf' && $_FILES['id_attachment']['size'] <= 2097152) {
                $new_name = uniqid() . '_id.' . $file_ext;
                $id_attachment_path = 'uploads/' . $new_name;
                move_uploaded_file($_FILES['id_attachment']['tmp_name'], $id_attachment_path);
            }
        }

        // Handle passport photo upload
        if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] == 0) {
            $photo_ext = strtolower(pathinfo($_FILES['passport_photo']['name'], PATHINFO_EXTENSION));
            if (in_array($photo_ext, ['jpg', 'jpeg', 'png']) && $_FILES['passport_photo']['size'] <= 2097152) {
                $new_name = uniqid() . '_photo.' . $photo_ext;
                $passport_photo_path = 'uploads/' . $new_name;
                move_uploaded_file($_FILES['passport_photo']['tmp_name'], $passport_photo_path);
            }
        }

        // Update clients2 table
        $sql = "UPDATE clients2 SET 
                id_type = ?,
                occupation = ?,
                address = ?,
                id_number = ?";
        $params = [$_POST['id_type'], $_POST['occupation'], $_POST['address'], $_POST['id_number']];
        $types = "ssss";

        // Add file paths to update if new files were uploaded
        if ($id_attachment_path) {
            $sql .= ", id_attachment = ?";
            $params[] = $id_attachment_path;
            $types .= "s";
        }
        if ($passport_photo_path) {
            $sql .= ", passport_photo = ?";
            $params[] = $passport_photo_path;
            $types .= "s";
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;
        $types .= "i";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();

        // Commit transaction
        $conn->commit();

        echo json_encode([
            'success' => true, 
            'message' => 'Client information updated successfully',
            'id_attachment' => $id_attachment_path,
            'passport_photo' => $passport_photo_path
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error updating client: ' . $e->getMessage()]);
    }

    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
