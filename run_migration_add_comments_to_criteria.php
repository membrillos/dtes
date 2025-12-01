<?php
include('db_connect.php');

$sql = "ALTER TABLE criteria_list ADD COLUMN comments TEXT NULL;";

if ($conn->query($sql) === TRUE) {
    echo "Migration successful: comments column added to criteria_list table.\n";
} else {
    echo "Migration failed: " . $conn->error . "\n";
}

$conn->close();
?>
