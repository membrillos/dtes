-- Consultation table for faculty meetings
CREATE TABLE IF NOT EXISTS `consultation` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `student_id` INT(30) NOT NULL,
  `subject_id`INT(30) NOT NULL,
  `faculty_id` int(30) NOT NULL,
  `admin_id` int(30) NOT NULL,
  `meeting_date` datetime NOT NULL,
  `meeting_type` enum('performance_review','improvement_planning','general_consultation') NOT NULL,
  `reason` text NOT NULL,
  `evaluation_data` text,
  `status` enum('scheduled','accepted','confirmed','attended','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `notes` text,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `faculty_id` (`faculty_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `consultation_faculty_fk` FOREIGN KEY (`faculty_id`) REFERENCES `faculty_list` (`id`) ON DELETE CASCADE,
  CONSTRAINT `consultation_admin_fk` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample consultation data (optional)
INSERT INTO `consultation` (`faculty_id`, `admin_id`, `meeting_date`, `meeting_type`, `reason`, `status`) VALUES
(1, 1, '2024-01-15 09:00:00', 'performance_review', 'Performance consultation meeting scheduled for George Wilson based on evaluation results. This meeting will focus on discussing areas for improvement and developing an action plan for enhanced teaching effectiveness.', 'scheduled'); 