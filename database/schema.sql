-- ClassHub schema. One classroom represents one student section, with
-- semester-scoped courses, schedules, assignments, announcements, and groups.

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
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Classroom sections.
CREATE TABLE IF NOT EXISTS `classrooms` (
  `classroom_id`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `code`          VARCHAR(10)  NOT NULL UNIQUE COMMENT 'Join code for the whole section',
  `description`   TEXT         NULL DEFAULT NULL,
  `section_code`  VARCHAR(50)  NOT NULL COMMENT 'Example: BSCS 3-1',
  `program_code`  VARCHAR(30)  NULL DEFAULT NULL COMMENT 'Example: BSCS',
  `year_level`    TINYINT UNSIGNED NULL DEFAULT NULL,
  `block`         VARCHAR(20)  NULL DEFAULT NULL,
  `color`         VARCHAR(7)   NOT NULL DEFAULT '#2563EB',
  `created_by`    INT UNSIGNED NOT NULL,
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`classroom_id`),
  UNIQUE KEY `uq_code` (`code`),
  KEY `idx_section` (`section_code`),
  KEY `idx_created_by` (`created_by`),
  CONSTRAINT `fk_classroom_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Semester containers for a section.
CREATE TABLE IF NOT EXISTS `classroom_semesters` (
  `semester_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `classroom_id`  INT UNSIGNED NOT NULL,
  `term_order`    TINYINT UNSIGNED NOT NULL COMMENT '1 = 1st Semester, 2 = 2nd Semester',
  `term_name`     VARCHAR(40) NOT NULL,
  `is_current`    TINYINT(1)  NOT NULL DEFAULT 0,
  `created_at`    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`semester_id`),
  UNIQUE KEY `uq_classroom_term` (`classroom_id`, `term_order`),
  KEY `idx_current` (`classroom_id`, `is_current`),
  CONSTRAINT `fk_semester_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Subject/course offerings inside a semester.
CREATE TABLE IF NOT EXISTS `classroom_courses` (
  `course_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `semester_id`  INT UNSIGNED NOT NULL,
  `subject_code` VARCHAR(30)  NOT NULL,
  `description`  VARCHAR(200) NOT NULL,
  `faculty`      VARCHAR(120) NULL DEFAULT NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `uq_semester_subject` (`semester_id`, `subject_code`),
  KEY `idx_subject_code` (`subject_code`),
  CONSTRAINT `fk_course_semester`
    FOREIGN KEY (`semester_id`) REFERENCES `classroom_semesters` (`semester_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Individual course meeting times.
CREATE TABLE IF NOT EXISTS `course_schedules` (
  `schedule_id`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id`    INT UNSIGNED NOT NULL,
  `day_of_week`  ENUM('SU','M','T','W','TH','F','S') NOT NULL,
  `start_time`   TIME NOT NULL,
  `end_time`     TIME NULL DEFAULT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`schedule_id`),
  KEY `idx_course` (`course_id`),
  CONSTRAINT `fk_schedule_course`
    FOREIGN KEY (`course_id`) REFERENCES `classroom_courses` (`course_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Section membership. Admins manage classroom operations; members do their own work.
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

-- Assignments are shared to-do items. Members track their own done state.
CREATE TABLE IF NOT EXISTS `assignments` (
  `assignment_id` INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `classroom_id`  INT UNSIGNED  NOT NULL,
  `semester_id`   INT UNSIGNED  NULL DEFAULT NULL,
  `course_id`     INT UNSIGNED  NULL DEFAULT NULL,
  `title`         VARCHAR(200)  NOT NULL,
  `description`   TEXT          NULL DEFAULT NULL,
  `deadline`      DATETIME      NOT NULL,
  `status`        ENUM('Draft','Published','Closed') NOT NULL DEFAULT 'Published',
  `created_by`    INT UNSIGNED  NOT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`),
  KEY `idx_classroom` (`classroom_id`),
  KEY `idx_semester` (`semester_id`),
  KEY `idx_course` (`course_id`),
  CONSTRAINT `fk_assignment_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assignment_semester`
    FOREIGN KEY (`semester_id`) REFERENCES `classroom_semesters` (`semester_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_assignment_course`
    FOREIGN KEY (`course_id`) REFERENCES `classroom_courses` (`course_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_assignment_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per member who marked an assignment done.
CREATE TABLE IF NOT EXISTS `assignment_completions` (
  `completion_id`   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `assignment_id`   INT UNSIGNED  NOT NULL,
  `user_id`         INT UNSIGNED  NOT NULL,
  `completed_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`completion_id`),
  UNIQUE KEY `uq_completion` (`assignment_id`, `user_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_completion_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`assignment_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_completion_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Classroom announcements.
CREATE TABLE IF NOT EXISTS `announcements` (
  `announcement_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `classroom_id`    INT UNSIGNED NOT NULL,
  `semester_id`     INT UNSIGNED NULL DEFAULT NULL,
  `title`           VARCHAR(200) NOT NULL,
  `content`         TEXT         NOT NULL,
  `posted_by`       INT UNSIGNED NOT NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_classroom` (`classroom_id`),
  KEY `idx_semester` (`semester_id`),
  CONSTRAINT `fk_announcement_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_announcement_semester`
    FOREIGN KEY (`semester_id`) REFERENCES `classroom_semesters` (`semester_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_announcement_poster`
    FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Classroom groups.
CREATE TABLE IF NOT EXISTS `groups` (
  `group_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `classroom_id` INT UNSIGNED NOT NULL,
  `semester_id`  INT UNSIGNED NULL DEFAULT NULL,
  `course_id`    INT UNSIGNED NULL DEFAULT NULL,
  `group_name`  VARCHAR(100) NOT NULL,
  `description` TEXT         NULL DEFAULT NULL,
  `created_by`  INT UNSIGNED NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`group_id`),
  KEY `idx_classroom` (`classroom_id`),
  KEY `idx_semester` (`semester_id`),
  KEY `idx_course` (`course_id`),
  CONSTRAINT `fk_group_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_group_semester`
    FOREIGN KEY (`semester_id`) REFERENCES `classroom_semesters` (`semester_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_group_course`
    FOREIGN KEY (`course_id`) REFERENCES `classroom_courses` (`course_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_group_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Group membership.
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
-- SEED DATA
-- ============================================================

-- Demo users (password: Admin@123 for all)
INSERT INTO `users` (`first_name`, `last_name`, `email`, `password`) VALUES
('John', 'Ramiro',    'john@classhub.edu',  '$2b$10$S4.ltNCpgDJ3.wBfyfFBy.A2aPGiRMbzrZ1tu4OTj7rIF7cjAjZQq'),
('Angel', 'Fajardo',  'angel@classhub.edu', '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK'),
('Marco', 'Reyes',    'marco@classhub.edu', '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK'),
('Sofia', 'Cruz',     'sofia@classhub.edu', '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK'),
('Carl',  'Melegrito','carl@classhub.edu',  '$2b$10$53HjuE0CXP7PPz57TMVpyO4y9OLoWoARY5Hp/bzY2jBvtN.uolBVK');

-- Demo section classroom. Students join this one classroom to access
-- all semester courses below.
INSERT INTO `classrooms` (`name`, `code`, `description`, `section_code`, `program_code`, `year_level`, `block`, `color`, `created_by`) VALUES
('1 - BSCS 3-1', 'BSCS31A', 'Bachelor of Science in Computer Science section workspace. Join once to access every subject for the semester.', 'BSCS 3-1', 'BSCS', 3, '1', '#2563EB', 1);

INSERT INTO `classroom_semesters` (`classroom_id`, `term_order`, `term_name`, `is_current`) VALUES
(1, 1, '1st Semester', 0),
(1, 2, '2nd Semester', 1);

-- Real 2nd semester schedule from the provided BSCS 3-1 sample.
INSERT INTO `classroom_courses` (`semester_id`, `subject_code`, `description`, `faculty`) VALUES
(2, 'COMP 016', 'Web Development', 'ESPARRAGO, YUZEF EZECKIEL'),
(2, 'COMP 020', 'Information Assurance and Security', 'MANDIGMA, JONNIFER'),
(2, 'COMP 021', 'Software Engineering 1', 'SAGUM, JANELLE KYRA'),
(2, 'COMP 035', 'Data Mining', NULL),
(2, 'COSC 304', 'Introduction to Artificial Intelligence', 'SAGUM, RIA'),
(2, 'COSC 305', 'CS Thesis Writing 1', 'FABREGAS, ALETA'),
(2, 'GEED 006', 'Art Appreciation/Pagpapahalaga sa Sining', 'CIELO, GERALD CARL');

-- Per-course meeting times (one row per day/time block). Course ids 1-7
-- correspond to the 2nd-semester courses inserted just above.
INSERT INTO `course_schedules` (`course_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(1, 'M',  '16:30:00', '19:30:00'),
(1, 'TH', '15:00:00', '17:00:00'),
(2, 'T',  '10:30:00', '13:30:00'),
(2, 'F',  '13:30:00', '15:30:00'),
(3, 'T',  '13:30:00', '16:30:00'),
(3, 'S',  '13:30:00', '15:30:00'),
(4, 'S',  '07:30:00', '10:30:00'),
(4, 'S',  '10:30:00', '12:30:00'),
(5, 'M',  '10:30:00', '13:30:00'),
(5, 'TH', '10:30:00', '12:30:00'),
(6, 'T',  '18:00:00', '21:00:00'),
(6, 'F',  '18:00:00', '20:00:00'),
(7, 'TH', '18:00:00', '21:00:00');

-- John is Admin of the section classroom; demo students join once.
INSERT INTO `classroom_members` (`classroom_id`, `user_id`, `role`) VALUES
(1,1,'Admin'),
(1,2,'Member'),(1,3,'Member'),(1,4,'Member'),(1,5,'Member');

-- Demo assignments scoped to the 2nd semester subjects.
INSERT INTO `assignments` (`classroom_id`, `semester_id`, `course_id`, `title`, `description`, `deadline`, `status`, `created_by`) VALUES
(1, 2, 1, 'HTML/CSS Portfolio Page', 'Create a personal portfolio page using HTML and CSS.', DATE_ADD(NOW(), INTERVAL 7 DAY), 'Published', 1),
(1, 2, 1, 'JavaScript Calculator', 'Build a functional calculator using vanilla JavaScript.', DATE_ADD(NOW(), INTERVAL 14 DAY), 'Published', 1),
(1, 2, 2, 'Security Risk Assessment', 'Identify and analyze security risks in a given scenario.', DATE_ADD(NOW(), INTERVAL 5 DAY), 'Published', 1),
(1, 2, 3, 'Software Requirements Draft', 'Draft the functional and non-functional requirements for your class project.', DATE_ADD(NOW(), INTERVAL 10 DAY), 'Published', 1),
(1, 2, 5, 'AI Search Algorithm Report', 'Implement and compare BFS and DFS search algorithms.', DATE_ADD(NOW(), INTERVAL 3 DAY), 'Published', 1);

-- Demo announcements.
INSERT INTO `announcements` (`classroom_id`, `semester_id`, `title`, `content`, `posted_by`) VALUES
(1, 2, 'Welcome to BSCS 3-1 - 2nd Semester', 'This section classroom contains all 2nd semester subjects. You only need this one join code for the whole section.', 1),
(1, 2, 'Web Development Activities', 'Web Development activities and deadlines will be posted here under the same BSCS 3-1 classroom.', 1),
(1, 2, 'AI Project Groups', 'Project groups for this semester will be managed in the Groups tab.', 1);

-- Demo completions (members who ticked an assignment off their to-do list).
INSERT INTO `assignment_completions` (`assignment_id`, `user_id`) VALUES
(1, 2),
(1, 3),
(5, 2);
