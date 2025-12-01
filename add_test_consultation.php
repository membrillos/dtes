<?php
include 'db_connect.php';

echo "Adding test scheduled consultation for faculty ID 1...\n\n";

// Check if there are any scheduled consultations for faculty ID 1
$result = $conn->query("SELECT COUNT(*) as count FROM consultation WHERE status='scheduled' AND faculty_id=1");
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    echo "No scheduled consultations found for faculty ID 1. Creating one...\n";

    // Insert a test consultation
    $stmt = $conn->prepare("INSERT INTO consultation (faculty_id, admin_id, meeting_date, meeting_type, reason, status) VALUES (1, 1, '2024-01-20 10:00:00', 'general_consultation', 'Test consultation for debugging accept/decline buttons', 'scheduled')");

    if ($stmt->execute()) {
        $new_id = $conn->insert_id;
        echo "✓ Test consultation created successfully with ID: $new_id\n";

        // Verify it was created
        $result = $conn->query("SELECT id, status, faculty_id FROM consultation WHERE id=$new_id");
        $consultation = $result->fetch_assoc();
        echo "✓ Verification: ID={$consultation['id']}, Status={$consultation['status']}, Faculty ID={$consultation['faculty_id']}\n";
    } else {
        echo "✗ Failed to create test consultation: " . $conn->error . "\n";
    }
} else {
    echo "✓ Scheduled consultations already exist for faculty ID 1\n";
}

$conn->close();
?>
