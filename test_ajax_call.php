<?php
// Simulate the exact AJAX call from JavaScript
session_start();
$_SESSION['login_id'] = 1; // Set faculty ID to 1

include 'db_connect.php';

// Simulate POST data from AJAX call
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['id'] = '5'; // Use consultation ID 5 which has status 'scheduled'
$_POST['action'] = 'accept';

echo "Simulating AJAX call...\n";
echo "POST data: id={$_POST['id']}, action={$_POST['action']}\n";
echo "Session login_id: {$_SESSION['login_id']}\n\n";

// Include the actual update_consultation.php logic
$consultation_id = intval($_POST['id']);
$action = $_POST['action'];

echo "Processing consultation update...\n";
echo "Consultation ID: $consultation_id\n";
echo "Action: $action\n\n";

// Get current status
$stmt = $conn->prepare("SELECT status FROM consultation WHERE id = ? AND faculty_id = ?");
$faculty_id = intval($_SESSION['login_id']);
$stmt->bind_param("ii", $consultation_id, $faculty_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row) {
    echo "Current status: {$row['status']}\n";

    $current_status = $row['status'];
    $new_status = '';

    // Determine new status based on action and current status
    switch ($action) {
        case 'accept':
            if ($current_status === 'scheduled') {
                $new_status = 'accepted';
                echo "✓ Status will be changed to: $new_status\n";
            } else {
                echo "✗ Cannot accept consultation in current status: $current_status\n";
            }
            break;
        case 'cancel':
            if (in_array($current_status, ['scheduled', 'accepted', 'confirmed'])) {
                $new_status = 'cancelled';
                echo "✓ Status will be changed to: $new_status\n";
            } else {
                echo "✗ Cannot cancel consultation in current status: $current_status\n";
            }
            break;
        default:
            echo "✗ Invalid action: $action\n";
    }

    if ($new_status) {
        // Update the status
        $stmt = $conn->prepare("UPDATE consultation SET status = ? WHERE id = ? AND faculty_id = ?");
        $stmt->bind_param("sii", $new_status, $consultation_id, $faculty_id);
        if ($stmt->execute()) {
            echo "✓ Database update successful\n";
            echo json_encode(['success' => true, 'message' => 'Consultation status updated successfully.']);
        } else {
            echo "✗ Database update failed: " . $conn->error . "\n";
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        }
        $stmt->close();
    }
} else {
    echo "✗ Consultation not found or access denied\n";
    echo json_encode(['success' => false, 'message' => 'Consultation not found or access denied.']);
}

$conn->close();
?>
