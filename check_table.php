<?php
include 'db_connect.php';

$result = $conn->query("SHOW TABLES LIKE 'subject_teachers'");
if ($result->num_rows > 0) {
    echo "Table 'subject_teachers' exists.\n";
} else {
    echo "Table 'subject_teachers' does not exist.\n";
}

$conn->close();
?>
