<?php
// update_consultation.php
session_start();
header('Content-Type: application/json');

// Include database connection
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['login_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Check if required parameters are set
if (!isset($_POST['id']) || !isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$consultation_id = intval($_POST['id']);
$action = $_POST['action'];

// Validate action
$allowed_actions = ['completed', 'cancelled'];
if (!in_array($action, $allowed_actions)) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

try {
    // Update the consultation status
    $query = "UPDATE consultation SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if ($stmt) {
        $stmt->bind_param("si", $action, $consultation_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode([
                    'success' => true, 
                    'message' => "Consultation marked as " . $action . " successfully!"
                ]);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'No consultation found with that ID'
                ]);
            }
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Database error: ' . $stmt->error
            ]);
        }
        $stmt->close();
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Database preparation error: ' . $conn->error
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>