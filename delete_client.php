<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $conn = new mysqli("localhost", "root", "", "2025");

    if ($conn->connect_error) {
        die(json_encode(['success' => false, 'message' => 'Connection failed: ' . $conn->connect_error]));
    }

    $id = intval($_POST['id']);

    // Start transaction
    $conn->begin_transaction();

    try {
        // Get file paths before deletion for cleanup
        $stmt = $conn->prepare("SELECT id_attachment, passport_photo FROM clients2 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $files = $result->fetch_assoc();
        $stmt->close();

        // Delete from clients2 first (child table)
        $stmt = $conn->prepare("DELETE FROM clients2 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        // Delete from clients1 (parent table)
        $stmt = $conn->prepare("DELETE FROM clients1 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        // Commit transaction
        $conn->commit();

        // Delete files if they exist
        if ($files) {
            if (!empty($files['id_attachment']) && file_exists($files['id_attachment'])) {
                unlink($files['id_attachment']);
            }
            if (!empty($files['passport_photo']) && file_exists($files['passport_photo'])) {
                unlink($files['passport_photo']);
            }
        }

        echo json_encode(['success' => true, 'message' => 'Client deleted successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error deleting client: ' . $e->getMessage()]);
    }

    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
