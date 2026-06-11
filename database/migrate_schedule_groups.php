<?php
// ============================================================
// database/migrate_schedule_groups.php
// One-off migration:
//   1. Create course_schedules table (separate, per-course meeting times)
//   2. Add groups.course_id (attach a group to a specific course)
//   3. Migrate existing classroom_courses.schedule strings into rows
// Safe to run multiple times (idempotent).
// Run:  php database/migrate_schedule_groups.php
// ============================================================
require_once __DIR__ . '/../config/database.php';

$pdo = db();
echo "Running schedule + groups migration...\n";

// 1. course_schedules table
$pdo->exec("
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");
echo "  [ok] course_schedules table ready\n";

// 2. groups.course_id column + FK
$col = $pdo->query("
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'groups' AND COLUMN_NAME = 'course_id'
")->fetchColumn();
if ((int)$col === 0) {
    $pdo->exec("ALTER TABLE `groups` ADD COLUMN `course_id` INT UNSIGNED NULL DEFAULT NULL AFTER `semester_id`");
    $pdo->exec("ALTER TABLE `groups` ADD KEY `idx_course` (`course_id`)");
    $pdo->exec("
        ALTER TABLE `groups`
        ADD CONSTRAINT `fk_group_course`
        FOREIGN KEY (`course_id`) REFERENCES `classroom_courses` (`course_id`) ON DELETE SET NULL
    ");
    echo "  [ok] groups.course_id column added\n";
} else {
    echo "  [skip] groups.course_id already exists\n";
}

// 3. Migrate embedded schedules -> course_schedules (only for courses with none yet)
$dayTokens = ['SU','M','T','W','TH','F','S'];

/** Normalise a time token like "04:30PM" into a TIME string, or null. */
$toTime = function (string $t): ?string {
    $t = trim($t);
    if ($t === '') return null;
    $ts = strtotime($t);
    return $ts ? date('H:i:s', $ts) : null;
};

$courses = $pdo->query("SELECT course_id, schedule FROM classroom_courses")->fetchAll();
$insert  = $pdo->prepare("
    INSERT INTO course_schedules (course_id, day_of_week, start_time, end_time)
    VALUES (?,?,?,?)
");
$hasRows = $pdo->prepare("SELECT COUNT(*) FROM course_schedules WHERE course_id=?");

$inserted = 0;
foreach ($courses as $course) {
    $courseId = (int)$course['course_id'];
    $hasRows->execute([$courseId]);
    if ((int)$hasRows->fetchColumn() > 0) continue; // already migrated

    $raw = trim((string)($course['schedule'] ?? ''));
    if ($raw === '') continue;

    // Strip leading "prefix - " label if present.
    $text = preg_replace('/^.* - /', '', $raw);
    if (!preg_match('/^([A-Z\/]+)\s+(.+)$/', $text, $m)) continue;

    $days  = array_values(array_filter(explode('/', $m[1])));
    $times = array_values(array_filter(array_map('trim', explode('/', $m[2]))));

    foreach ($days as $i => $day) {
        $day = strtoupper(trim($day));
        if (!in_array($day, $dayTokens, true)) continue;

        $block = $times[$i] ?? ($times[0] ?? '');
        $start = $end = null;
        if (preg_match('/^\s*([0-9:APM]+)\s*-\s*([0-9:APM]+)/i', $block, $tm)) {
            $start = $toTime($tm[1]);
            $end   = $toTime($tm[2]);
        } elseif ($block !== '') {
            $start = $toTime($block);
        }
        if ($start === null) continue;

        $insert->execute([$courseId, $day, $start, $end]);
        $inserted++;
    }
}
echo "  [ok] migrated $inserted schedule row(s) from existing courses\n";

echo "Done.\n";
