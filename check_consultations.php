<?php
// Check consultation records and their statuses
include 'db_connect.php';

echo "Checking consultation records...\n\n";

$result = $conn->query("SELECT id, faculty_id, status, meeting_type, meeting_date FROM consultation ORDER BY id");
if ($result) {
    echo "Found " . $result->num_rows . " consultation records:\n";
    echo "ID | Faculty ID | Status | Type | Date\n";
    echo "---|------------|--------|------|------\n";

    while ($row = $result->fetch_assoc()) {
        echo "{$row['id']} | {$row['faculty_id']} | {$row['status']} | {$row['meeting_type']} | {$row['meeting_date']}\n";
    }
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
