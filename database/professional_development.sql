-- Professional Development Table
CREATE TABLE IF NOT EXISTS `professional_development` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(30) NOT NULL,
  `training_title` varchar(255) NOT NULL,
  `training_date` date NOT NULL,
  `duration_hours` int(11) NOT NULL,
  `training_type` enum('workshop','seminar','conference','online_course','certification','other') NOT NULL,
  `status` enum('completed','in_progress','planned') NOT NULL DEFAULT 'completed',
  `description` text,
  `certificate_file` varchar(255),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `faculty_id` (`faculty_id`),
  CONSTRAINT `fk_prof_dev_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty_list` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample data
INSERT INTO `professional_development` (`faculty_id`, `training_title`, `training_date`, `duration_hours`, `training_type`, `status`, `description`) VALUES
(1, 'Effective Teaching Strategies', '2024-01-15', 8, 'workshop', 'completed', 'Workshop on modern teaching methodologies'),
(1, 'Digital Learning Tools', '2024-02-20', 6, 'seminar', 'completed', 'Introduction to digital learning platforms'),
(1, 'Student Assessment Methods', '2024-03-10', 4, 'workshop', 'in_progress', 'Advanced assessment techniques');
