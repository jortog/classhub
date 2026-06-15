DELETE FROM assignments;
ALTER TABLE assignments AUTO_INCREMENT = 1;

INSERT INTO assignments (classroom_id, semester_id, course_id, title, description, deadline, max_points, status, created_by) VALUES
(1, NULL, NULL, 'Activity 1 - Basic HTML Website', 'Create a basic HTML website of your choice. Upload your output in a zipped folder (.zip) in Google Classroom.', '2026-03-09 23:59:00', 100.00, 'Published', 1),
(1, NULL, NULL, 'Activity 2 - Styling Websites with CSS', 'Style your website using CSS. Upload your output in a zipped folder (.zip) in Google Classroom.', '2026-03-23 23:59:00', 100.00, 'Published', 1),
(1, NULL, NULL, 'Activity 3 - JavaScripts', 'Add JavaScript functionality to your website. Upload your output in a zipped folder (.zip) in Google Classroom.', '2026-04-13 23:59:00', 100.00, 'Published', 1),
(1, NULL, NULL, 'Activity 4 - Working with PHP', 'Develop a website using PHP. Upload your output in a zipped folder (.zip) in Google Classroom.', '2026-05-17 23:59:00', 100.00, 'Published', 1),
(1, NULL, NULL, 'Activity 5 - Asynchronous Data and AJAX', 'Create a website of your choice using AJAX. Upload your output in a zipped folder (.zip) in Google Classroom. The rubric for the activity is also attached.', '2026-05-24 23:59:00', 50.00, 'Published', 1),
(1, NULL, NULL, 'Activity 6 - Project Plan', 'Submit your group project plan document.', '2026-06-16 23:59:00', 100.00, 'Published', 1),
(1, NULL, NULL, 'Final Project', 'Final project submission for the Web Development course.', '2026-06-16 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'Activity #1', '', '2099-12-31 23:59:00', 50.00, 'Published', 1),
(2, NULL, NULL, 'Activity #2', '', '2099-12-31 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'Activity #3', '', '2099-12-31 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'Activity #4', '', '2099-12-31 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'Activity #1_Final Term', '', '2099-12-31 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'ABOUT ME', '', '2099-12-31 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'ACTIVITY #2_FINAL TERM', '', '2026-06-03 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'Activity #3_Final Term', '', '2026-06-10 23:59:00', 100.00, 'Published', 1),
(2, NULL, NULL, 'FINAL PROJECT SUBMISSION', '', '2026-06-21 23:59:00', 100.00, 'Published', 1),
(4, NULL, NULL, 'ASSIGNMENT#1 INDIVIDUAL', '', '2026-03-09 23:59:00', 100.00, 'Published', 1),
(4, NULL, NULL, 'SEATWORK#2 INDIVIDUAL', '', '2026-02-21 23:59:00', 100.00, 'Published', 1),
(4, NULL, NULL, 'SEATWORK#1 INDIVIDUAL', '', '2026-03-30 23:59:00', 100.00, 'Published', 1),
(4, NULL, NULL, 'SEATWORK#3 GROUP WORK ONLY LEADER WILL SUBMIT', '', '2026-03-21 23:59:00', 100.00, 'Published', 1),
(4, NULL, NULL, 'SEATWORK#4 GROUP WORK', '', '2026-03-21 23:59:00', 100.00, 'Published', 1);
