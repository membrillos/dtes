-- Development Plans Table
CREATE TABLE IF NOT EXISTS `development_plans` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(30) NOT NULL,
  `plan_title` varchar(255) NOT NULL,
  `category` enum('teaching_methods','student_engagement','assessment_techniques','technology_integration','classroom_management','subject_knowledge','communication_skills','professional_development') NOT NULL,
  `priority` enum('high','medium','low') NOT NULL DEFAULT 'medium',
  `target_date` date NOT NULL,
  `description` text NOT NULL,
  `action_steps` text,
  `success_criteria` text,
  `status` enum('planned','in_progress','completed') NOT NULL DEFAULT 'planned',
  `progress` int(3) NOT NULL DEFAULT 0,
  `evaluation_related` tinyint(1) NOT NULL DEFAULT 0,
  `consultation_related` tinyint(1) NOT NULL DEFAULT 0,
  `progress_notes` text,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `faculty_id` (`faculty_id`),
  KEY `category` (`category`),
  KEY `priority` (`priority`),
  KEY `status` (`status`),
  CONSTRAINT `fk_dev_plans_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculty_list` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample development plan data
INSERT INTO `development_plans` (`faculty_id`, `plan_title`, `category`, `priority`, `target_date`, `description`, `action_steps`, `success_criteria`, `status`, `progress`) VALUES
(1, 'Improve Student Engagement Techniques', 'student_engagement', 'high', '2024-06-30', 'Develop and implement more interactive teaching methods to increase student participation and engagement in class discussions.', '1. Research active learning strategies\n2. Attend workshop on student engagement\n3. Implement group activities\n4. Monitor student participation levels', 'Increased student participation in class discussions, higher attendance rates, positive student feedback', 'in_progress', 60),
(1, 'Enhance Assessment Methods', 'assessment_techniques', 'medium', '2024-08-15', 'Learn and implement alternative assessment methods beyond traditional exams to better evaluate student learning.', '1. Study formative assessment techniques\n2. Design project-based assessments\n3. Create rubrics for evaluation\n4. Pilot new assessment methods', 'Diverse assessment portfolio, improved student learning outcomes, better understanding of student progress', 'planned', 0),
(1, 'Technology Integration in Teaching', 'technology_integration', 'medium', '2024-07-30', 'Integrate more digital tools and online resources into teaching to enhance learning experience.', '1. Research educational technology tools\n2. Attend technology training sessions\n3. Implement digital resources in lessons\n4. Evaluate effectiveness', 'Successful integration of 3+ digital tools, improved student engagement with technology, positive feedback on digital learning', 'planned', 0);
