<?php
// Final verification test for the accept/decline functionality
echo "=== FINAL VERIFICATION TEST ===\n\n";

// Start session
session_start();
$_SESSION['login_id'] = 1;

// Test 1: Check if update_consultation.php exists and is accessible
echo "1. Checking if update_consultation.php exists...\n";
if (file_exists('faculty/update_consultation.php')) {
    echo "   ✅ File exists\n";
} else {
    echo "   ❌ File not found\n";
    exit;
}

// Test 2: Check if consultations.php exists
echo "2. Checking if consultations.php exists...\n";
if (file_exists('faculty/consultations.php')) {
    echo "   ✅ File exists\n";
} else {
    echo "   ❌ File not found\n";
    exit;
}

// Test 3: Test database connection
echo "3. Testing database connection...\n";
try {
    include 'db_connect.php';
    if ($conn) {
        echo "   ✅ Database connection successful\n";

        // Check if consultation table exists
        $result = $conn->query("SHOW TABLES LIKE 'consultation'");
        if ($result->num_rows > 0) {
            echo "   ✅ Consultation table exists\n";
        } else {
            echo "   ❌ Consultation table not found\n";
        }
    } else {
        echo "   ❌ Database connection failed\n";
    }
} catch (Exception $e) {
    echo "   ❌ Database error: " . $e->getMessage() . "\n";
}

// Test 4: Test with the specific consultation ID we created
echo "4. Testing with consultation ID 10 (faculty_id 1, scheduled)...\n";

    // Test 5: Test the accept functionality
    echo "5. Testing accept functionality...\n";
    $_POST = [
        'faculty_id' => 1,
        'id' => 10,
        'action' => 'accept'
    ];
    $_SERVER['REQUEST_METHOD'] = 'POST';

    ob_start();
    include 'faculty/update_consultation.php';
    $output = ob_get_clean();

    $response = json_decode($output, true);
    if ($response && $response['success']) {
        echo "   ✅ Accept functionality working\n";
        echo "   📝 New status: " . $response['new_status'] . "\n";
    } else {
        echo "   ❌ Accept functionality failed\n";
        echo "   📝 Response: " . $output . "\n";
    }

    // Test 6: Test the decline functionality
    echo "6. Testing decline functionality...\n";
    $_POST = [
        'faculty_id' => 1,
        'id' => 10,
        'action' => 'cancel'
    ];

    ob_start();
    include 'faculty/update_consultation.php';
    $output = ob_get_clean();

    $response = json_decode($output, true);
    if ($response && $response['success']) {
        echo "   ✅ Decline functionality working\n";
        echo "   📝 New status: " . $response['new_status'] . "\n";
    } else {
        echo "   ❌ Decline functionality failed\n";
        echo "   📝 Response: " . $output . "\n";
    }

echo "\n=== TEST COMPLETE ===\n";
echo "If all tests passed with ✅, the accept/decline buttons should be working correctly.\n";
?>
