CREATE DATABASE IF NOT EXISTS student_guidance_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE student_guidance_system;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  full_name VARCHAR(150) NOT NULL,
  birthday DATE NOT NULL,
  sex VARCHAR(20) NOT NULL,
  grade_section VARCHAR(100) NOT NULL,
  lrn VARCHAR(50) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS guidance_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  user_id INT NULL,
  note TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_guidance_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  CONSTRAINT fk_guidance_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO users (username, password_hash, role, created_at)
VALUES (
  'admin',
  '$2y$10$YI9r5p9gS6NnJg5hNfB4uO2q3E1QK4K3mNQK5yW6c5Qy5O9p8h7hG',
  'admin',
  NOW()
)
ON DUPLICATE KEY UPDATE username = username;
