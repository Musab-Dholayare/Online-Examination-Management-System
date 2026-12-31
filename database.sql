-- Online Examination System - database schema + sample data
CREATE DATABASE IF NOT EXISTS exam_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE exam_system;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  sex ENUM('Male','Female') NOT NULL,
  username VARCHAR(20) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  profile_picture VARCHAR(255) DEFAULT NULL,
  user_type ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
  status ENUM('active','not active') NOT NULL DEFAULT 'not active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE exams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  duration_minutes INT NOT NULL DEFAULT 10,
  pass_mark INT NOT NULL DEFAULT 50,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  question_text TEXT NOT NULL,
  option_a VARCHAR(255) NOT NULL,
  option_b VARCHAR(255) NOT NULL,
  option_c VARCHAR(255) NOT NULL,
  option_d VARCHAR(255) NOT NULL,
  correct_option ENUM('A','B','C','D') NOT NULL,
  FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  exam_id INT NOT NULL,
  score INT NOT NULL,
  total INT NOT NULL,
  percentage DECIMAL(5,2) NOT NULL,
  passed TINYINT(1) NOT NULL,
  taken_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_attempt (user_id, exam_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default admin: username "admin", password "Admin@123" (change after first login)
INSERT INTO users (first_name,last_name,sex,username,password,phone,email,user_type,status)
VALUES ('System','Admin','Male','admin','$2y$10$r0PCcG5kcbKWaafTyuSL5u/P8ByRNPGaYS0jEWOGZl3rH/wZN1OpS','+252610000000','admin@example.com','admin','active');

INSERT INTO exams (title,description,duration_minutes,pass_mark,status,created_by)
VALUES ('Web Basics Quiz','Short quiz on HTML, PHP and MySQL basics.',5,50,'active',1);

INSERT INTO questions (exam_id,question_text,option_a,option_b,option_c,option_d,correct_option) VALUES
(1,'What does PHP stand for?','Personal Home Page','PHP: Hypertext Preprocessor','Private HTML Processor','Program Host Page','B'),
(1,'Which SQL statement removes rows from a table?','REMOVE','DROP ROW','DELETE','CUT','C'),
(1,'Which superglobal stores session data in PHP?','$_COOKIE','$_SESSION','$_POST','$_FILES','B');

INSERT INTO announcements (title,body) VALUES
('Welcome','Welcome to the Online Examination System. Register, wait for activation, then log in to take your exams.');
