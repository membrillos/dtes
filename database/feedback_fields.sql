-- Add feedback fields to evaluation_list table
ALTER TABLE `evaluation_list` 
ADD COLUMN `strengths` TEXT NULL AFTER `date_taken`,
ADD COLUMN `improvements` TEXT NULL AFTER `strengths`,
ADD COLUMN `comments` TEXT NULL AFTER `improvements`,
ADD COLUMN `overall_satisfaction` INT(1) NULL AFTER `comments`,
ADD COLUMN `recommend` VARCHAR(10) NULL AFTER `overall_satisfaction`;

-- Add indexes for better performance
ALTER TABLE `evaluation_list` 
ADD INDEX `idx_faculty_satisfaction` (`faculty_id`, `overall_satisfaction`),
ADD INDEX `idx_recommend` (`recommend`); 