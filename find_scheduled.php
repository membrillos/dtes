<?php
include 'db_connect.php';

echo "Finding scheduled consultations for faculty ID 1...\n\n";

$result = $conn->query("SELECT id, status, faculty_id FROM consultation WHERE status='scheduled' AND faculty_id=1");
$found = false;
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, Status: {$row['status']}, Faculty ID: {$row['faculty_id']}\n";
    $found = true;
}

if (!$found) {
    echo "No scheduled consultations found for faculty ID 1.\n";
    echo "Available consultations for faculty ID 1:\n";
    $result = $conn->query("SELECT id, status, faculty_id FROM consultation WHERE faculty_id=1");
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']}, Status: {$row['status']}, Faculty ID: {$row['faculty_id']}\n";
    }
}

$conn->close();
?>
