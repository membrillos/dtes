<?php
include 'db_connect.php';

echo "Consultations for Faculty ID 1:\n";
$result = $conn->query("SELECT id, faculty_id, status FROM consultation WHERE faculty_id = 1 ORDER BY id DESC");
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, Status: {$row['status']}\n";
}
?>
