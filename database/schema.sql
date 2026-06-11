-- ============================================================
-- ClassHub v2 - Classroom Management System
-- Section-based schema: students join one section classroom and
-- access all semester courses inside it.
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
-- One classroom is one real student section/block, not one subject.
-- ============================================================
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

-- ============================================================
-- TABLE: classroom_semesters
-- A section has separate 1st/2nd semester containers because
-- subjects, schedules, groups, and work can differ per semester.
-- ============================================================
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

-- ============================================================
-- TABLE: classroom_courses
-- These are the subjects/course offerings inside a section semester.
-- Students get access to all rows here by joining the section classroom.
-- ============================================================
CREATE TABLE IF NOT EXISTS `classroom_courses` (
  `course_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `semester_id`  INT UNSIGNED NOT NULL,
  `subject_code` VARCHAR(30)  NOT NULL,
  `description`  VARCHAR(200) NOT NULL,
  `schedule`     VARCHAR(255) NULL DEFAULT NULL,
  `faculty`      VARCHAR(120) NULL DEFAULT NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `uq_semester_subject` (`semester_id`, `subject_code`),
  KEY `idx_subject_code` (`subject_code`),
  CONSTRAINT `fk_course_semester`
    FOREIGN KEY (`semester_id`) REFERENCES `classroom_semesters` (`semester_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: course_schedules
-- Individual class meeting times. Each row points at one course
-- offering and represents one day + time block, so admins can add
-- and remove meeting times independently of the course record.
-- ============================================================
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

-- ============================================================
-- TABLE: classroom_members
-- Membership is section-level. One join grants access to all semester
-- courses, assignments, announcements, groups, and grades in the section.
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
-- Assignments remain attached to a section classroom, and can optionally
-- be scoped to a semester and subject/course offering.
-- ============================================================
CREATE TABLE IF NOT EXISTS `assignments` (
  `assignment_id` INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `classroom_id`  INT UNSIGNED  NOT NULL,
  `semester_id`   INT UNSIGNED  NULL DEFAULT NULL,
  `course_id`     INT UNSIGNED  NULL DEFAULT NULL,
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
  `semester_id`     INT UNSIGNED NULL DEFAULT NULL,
  `course_id`       INT UNSIGNED NULL DEFAULT NULL,
  `title`           VARCHAR(200) NOT NULL,
  `content`         TEXT         NOT NULL,
  `is_pinned`       TINYINT(1)   NOT NULL DEFAULT 0,
  `posted_by`       INT UNSIGNED NOT NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_classroom` (`classroom_id`),
  KEY `idx_semester` (`semester_id`),
  KEY `idx_course` (`course_id`),
  CONSTRAINT `fk_announcement_classroom`
    FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`classroom_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_announcement_semester`
    FOREIGN KEY (`semester_id`) REFERENCES `classroom_semesters` (`semester_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_announcement_course`
    FOREIGN KEY (`course_id`) REFERENCES `classroom_courses` (`course_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_announcement_poster`
    FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: groups
-- ============================================================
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
INSERT INTO `classroom_courses` (`semester_id`, `subject_code`, `description`, `schedule`, `faculty`) VALUES
(2, 'COMP 016', 'Web Development', '1 - BSCS 3-1 - M/TH 04:30PM-07:30PM/03:00PM-05:00PM', 'ESPARRAGO, YUZEF EZECKIEL'),
(2, 'COMP 020', 'Information Assurance and Security', '1 - BSCS 3-1 - T/F 10:30AM-01:30PM/01:30PM-03:30PM', 'MANDIGMA, JONNIFER'),
(2, 'COMP 021', 'Software Engineering 1', '1 - BSCS 3-1 - T/S 01:30PM-04:30PM/01:30PM-03:30PM', 'SAGUM, JANELLE KYRA'),
(2, 'COMP 035', 'Data Mining', '1 - BSCS 3-1 - S/S 07:30AM-10:30AM/10:30AM-12:30PM', NULL),
(2, 'COSC 304', 'Introduction to Artificial Intelligence', '1 - BSCS 3-1 - M/TH 10:30AM-01:30PM/10:30AM-12:30PM', 'SAGUM, RIA'),
(2, 'COSC 305', 'CS Thesis Writing 1', '1 - BSCS 3-1 - T/F 06:00PM-09:00PM/06:00PM-08:00PM', 'FABREGAS, ALETA'),
(2, 'GEED 006', 'Art Appreciation/Pagpapahalaga sa Sining', '1 - BSCS 3-1 - TH 06:00PM-09:00PM', 'CIELO, GERALD CARL');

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
INSERT INTO `assignments` (`classroom_id`, `semester_id`, `course_id`, `title`, `description`, `deadline`, `max_points`, `status`, `created_by`) VALUES
(1, 2, 1, 'HTML/CSS Portfolio Page', 'Create a personal portfolio page using HTML and CSS.', DATE_ADD(NOW(), INTERVAL 7 DAY), 100, 'Published', 1),
(1, 2, 1, 'JavaScript Calculator', 'Build a functional calculator using vanilla JavaScript.', DATE_ADD(NOW(), INTERVAL 14 DAY), 100, 'Published', 1),
(1, 2, 2, 'Security Risk Assessment', 'Identify and analyze security risks in a given scenario.', DATE_ADD(NOW(), INTERVAL 5 DAY), 100, 'Published', 1),
(1, 2, 3, 'Software Requirements Draft', 'Draft the functional and non-functional requirements for your class project.', DATE_ADD(NOW(), INTERVAL 10 DAY), 100, 'Published', 1),
(1, 2, 5, 'AI Search Algorithm Report', 'Implement and compare BFS and DFS search algorithms.', DATE_ADD(NOW(), INTERVAL 3 DAY), 100, 'Published', 1);

-- Demo announcements.
INSERT INTO `announcements` (`classroom_id`, `semester_id`, `course_id`, `title`, `content`, `is_pinned`, `posted_by`) VALUES
(1, 2, NULL, 'Welcome to BSCS 3-1 - 2nd Semester', 'This section classroom contains all 2nd semester subjects. You only need this one join code for the whole section.', 1, 1),
(1, 2, 1, 'Web Development Activities', 'Web Development activities and deadlines will be posted here under the same BSCS 3-1 classroom.', 0, 1),
(1, 2, 5, 'AI Project Groups', 'Project groups for this semester will be managed in the Groups tab.', 0, 1);

-- Demo submissions.
INSERT INTO `submissions` (`assignment_id`, `user_id`, `status`, `grade`, `submission_date`) VALUES
(1, 2, 'Graded', 88, NOW()),
(1, 3, 'Submitted', NULL, NOW()),
(2, 2, 'Pending', NULL, NULL),
(5, 2, 'Graded', 78, NOW());
