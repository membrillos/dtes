<?php
include 'db_connect.php';

$name = $_POST['name'];

$sql = "INSERT INTO teachers (name) VALUES (?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $name);

if ($stmt->execute()) {
    echo "Teacher added successfully!";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
