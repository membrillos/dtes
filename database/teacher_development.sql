-- Database schema for teacher_development

CREATE DATABASE IF NOT EXISTS teacher_development;

USE teacher_development;

-- Table for teachers
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table for development_plans
CREATE TABLE IF NOT EXISTS development_plans (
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
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);

-- Insert sample data for teachers
INSERT INTO teachers (name, email) VALUES
('John Doe', 'john.doe@example.com'),
('Jane Smith', 'jane.smith@example.com'),
('Bob Johnson', 'bob.johnson@example.com');

-- Insert sample data for development_plans
INSERT INTO development_plans (teacher_id, objectives, start_date, end_date, progress, status, resources_needed) VALUES
(1, 'Improve classroom management skills through workshops and peer observations.', '2023-09-01', '2023-12-31', 50, 'in_progress', 500.00),
(2, 'Develop advanced teaching strategies for STEM subjects.', '2023-10-01', '2024-01-31', 25, 'pending', 750.00),
(3, 'Enhance student engagement through technology integration.', '2023-08-01', '2023-11-30', 75, 'approved', 300.00);
