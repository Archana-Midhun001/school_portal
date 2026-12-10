CREATE DATABASE IF NOT EXISTS arsha_school_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE arsha_school_db;

CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(50) NOT NULL
);

INSERT INTO classes (class_name) VALUES
('Class 1'), ('Class 2'), ('Class 3'), ('Class 4'),
('Class 5'), ('Class 6'), ('Class 7'), ('Class 8');

CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(10) NOT NULL,
    subject_name VARCHAR(100) NOT NULL
);

INSERT INTO subjects (subject_code, subject_name) VALUES
('ENG', 'English'),
('MAL', 'Malayalam'),
('HIN', 'Hindi'),
('GS', 'General Science'),
('SS', 'Social Science'),
('MATH', 'Mathematics'),
('CS', 'Computer Science');

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student') NOT NULL DEFAULT 'student',
    class_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
);

-- Default Admin: username = admin | password = password123
INSERT INTO users (full_name, username, password, role, class_id) VALUES
('School Admin', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL);

-- Sample Student (Class 1): username = stu01 | password = password123
INSERT INTO users (full_name, username, password, role, class_id) VALUES
('Arsha Student 1', 'stu01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1);

CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    chapter_number INT NOT NULL,
    lesson_code VARCHAR(20) NOT NULL DEFAULT '1.1',
    chapter_title VARCHAR(255) NOT NULL,
    video_type ENUM('upload', 'youtube') NOT NULL DEFAULT 'upload',
    video_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_subject_lesson_code (class_id, subject_id, lesson_code),
    KEY idx_class_subject_chapter (class_id, subject_id, chapter_number),
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    username VARCHAR(60) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_user_time (ip_address, username, attempted_at)
);
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(25) NULL,
    topic VARCHAR(100) NOT NULL DEFAULT 'General Inquiry',
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_created (created_at)
);
