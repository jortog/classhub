
ALTER TABLE users MODIFY role ENUM('Student','Admin') NOT NULL DEFAULT 'Student';
UPDATE users SET role='Admin' WHERE role='Instructor';
