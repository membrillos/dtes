<?php
echo "<h3>File Location Finder</h3>";
echo "This file: " . __FILE__ . "<br>";
echo "This folder: " . __DIR__ . "<br>";
echo "Web URL: http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "<br>";

// List all files in this folder
echo "<h4>Files in this folder:</h4>";
$files = scandir(__DIR__);
foreach($files as $file) {
    if($file != "." && $file != "..") {
        echo "- $file<br>";
    }
}
?>