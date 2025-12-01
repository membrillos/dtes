<?php
echo "<h2>📍 File Location Finder</h2>";
echo "<strong>This file location:</strong> " . __FILE__ . "<br>";
echo "<strong>Folder path:</strong> " . __DIR__ . "<br>";
echo "<strong>Web URL to this file:</strong> http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "<br>";

echo "<h3>📁 Files in this folder:</h3>";
$files = scandir(__DIR__);
foreach($files as $file) {
    if($file != "." && $file != "..") {
        $filePath = __DIR__ . '/' . $file;
        $isFile = is_file($filePath) ? "📄" : "📁";
        echo "$isFile $file<br>";
    }
}
?>