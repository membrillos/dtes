<?php
include 'db_connect.php';

echo "Database connection test:\n";
if ($conn->connect_error) {
    echo "Connection failed: " . $conn->connect_error . "\n";
} else {
    echo "Connection successful\n";
}

echo "\nChecking tables:\n";
$tables = ['development_plans', 'faculty_list', 'consultation_request', 'evaluation_list'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    echo "$table: " . ($result->num_rows > 0 ? 'EXISTS' : 'MISSING') . "\n";
}

echo "\nChecking development_plans structure:\n";
$result = $conn->query("SHOW TABLES LIKE 'development_plans'");
if ($result->num_rows > 0) {
    $columns = $conn->query("DESCRIBE development_plans");
    while ($row = $columns->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "Table development_plans does not exist\n";
}

$conn->close();
?> 