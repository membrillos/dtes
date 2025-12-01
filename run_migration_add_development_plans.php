<?php
include('db_connect.php');

$sql = "CREATE TABLE IF NOT EXISTS development_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    objectives TEXT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    progress INT DEFAULT 0 CHECK (progress >= 0 AND progress <= 100),
    status ENUM('pending', 'approved', 'rejected', 'in_progress', 'completed') DEFAULT 'pending',
    resources_needed DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (teacher_id) REFERENCES faculty_list(id) ON DELETE CASCADE
);";

if ($conn->query($sql) === TRUE) {
    echo "Migration successful: development_plans table created in evaluation_db.\n";
} else {
    echo "Migration failed: " . $conn->error . "\n";
}

$conn->close();
?>
