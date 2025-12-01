<?php
include 'db_connect.php';

echo "Available consultations:\n";
$result = $conn->query("SELECT id, faculty_id, status FROM consultation ORDER BY id DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, Faculty ID: {$row['faculty_id']}, Status: {$row['status']}\n";
}
?>
