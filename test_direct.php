<?php
// Direct test of update_consultation.php
echo "Testing update_consultation.php directly...\n\n";

// Simulate POST data
$_POST = [
    'id' => '5',
    'action' => 'accept',
    'faculty_id' => '1'
];

// Simulate server environment
$_SERVER['REQUEST_METHOD'] = 'POST';

// Include the file
include 'faculty/update_consultation.php';
?>
