<?php
include('db_connect.php');

$sql = "
CREATE TABLE `subject_teachers` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `subject_id` int(30) NOT NULL,
  `teacher_id` int(30) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `subject_id` (`subject_id`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `subject_teachers_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subject_list` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_teachers_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `faculty_list` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if ($conn->query($sql) === TRUE) {
    echo "Migration successful: subject_teachers table created.\n";
} else {
    echo "Migration failed: " . $conn->error . "\n";
}

$sql2 = "ALTER TABLE `subject_teachers` ADD UNIQUE KEY `unique_subject_teacher` (`subject_id`, `teacher_id`);";

if ($conn->query($sql2) === TRUE) {
    echo "Unique constraint added successfully.\n";
} else {
    echo "Failed to add unique constraint: " . $conn->error . "\n";
}

$conn->close();
?>
