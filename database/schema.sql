-- ============================================================
-- ClassHub - Classroom Management System
-- Database Schema
-- Polytechnic University of the Philippines
-- COMP 018 – Web Development
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
CREATE DATABASE IF NOT EXISTS `classhub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `classhub`;

-- ============================================================
-- TABLE: users
-- Stores all system users: students and instructors
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `user_id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_number` VARCHAR(20)  NOT NULL UNIQUE,
  `first_name`     VARCHAR(60)  NOT NULL,
  `last_name`      VARCHAR(60)  NOT NULL,
  `email`          VARCHAR(120) NOT NULL UNIQUE,
  `password`       VARCHAR(255) NOT NULL,
  `role`           ENUM('Student','Instructor') NOT NULL DEFAULT 'Student',
  `avatar`         VARCHAR(255) NULL DEFAULT NULL,
  `year_level`     VARCHAR(30)  NULL DEFAULT NULL,
  `is_active`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_role` (`role`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: subjects
-- Courses/subjects managed by instructors
-- ============================================================
CREATE TABLE IF NOT EXISTS `subjects` (
  `subject_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_code` VARCHAR(20)  NOT NULL,
  `subject_name` VARCHAR(120) NOT NULL,
  `instructor_id` INT UNSIGNED NOT NULL,
  `description`  TEXT NULL DEFAULT NULL,
  `color`        VARCHAR(7)   NOT NULL DEFAULT '#8A70D6',
  `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`subject_id`),
  KEY `idx_instructor` (`instructor_id`),
  CONSTRAINT `fk_subjects_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: subject_enrollments
-- Many-to-many: students enrolled in subjects
-- ============================================================
CREATE TABLE IF NOT EXISTS `subject_enrollments` (
  `enrollment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id`    INT UNSIGNED NOT NULL,
  `student_id`    INT UNSIGNED NOT NULL,
  `enrolled_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`enrollment_id`),
  UNIQUE KEY `uq_enrollment` (`subject_id`, `student_id`),
  KEY `idx_student` (`student_id`),
  CONSTRAINT `fk_enrollment_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollment_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: assignments
-- Assignments posted by instructors per subject
-- ============================================================
CREATE TABLE IF NOT EXISTS `assignments` (
  `assignment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id`    INT UNSIGNED NOT NULL,
  `title`         VARCHAR(200) NOT NULL,
  `description`   TEXT NULL DEFAULT NULL,
  `deadline`      DATETIME     NOT NULL,
  `attachment`    VARCHAR(255) NULL DEFAULT NULL,
  `max_points`    DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `status`        ENUM('Draft','Published','Closed') NOT NULL DEFAULT 'Published',
  `created_by`    INT UNSIGNED NOT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`),
  KEY `idx_subject` (`subject_id`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_deadline` (`deadline`),
  CONSTRAINT `fk_assignment_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assignment_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: submissions
-- Student file submissions per assignment
-- ============================================================
CREATE TABLE IF NOT EXISTS `submissions` (
  `submission_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id`   INT UNSIGNED NOT NULL,
  `student_id`      INT UNSIGNED NOT NULL,
  `file_path`       VARCHAR(255) NULL DEFAULT NULL,
  `original_name`   VARCHAR(255) NULL DEFAULT NULL,
  `submission_date` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status`          ENUM('Submitted','Late','Graded','Returned') NOT NULL DEFAULT 'Submitted',
  `grade`           DECIMAL(5,2) NULL DEFAULT NULL,
  `feedback`        TEXT NULL DEFAULT NULL,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`submission_id`),
  UNIQUE KEY `uq_submission` (`assignment_id`, `student_id`),
  KEY `idx_student` (`student_id`),
  CONSTRAINT `fk_submission_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`assignment_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_submission_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: announcements
-- Instructor posts announcements per subject
-- ============================================================
CREATE TABLE IF NOT EXISTS `announcements` (
  `announcement_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id`      INT UNSIGNED NOT NULL,
  `title`           VARCHAR(200) NOT NULL,
  `content`         TEXT NOT NULL,
  `posted_by`       INT UNSIGNED NOT NULL,
  `is_pinned`       TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_subject` (`subject_id`),
  KEY `idx_posted_by` (`posted_by`),
  CONSTRAINT `fk_announce_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_announce_poster`
    FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: groups
-- Study groups per subject, created by instructor
-- ============================================================
CREATE TABLE IF NOT EXISTS `groups` (
  `group_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id`  INT UNSIGNED NOT NULL,
  `group_name`  VARCHAR(100) NOT NULL,
  `description` TEXT NULL DEFAULT NULL,
  `created_by`  INT UNSIGNED NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`group_id`),
  KEY `idx_subject` (`subject_id`),
  CONSTRAINT `fk_group_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_group_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: group_members
-- Students belonging to groups
-- ============================================================
CREATE TABLE IF NOT EXISTS `group_members` (
  `group_member_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`        INT UNSIGNED NOT NULL,
  `student_id`      INT UNSIGNED NOT NULL,
  `joined_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`group_member_id`),
  UNIQUE KEY `uq_group_member` (`group_id`, `student_id`),
  KEY `idx_student` (`student_id`),
  CONSTRAINT `fk_gm_group`
    FOREIGN KEY (`group_id`) REFERENCES `groups` (`group_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gm_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: notifications (bonus feature for bell icon)
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `type`            ENUM('assignment','announcement','submission','grade','group') NOT NULL,
  `title`           VARCHAR(200) NOT NULL,
  `message`         TEXT NOT NULL,
  `link`            VARCHAR(255) NULL DEFAULT NULL,
  `is_read`         TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_read` (`is_read`),
  CONSTRAINT `fk_notif_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA - Demo Users
-- ============================================================

INSERT INTO `users` (`student_number`, `first_name`, `last_name`, `email`, `password`, `role`, `year_level`) VALUES
-- password: Admin@123
('2024-00001', 'Maria', 'Santos', 'instructor@classhub.edu', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Instructor', NULL),
-- password: Student@123
('2021-00001', 'Angel',   'Fajardo',  'angel@classhub.edu',   '$2y$12$tLJDMTbFbNsj4GxGH7lXhOYWnjdYSK.bM8eLCCyvlQvEBVqG8bWdC', 'Student', '4th year BSCS'),
('2021-00002', 'Marco',   'Reyes',    'marco@classhub.edu',   '$2y$12$tLJDMTbFbNsj4GxGH7lXhOYWnjdYSK.bM8eLCCyvlQvEBVqG8bWdC', 'Student', '4th year BSCS'),
('2021-00003', 'Sofia',   'Cruz',     'sofia@classhub.edu',   '$2y$12$tLJDMTbFbNsj4GxGH7lXhOYWnjdYSK.bM8eLCCyvlQvEBVqG8bWdC', 'Student', '4th year BSCS'),
('2021-00004', 'Luis',    'Garcia',   'luis@classhub.edu',    '$2y$12$tLJDMTbFbNsj4GxGH7lXhOYWnjdYSK.bM8eLCCyvlQvEBVqG8bWdC', 'Student', '4th year BSCS'),
('2021-00005', 'Camille', 'Torres',   'camille@classhub.edu', '$2y$12$tLJDMTbFbNsj4GxGH7lXhOYWnjdYSK.bM8eLCCyvlQvEBVqG8bWdC', 'Student', '4th year BSCS');

INSERT INTO `subjects` (`subject_code`, `subject_name`, `instructor_id`, `description`, `color`) VALUES
('COSC 65',  'Architecture and Organization',  1, 'Study of computer architecture, instruction sets, and system organization.', '#8A70D6'),
('COSC 101', 'Computer Graphics and Design',   1, 'Fundamentals of 2D/3D graphics, rendering, and design principles.',         '#6c5fc7'),
('COSC 95',  'Programming Languages',          1, 'Theory, design, and implementation of programming languages.',              '#9b85e0'),
('MATH 04',  'Experimental Statistics',        1, 'Applied statistics: hypothesis testing, regression, and data analysis.',    '#7c6dd1'),
('DCIT 60',  'Methods of Research',            1, 'Research methodology, academic writing, and technical documentation.',      '#b09ae8');

INSERT INTO `subject_enrollments` (`subject_id`, `student_id`) VALUES
(1,2),(1,3),(1,4),(1,5),(1,6),
(2,2),(2,3),(2,4),(2,5),(2,6),
(3,2),(3,3),(3,4),(3,5),(3,6),
(4,2),(4,3),(4,4),(4,5),(4,6),
(5,2),(5,3),(5,4),(5,5),(5,6);

INSERT INTO `assignments` (`subject_id`, `title`, `description`, `deadline`, `max_points`, `status`, `created_by`) VALUES
(1, 'Lab Exercise 1: Cache Simulation',       'Implement a direct-mapped cache simulator. Submit a zipped project folder.', DATE_ADD(NOW(), INTERVAL 3 DAY),  100, 'Published', 1),
(1, 'Lab Exercise 2: Pipeline Design',        'Draw and explain a 5-stage pipeline diagram. Submit PDF.',                  DATE_ADD(NOW(), INTERVAL 10 DAY), 100, 'Published', 1),
(3, 'Assignment 1: Language Comparison',      'Compare Python and Haskell in terms of paradigm, typing, and use cases.',   DATE_ADD(NOW(), INTERVAL 5 DAY),  100, 'Published', 1),
(3, 'Quiz 1: BNF Grammar',                   'Take the online BNF grammar quiz. Time limit: 30 minutes.',                 DATE_ADD(NOW(), INTERVAL 7 DAY),  50,  'Published', 1),
(4, 'Problem Set 1: Hypothesis Testing',     'Solve 10 hypothesis testing problems from the textbook.',                   DATE_SUB(NOW(), INTERVAL 2 DAY), 100, 'Published', 1),
(2, 'Project: 3D Object Rendering',          'Model and render a 3D scene using Blender or Three.js.',                    DATE_ADD(NOW(), INTERVAL 14 DAY), 100, 'Published', 1),
(5, 'Research Proposal Draft',              'Submit a 2-page research proposal following the IEEE format.',               DATE_SUB(NOW(), INTERVAL 5 DAY), 100, 'Published', 1);

INSERT INTO `announcements` (`subject_id`, `title`, `content`, `posted_by`, `is_pinned`) VALUES
(1, 'Welcome to COSC 65!', 'Welcome everyone to Architecture and Organization. Please check the course outline and be ready for our first lecture next Monday. All materials will be posted here.', 1, 1),
(3, 'Schedule Change – May 22', 'Our May 22 session will be moved to May 24 at 2:00 PM due to a faculty event. Please update your schedules accordingly.', 1, 0),
(4, 'Problem Set 1 Released', 'Problem Set 1 on Hypothesis Testing is now available. Deadline is in 2 days. Late submissions will not be accepted.', 1, 1),
(5, 'Research Proposal Feedback', 'Initial drafts have been reviewed. Please check the Submissions section for your individual feedback. Most common issue: lack of related literature.', 1, 0),
(2, 'Project Groups Announced', 'Group assignments for the 3D Rendering Project are now posted under the Groups section. Please coordinate with your group members immediately.', 1, 0);

INSERT INTO `groups` (`subject_id`, `group_name`, `description`, `created_by`) VALUES
(1, 'Group Alpha',   'Cache Simulation team - leads the architecture project.',    1),
(1, 'Group Beta',    'Pipeline Design team.',                                      1),
(2, 'Group One',     'Computer Graphics project group 1.',                         1),
(2, 'Group Two',     'Computer Graphics project group 2.',                         1),
(5, 'Research Team A', 'Research methods group A.',                               1);

INSERT INTO `group_members` (`group_id`, `student_id`) VALUES
(1,2),(1,3),(2,4),(2,5),(2,6),
(3,2),(3,4),(4,3),(4,5),
(5,2),(5,3),(5,4),(5,5),(5,6);

INSERT INTO `submissions` (`assignment_id`, `student_id`, `file_path`, `original_name`, `status`, `grade`, `feedback`) VALUES
(5, 2, NULL, NULL, 'Submitted', NULL, NULL),
(5, 3, NULL, NULL, 'Submitted', NULL, NULL),
(7, 2, NULL, NULL, 'Late', 78.00, 'Good structure but needs more citations.'),
(7, 3, NULL, NULL, 'Graded', 88.50, 'Well-written proposal. Expand the methodology section.');

-- ============================================================
-- ALTER: Add missing columns for settings / subjects detail
-- (Run these only if upgrading from initial schema)
-- ============================================================

-- Users: profile extra fields
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `bio`     TEXT NULL DEFAULT NULL AFTER `avatar`,
  ADD COLUMN IF NOT EXISTS `phone`   VARCHAR(30) NULL DEFAULT NULL AFTER `bio`,
  ADD COLUMN IF NOT EXISTS `program` VARCHAR(80) NULL DEFAULT NULL AFTER `phone`;

-- Subjects: schedule / room
ALTER TABLE `subjects`
  ADD COLUMN IF NOT EXISTS `schedule` VARCHAR(100) NULL DEFAULT NULL AFTER `color`,
  ADD COLUMN IF NOT EXISTS `room`     VARCHAR(60)  NULL DEFAULT NULL AFTER `schedule`;

UPDATE `subjects` SET
  `schedule` = 'MWF 3:30–4:30PM',
  `room`     = 'Lab 101'
WHERE subject_code = 'COSC 65';

UPDATE `subjects` SET
  `schedule` = 'TTh 7:30–9:00AM',
  `room`     = 'Room 202'
WHERE subject_code = 'COSC 101';

UPDATE `subjects` SET
  `schedule` = 'MWF 1:00–2:00PM',
  `room`     = 'Lab 103'
WHERE subject_code = 'COSC 95';

UPDATE `subjects` SET
  `schedule` = 'TTh 10:00–11:30AM',
  `room`     = 'Room 305'
WHERE subject_code = 'MATH 04';

UPDATE `subjects` SET
  `schedule` = 'Fri 1:00–4:00PM',
  `room`     = 'AVR'
WHERE subject_code = 'DCIT 60';
