<?php
include('db_connect.php');

$sql = "ALTER TABLE consultation MODIFY COLUMN status ENUM('scheduled', 'accepted', 'confirmed', 'attended', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled';";

if ($conn->query($sql) === TRUE) {
    echo "Migration successful: Status column updated with new ENUM values.\n";
} else {
    echo "Migration failed: " . $conn->error . "\n";
}

$conn->close();
?>
