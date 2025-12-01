<?php
// Test file to verify consultation system fixes
echo "Testing consultation system fixes...\n\n";

// Test 1: Check if database connection works
echo "1. Testing database connection...\n";
try {
    include 'db_connect.php';
    echo "✓ Database connection successful\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
}

// Test 2: Check session handling
echo "\n2. Testing session handling...\n";
session_start();
if (isset($_SESSION['login_id'])) {
    echo "✓ Session exists with login_id: " . $_SESSION['login_id'] . "\n";
} else {
    echo "ℹ Session exists but no login_id set\n";
    $_SESSION['login_id'] = 1; // Set a test value
    echo "✓ Set test login_id: " . $_SESSION['login_id'] . "\n";
}

// Test 3: Test update_consultation.php directly
echo "\n3. Testing update_consultation.php directly...\n";
$_POST = [
    'faculty_id' => 1,
    'id' => 1,
    'action' => 'accept'
];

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
