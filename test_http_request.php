<?php
// Test HTTP request to update_consultation.php
echo "Testing HTTP request to update_consultation.php...\n\n";

// Simulate the exact HTTP request that would be made by AJAX
$url = 'http://localhost/eval/faculty/update_consultation.php';
$data = array(
    'id' => '5',
    'action' => 'accept',
    'faculty_id' => '1'
);

// Use curl to simulate the AJAX request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/x-www-form-urlencoded',
    'X-Requested-With: XMLHttpRequest'
));

// Set session cookie if needed
curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . session_id());

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$content_type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

curl_close($ch);

echo "HTTP Status Code: $http_code\n";
echo "Content Type: $content_type\n";
echo "Response:\n";
echo $response . "\n";

// Check if response is valid JSON
$json_data = json_decode($response, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "\n✓ Response is valid JSON\n";
    echo "Success: " . ($json_data['success'] ? 'true' : 'false') . "\n";
    echo "Message: " . $json_data['message'] . "\n";
} else {
    echo "\n✗ Response is not valid JSON\n";
    echo "JSON Error: " . json_last_error_msg() . "\n";
}
?>
