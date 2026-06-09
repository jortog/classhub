-- ============================================================
-- ClassHub v2 - Classroom Management System
-- Polytechnic University of the Philippines · COMP 018
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
CREATE DATABASE IF NOT EXISTS `classhub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `classhub`;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `user_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(60)  NOT NULL,
  `last_name`  VARCHAR(60)  NOT NULL,
  `email`      VARCHAR(120) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `avatar`     VARCHAR(255) NULL DEFAULT NULL,
  `bio`        TEXT         NULL DEFAULT NULL,
  `phone`      VARCHAR(30)  NULL DEFAULT NULL,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: classrooms
-- ============================================================
CREATE TABLE IF NOT EXISTS `classrooms` (
  `classroom_id`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `code`          VARCHAR(10)  NOT NULL UNIQUE COMMENT 'Join code',
  `description`   TEXT         NULL DEFAULT NULL,
  `subject_code`  VARCHAR(30)  NULL DEFAULT NULL,
  `schedule`      VARCHAR(100) NULL DEFAULT NULL,
  `room`          VARCHAR(60)  NULL DEFAULT NULL,
  `color`         VARCHAR(7)   NOT NULL DEFAULT '#2563EB',
  `created_by`    INT UNSIGNED NOT NULL,
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`classroom_id`),
  UNIQUE KEY `uq_code` (`code`),
  KEY `idx_created_by` (`created_by`),
  CONSTRAINT `fk_classroom_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: classroom_members
-- role: Admin = full control, Member = view/submit only
-- ============================================================
CREATE TABLE IF NOT EXISTS `classroom_members` (
  `member_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `classroom_id` INT UNSIGNED NOT NULL,
  `user_id`      INT UNSIGNED NOT NULL,
  `role`         ENUM('Admin','Member') NOT NULL DEFAULT 'Member',
  `joined_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `uq_membership` (`classroom_id`, `user_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_member_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_member_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: assignments
-- ============================================================
CREATE TABLE IF NOT EXISTS `assignments` (
  `assignment_id` INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `classroom_id`  INT UNSIGNED  NOT NULL,
  `title`         VARCHAR(200)  NOT NULL,
  `description`   TEXT          NULL DEFAULT NULL,
  `deadline`      DATETIME      NOT NULL,
  `max_points`    DECIMAL(6,2)  NOT NULL DEFAULT 100,
  `attachment`    VARCHAR(255)  NULL DEFAULT NULL,
  `status`        ENUM('Draft','Published','Closed') NOT NULL DEFAULT 'Published',
  `created_by`    INT UNSIGNED  NOT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`),
  KEY `idx_classroom` (`classroom_id`),
  CONSTRAINT `fk_assignment_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assignment_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: submissions
-- ============================================================
CREATE TABLE IF NOT EXISTS `submissions` (
  `submission_id`   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `assignment_id`   INT UNSIGNED  NOT NULL,
  `user_id`         INT UNSIGNED  NOT NULL,
  `file_path`       VARCHAR(255)  NULL DEFAULT NULL,
  `original_name`   VARCHAR(255)  NULL DEFAULT NULL,
  `submission_date` DATETIME      NULL DEFAULT NULL,
  `status`          ENUM('Pending','Submitted','Late','Graded') NOT NULL DEFAULT 'Pending',
  `grade`           DECIMAL(6,2)  NULL DEFAULT NULL,
  `feedback`        TEXT          NULL DEFAULT NULL,
  PRIMARY KEY (`submission_id`),
  UNIQUE KEY `uq_submission` (`assignment_id`, `user_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_submission_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`assignment_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_submission_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: announcements
-- ============================================================
CREATE TABLE IF NOT EXISTS `announcements` (
  `announcement_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `classroom_id`    INT UNSIGNED NOT NULL,
  `title`           VARCHAR(200) NOT NULL,
  `content`         TEXT         NOT NULL,
  `is_pinned`       TINYINT(1)   NOT NULL DEFAULT 0,
  `posted_by`       INT UNSIGNED NOT NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_classroom` (`classroom_id`),
  CONSTRAINT `fk_announcement_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: groups
-- ============================================================
CREATE TABLE IF NOT EXISTS `groups` (
  `group_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `classroom_id` INT UNSIGNED NOT NULL,
  `group_name`  VARCHAR(100) NOT NULL,
  `description` TEXT         NULL DEFAULT NULL,
  `created_by`  INT UNSIGNED NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`group_id`),
  KEY `idx_classroom` (`classroom_id`),
  CONSTRAINT `fk_group_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: group_members
-- ============================================================
CREATE TABLE IF NOT EXISTS `group_members` (
  `group_member_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`        INT UNSIGNED NOT NULL,
  `user_id`         INT UNSIGNED NOT NULL,
  `joined_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`group_member_id`),
  UNIQUE KEY `uq_group_member` (`group_id`, `user_id`),
  CONSTRAINT `fk_gm_group`
    FOREIGN KEY (`group_id`) REFERENCES `groups` (`group_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gm_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: notifications
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `type`            VARCHAR(30)  NOT NULL DEFAULT 'info',
  `title`           VARCHAR(200) NOT NULL,
  `message`         TEXT         NOT NULL,
  `link`            VARCHAR(255) NULL DEFAULT NULL,
  `is_read`         TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_notif_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Demo users (password: Admin@123 for all)
INSERT INTO `users` (`first_name`, `last_name`, `email`, `password`) VALUES
('John', 'Ramiro',   'john@classhub.edu',   '$2b$10$S4.ltNCpgDJ3.wBfyfFBy.A2aPGiRMbzrZ1tu4OTj7rIF7cjAjZQq'),
('Angel', 'Fajardo', 'angel@classhub.edu',  '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK'),
('Marco', 'Reyes',   'marco@classhub.edu',  '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK'),
('Sofia', 'Cruz',    'sofia@classhub.edu',  '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK'),
('Carl',  'Melegrito','carl@classhub.edu',  '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK');

-- Demo classrooms
INSERT INTO `classrooms` (`name`, `code`, `description`, `subject_code`, `schedule`, `room`, `color`, `created_by`) VALUES
('Web Development',                    'COMP016A', 'Web design and development using modern technologies.',                       'COMP 016', 'M/TH 04:30PM-07:30PM', 'S501', '#2563EB', 1),
('Information Assurance and Security', 'COMP020B', 'Principles of information security, risk management, and data protection.',  'COMP 020', 'T/F 10:30AM-01:30PM',  'S502', '#7C3AED', 1),
('Software Engineering 1',             'COMP021C', 'Software development lifecycle, design patterns, and project management.',   'COMP 021', 'T/S 01:30PM-04:30PM',  'S503', '#0891B2', 1),
('Data Mining',                        'COMP035D', 'Data analysis, pattern recognition, and machine learning fundamentals.',     'COMP 035', 'S/S 07:30AM-10:30AM',  'S504', '#059669', 1),
('Introduction to Artificial Intelligence','COSC304E','Fundamentals of AI, search algorithms, and intelligent systems.',        'COSC 304', 'M/TH 10:30AM-01:30PM', 'S505', '#DC2626', 1);

-- John is Admin of all classrooms
INSERT INTO `classroom_members` (`classroom_id`, `user_id`, `role`) VALUES
(1,1,'Admin'),(2,1,'Admin'),(3,1,'Admin'),(4,1,'Admin'),(5,1,'Admin'),
(1,2,'Member'),(1,3,'Member'),(1,4,'Member'),(1,5,'Member'),
(2,2,'Member'),(2,3,'Member'),(2,4,'Member'),
(3,2,'Member'),(3,5,'Member'),
(4,3,'Member'),(4,4,'Member'),
(5,2,'Member'),(5,3,'Member'),(5,4,'Member'),(5,5,'Member');

-- Demo assignments
INSERT INTO `assignments` (`classroom_id`, `title`, `description`, `deadline`, `max_points`, `status`, `created_by`) VALUES
(1, 'HTML/CSS Portfolio Page',    'Create a personal portfolio page using HTML and CSS.',                 DATE_ADD(NOW(), INTERVAL 7 DAY),  100, 'Published', 1),
(1, 'JavaScript Calculator',      'Build a functional calculator using vanilla JavaScript.',              DATE_ADD(NOW(), INTERVAL 14 DAY), 100, 'Published', 1),
(2, 'Security Risk Assessment',   'Identify and analyze security risks in a given scenario.',             DATE_ADD(NOW(), INTERVAL 5 DAY),  100, 'Published', 1),
(3, 'UML Diagram',                'Create a complete UML class diagram for a library system.',            DATE_ADD(NOW(), INTERVAL 10 DAY), 100, 'Published', 1),
(5, 'AI Search Algorithm Report', 'Implement and compare BFS and DFS search algorithms.',                 DATE_ADD(NOW(), INTERVAL 3 DAY),  100, 'Published', 1);

-- Demo announcements
INSERT INTO `announcements` (`classroom_id`, `title`, `content`, `is_pinned`, `posted_by`) VALUES
(1, 'Welcome to Web Development!',    'Welcome everyone! This classroom will be used for all Web Dev activities. Please check assignments regularly.', 1, 1),
(1, 'Midterm Schedule',               'Midterm exams will be held on June 20. Please review all topics covered so far.',                               0, 1),
(2, 'Lab Activity Next Week',         'We will have a hands-on lab activity next meeting. Bring your laptops.',                                        1, 1),
(5, 'AI Project Groups',              'Project groups have been finalized. Check the Groups tab for your assigned group.',                              0, 1);

-- Demo submissions
INSERT INTO `submissions` (`assignment_id`, `user_id`, `status`, `grade`, `submission_date`) VALUES
(1, 2, 'Graded',    88, NOW()),
(1, 3, 'Submitted', NULL, NOW()),
(2, 2, 'Pending',   NULL, NULL),
(5, 2, 'Graded',    78, NOW());
