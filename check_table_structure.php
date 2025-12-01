<?php
include 'db_connect.php';

echo "Consultation table structure:\n\n";

$result = $conn->query("DESCRIBE consultation");
while ($row = $result->fetch_assoc()) {
    echo "  {$row['Field']} ({$row['Type']})\n";
}

echo "\nChecking if updated_at column exists...\n";
$result = $conn->query("SHOW COLUMNS FROM consultation LIKE 'updated_at'");
if ($result->num_rows > 0) {
    echo "✓ updated_at column exists\n";
} else {
    echo "✗ updated_at column does not exist\n";
}

$conn->close();
?>
