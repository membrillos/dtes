<?php
include 'db_connect.php';

echo "Creating test consultation for faculty_id 1...\n";

// Insert a test consultation
$query = "INSERT INTO consultation (student_id, subject_id, faculty_id, admin_id, meeting_date, meeting_type, reason, status)
          VALUES (1, 1, 1, 1, '2024-12-20 10:00:00', 'general_consultation', 'Test consultation for verification', 'scheduled')";

if ($conn->query($query) === TRUE) {
    $new_id = $conn->insert_id;
    echo "✅ Test consultation created successfully\n";
    echo "📝 New consultation ID: $new_id\n";

    // Verify the consultation was created
    $result = $conn->query("SELECT id, faculty_id, status FROM consultation WHERE id = $new_id");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "✅ Verification: ID: {$row['id']}, Faculty ID: {$row['faculty_id']}, Status: {$row['status']}\n";
    }
} else {
    echo "❌ Error creating test consultation: " . $conn->error . "\n";
}
?>
