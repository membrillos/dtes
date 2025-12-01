<?php
// Test AJAX call simulation for consultation system
echo "Testing consultation AJAX functionality...\n\n";

// Start session
session_start();
$_SESSION['login_id'] = 1;

// Test 1: Test database connection
echo "1. Testing database connection...\n";
try {
    include 'db_connect.php';
    echo "✓ Database connection successful\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    exit;
}

// Test 2: Check if consultation table exists and has data
echo "\n2. Checking consultation table...\n";
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM consultation");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "✓ Consultation table exists with " . $row['count'] . " records\n";
    } else {
        echo "✗ Cannot access consultation table\n";
    }
} catch (Exception $e) {
    echo "✗ Error accessing consultation table: " . $e->getMessage() . "\n";
}

// Test 3: Test update_consultation.php with proper POST data
echo "\n3. Testing update_consultation.php with POST data...\n";
$_POST = [
    'faculty_id' => 1,
    'id' => 1,
    'action' => 'accept'
];
$_SERVER['REQUEST_METHOD'] = 'POST';

try {
    ob_start();
    include 'faculty/update_consultation.php';
    $output = ob_get_clean();
    $response = json_decode($output, true);

    if ($response && isset($response['success'])) {
        if ($response['success']) {
            echo "✓ update_consultation.php executed successfully\n";
            echo "  Response: " . $response['message'] . "\n";
        } else {
            echo "✗ update_consultation.php returned error: " . $response['message'] . "\n";
        }
    } else {
        echo "✗ update_consultation.php did not return valid JSON\n";
        echo "  Raw output: " . $output . "\n";
    }
} catch (Exception $e) {
    echo "✗ update_consultation.php threw exception: " . $e->getMessage() . "\n";
}

echo "\nTest completed.\n";
?>
