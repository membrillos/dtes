<?php
// Test the decline functionality with the test consultation
echo "Testing decline functionality with consultation ID 9...\n\n";

// Start session
session_start();
$_SESSION['login_id'] = 1;

// Set up POST data
$_POST = [
    'faculty_id' => 1,
    'id' => 9, // The test consultation
    'action' => 'cancel'
];
$_SERVER['REQUEST_METHOD'] = 'POST';

// Capture output
ob_start();
include 'faculty/update_consultation.php';
$output = ob_get_clean();

// Try to decode JSON response
$response = json_decode($output, true);

if ($response) {
    echo "Response received:\n";
    echo "Success: " . ($response['success'] ? 'Yes' : 'No') . "\n";
    echo "Message: " . $response['message'] . "\n";
    if (isset($response['new_status'])) {
        echo "New Status: " . $response['new_status'] . "\n";
    }
    if (isset($response['consultation_id'])) {
        echo "Consultation ID: " . $response['consultation_id'] . "\n";
    }
} else {
    echo "Failed to decode JSON response. Raw output:\n";
    echo $output . "\n";
}
?>
