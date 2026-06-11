<?php
// ============================================================
// database/migrate_todo_assignments.php
// One-off migration: turn assignments into a shared to-do list.
//   1. Create assignment_completions table
//   2. Migrate existing submissions (Submitted/Late/Graded) into
//      completions so nobody loses their progress
//   3. Drop the submissions table
//   4. Drop the now-unused assignments.max_points / attachment columns
// Safe to run multiple times (idempotent).
// Run:  php database/migrate_todo_assignments.php
// ============================================================
require_once __DIR__ . '/../config/database.php';

$pdo = db();
echo "Running to-do assignments migration...\n";

/** Does a column exist on a table in the current database? */
$columnExists = function (string $table, string $column) use ($pdo): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
};

/** Does a table exist in the current database? */
$tableExists = function (string $table) use ($pdo): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
    ");
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
};

// 1. assignment_completions table
$pdo->exec("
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");
echo "  [ok] assignment_completions table ready\n";

// 2. Migrate existing submissions -> completions
if ($tableExists('submissions')) {
    $migrated = $pdo->exec("
        INSERT IGNORE INTO assignment_completions (assignment_id, user_id, completed_at)
        SELECT assignment_id, user_id, COALESCE(submission_date, NOW())
        FROM submissions
        WHERE status IN ('Submitted','Late','Graded')
    ");
    echo "  [ok] migrated " . (int)$migrated . " submission(s) into completions\n";

    // 3. Drop submissions table
    $pdo->exec("DROP TABLE IF EXISTS `submissions`");
    echo "  [ok] submissions table dropped\n";
} else {
    echo "  [skip] submissions table already removed\n";
}

// 4. Drop unused assignment columns
foreach (['max_points', 'attachment'] as $col) {
    if ($columnExists('assignments', $col)) {
        $pdo->exec("ALTER TABLE `assignments` DROP COLUMN `$col`");
        echo "  [ok] assignments.$col column dropped\n";
    } else {
        echo "  [skip] assignments.$col already removed\n";
    }
}

echo "Done.\n";
