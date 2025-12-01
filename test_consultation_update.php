<?php
// Test the consultation update functionality
session_start();
$_SESSION['login_id'] = 1; // Set a test faculty ID

include 'db_connect.php';

echo "Testing consultation update functionality...\n\n";

// Test 1: Check if we can connect to database
if ($conn) {
    echo "✓ Database connection successful\n";

    // Test 2: Check if consultation table exists and has data
    $result = $conn->query("SELECT COUNT(*) as count FROM consultation");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "✓ Consultation table accessible, total records: {$row['count']}\n";

        // Test 3: Get a sample consultation record
        $result = $conn->query("SELECT id, status, faculty_id FROM consultation LIMIT 1");
        if ($result && $result->num_rows > 0) {
            $consultation = $result->fetch_assoc();
            echo "✓ Sample consultation found: ID={$consultation['id']}, Status={$consultation['status']}, Faculty ID={$consultation['faculty_id']}\n";

            // Test 4: Try to update the consultation status
            $test_id = $consultation['id'];
            $stmt = $conn->prepare("UPDATE consultation SET status = 'accepted' WHERE id = ? AND faculty_id = ?");
            $faculty_id = 1;
            $stmt->bind_param("ii", $test_id, $faculty_id);

            if ($stmt->execute()) {
                echo "✓ Consultation update successful\n";

                // Verify the update
                $stmt = $conn->prepare("SELECT status FROM consultation WHERE id = ?");
                $stmt->bind_param("i", $test_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $updated = $result->fetch_assoc();
                echo "✓ Updated status: {$updated['status']}\n";

                // Reset to original status for testing
                $original_status = $consultation['status'];
                $stmt = $conn->prepare("UPDATE consultation SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $original_status, $test_id);
                $stmt->execute();
                echo "✓ Reset to original status: $original_status\n";
            } else {
                echo "✗ Consultation update failed: " . $conn->error . "\n";
            }
        } else {
            echo "✗ No consultation records found for testing\n";
        }
    } else {
        echo "✗ Cannot access consultation table: " . $conn->error . "\n";
    }
} else {
    echo "✗ Database connection failed\n";
}

$conn->close();
?>
