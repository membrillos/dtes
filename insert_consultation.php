<?php
include 'db_connect.php';

$query = "INSERT INTO `consultation` (`faculty_id`, `admin_id`, `meeting_date`, `meeting_type`, `reason`, `status`) VALUES (1, 1, '2024-01-15 09:00:00', 'performance_review', 'Performance consultation meeting scheduled for George Wilson based on evaluation results. This meeting will focus on discussing areas for improvement and developing an action plan for enhanced teaching effectiveness.', 'scheduled')";

if ($conn->query($query) === TRUE) {
    echo "Consultation inserted successfully.";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
