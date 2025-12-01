<?php
// Test database connection and consultation table
include 'db_connect.php';

echo "Testing database connection...\n";
if ($conn) {
    echo "✓ Database connection successful\n";

    // Check if consultation table exists
    $result = $conn->query("SHOW TABLES LIKE 'consultation'");
    if ($result->num_rows > 0) {
        echo "✓ Consultation table exists\n";

        // Check table structure
        $result = $conn->query("DESCRIBE consultation");
        echo "✓ Consultation table structure:\n";
        while ($row = $result->fetch_assoc()) {
            echo "  - {$row['Field']} ({$row['Type']})\n";
        }

        // Check if there are any consultation records
        $result = $conn->query("SELECT COUNT(*) as count FROM consultation");
        $row = $result->fetch_assoc();
        echo "✓ Total consultation records: {$row['count']}\n";

    } else {
        echo "✗ Consultation table does not exist\n";
    }
} else {
    echo "✗ Database connection failed\n";
}

$conn->close();
?>
