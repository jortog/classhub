<?php
// ============================================================
// dashboard.php – ClassHub Main Dashboard
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/UserModel.php';
require_once __DIR__ . '/src/models/SubjectModel.php';
require_once __DIR__ . '/src/models/AssignmentModel.php';
require_once __DIR__ . '/src/models/AnnouncementModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$role   = userRole();

// Fetch data
$subjects      = isAdmin()
    ? SubjectModel::getForInstructor($userId)
    : SubjectModel::getForStudent($userId);

$assignments = AssignmentModel::getForInstructor($userId, null);
if ($role === 'Student') {
    $assignments = AssignmentModel::getForStudent($userId, null);
}

// Upcoming for timetable (simulate a schedule from assignments/subjects)
$announcements = AnnouncementModel::getRecent($userId, $role, 3);

// Stats for instructor
$totalStudents   = 0;
$totalSubmissions = 0;
if (isAdmin()) {
    foreach ($subjects as $s) $totalStudents += $s['student_count'];
    $stmt = db()->prepare('SELECT COUNT(*) FROM submissions sub JOIN assignments a ON a.assignment_id = sub.assignment_id JOIN subjects s ON s.subject_id = a.subject_id WHERE s.instructor_id = ?');
    $stmt->execute([$userId]);
    $totalSubmissions = $stmt->fetchColumn();
}

// Student stats
$pendingCount = 0;
$submittedCount = 0;
if ($role === 'Student') {
    foreach ($assignments as $a) {
        if (empty($a['submission_status'])) $pendingCount++;
        else $submittedCount++;
    }
}

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

ob_start();
?>

<!-- ── STATS ROW ─────────────────────────────────────────── -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:22px">
  <?php if (isAdmin()): ?>
  <?php $stats = [
    ['bi-journal-bookmark-fill', count($subjects),     'Courses',     '#8A70D6'],
    ['bi-people-fill',           $totalStudents,        'Students',    '#5BAEE8'],
    ['bi-clipboard2-check-fill', count($assignments),   'Assignments', '#E8A838'],
    ['bi-upload',                $totalSubmissions,     'Submissions', '#5CB85C'],
  ]; ?>
  <?php else: ?>
  <?php $stats = [
    ['bi-journal-bookmark-fill', count($subjects),    'Courses',    '#8A70D6'],
    ['bi-clipboard2-x-fill',     $pendingCount,       'Pending',    '#E85858'],
    ['bi-clipboard2-check-fill', $submittedCount,     'Submitted',  '#5CB85C'],
    ['bi-megaphone-fill',        count($announcements),'Notices',   '#E8A838'],
  ]; ?>
  <?php endif; ?>

  <?php foreach ($stats as [$icon, $value, $label, $color]): ?>
  <div style="background:#fff;border-radius:14px;padding:18px 16px;border:1px solid var(--clr-border);box-shadow:var(--shadow-sm)">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
      <div style="width:38px;height:38px;border-radius:10px;background:<?= $color ?>20;display:flex;align-items:center;justify-content:center">
        <i class="bi <?= $icon ?>" style="color:<?= $color ?>;font-size:17px"></i>
      </div>
    </div>
    <div style="font-size:26px;font-weight:800;color:var(--clr-dark)"><?= $value ?></div>
    <div style="font-size:12px;color:var(--clr-text-muted);font-weight:600;margin-top:2px"><?= $label ?></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- ── MY CLASSES ──────────────────────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">My Classes</span>
    <a href="<?= APP_URL ?>/subjects.php" class="link-view-all">View All</a>
  </div>

  <?php if (empty($subjects)): ?>
  <div class="empty-state">
    <i class="bi bi-journal-x"></i>
    <h5>No courses yet</h5>
    <p><?= isAdmin() ? 'Create your first course to get started.' : 'You are not enrolled in any courses.' ?></p>
  </div>
  <?php else: ?>
  <table class="course-table">
    <thead>
      <tr>
        <th>Course Code</th>
        <th>Course Name</th>
        <th>Students</th>
        <th>Assignments</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach (array_slice($subjects, 0, 5) as $s): ?>
      <tr onclick="window.location='<?= APP_URL ?>/subjects.php?id=<?= $s['subject_id'] ?>'">
        <td>
          <span class="course-dot" style="background:<?= e($s['color']) ?>"></span>
          <strong><?= e($s['subject_code']) ?></strong>
        </td>
        <td><?= e($s['subject_name']) ?></td>
        <td><?= $s['student_count'] ?></td>
        <td><?= $s['assignment_count'] ?></td>
        <td><i class="bi bi-chevron-right" style="color:var(--clr-text-muted)"></i></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<!-- ── UPCOMING ASSIGNMENTS ────────────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">Upcoming Assignments</span>
    <a href="<?= APP_URL ?>/assignments.php" class="link-view-all">View All</a>
  </div>

  <?php
  $upcoming = AssignmentModel::getUpcoming($userId, $role, 4);
  if (empty($upcoming)):
  ?>
  <div class="empty-state">
    <i class="bi bi-check2-circle"></i>
    <h5>All done!</h5>
    <p>No upcoming assignments at the moment.</p>
  </div>
  <?php else: ?>
  <?php foreach ($upcoming as $a):
    $isPast = isPastDeadline($a['deadline']);
    $diff   = strtotime($a['deadline']) - time();
    $isSoon = $diff < 86400 && !$isPast;
    $dlClass = $isPast ? 'deadline-past' : ($isSoon ? 'deadline-urgent' : 'deadline-ok');
  ?>
  <div class="assignment-card">
    <div class="ac-icon" style="background:<?= e($a['color']) ?>">
      <i class="bi bi-clipboard2-text-fill"></i>
    </div>
    <div class="ac-body">
      <div class="ac-title"><?= e($a['title']) ?></div>
      <div class="ac-meta">
        <span><i class="bi bi-journal-bookmark" style="margin-right:3px"></i><?= e($a['subject_code']) ?></span>
        <span class="<?= $dlClass ?>"><i class="bi bi-clock" style="margin-right:3px"></i><?= formatDateTime($a['deadline']) ?></span>
        <?php if ($role === 'Student' && !empty($a['submission_status'])): ?>
        <span class="badge-ch badge-<?= strtolower($a['submission_status']) ?>"><?= e($a['submission_status']) ?></span>
        <?php endif; ?>
        <?php if (isAdmin()): ?>
        <span><i class="bi bi-upload" style="margin-right:3px"></i><?= $a['submission_count'] ?? 0 ?>/<?= $a['student_count'] ?? 0 ?> submitted</span>
        <?php endif; ?>
      </div>
    </div>
    <div class="ac-actions">
      <a href="<?= APP_URL ?>/assignments.php?id=<?= $a['assignment_id'] ?>" class="btn-outline-ch" style="padding:6px 14px;font-size:12px">
        <?= isAdmin() ? 'Manage' : 'View' ?>
      </a>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- ── RECENT ANNOUNCEMENTS ────────────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">Recent Announcements</span>
    <a href="<?= APP_URL ?>/announcements.php" class="link-view-all">View All</a>
  </div>

  <?php if (empty($announcements)): ?>
  <div class="empty-state">
    <i class="bi bi-megaphone"></i>
    <h5>No announcements yet</h5>
    <p><?= isAdmin() ? 'Post your first announcement below.' : 'No new announcements from your instructors.' ?></p>
  </div>
  <?php else: ?>
  <?php foreach ($announcements as $ann):
    $initials = getInitials($ann['poster_first'], $ann['poster_last']);
    $bgColor = $ann['color'] ?? '#8A70D6';
  ?>
  <div class="announcement-item">
    <div class="ann-header">
      <div class="ann-avatar" style="background:<?= e($bgColor) ?>"><?= e($initials) ?></div>
      <div class="ann-author-wrap">
        <div class="ann-author"><?= e($ann['poster_first'] . ' ' . $ann['poster_last']) ?>
          <?php if ($ann['is_pinned']): ?><i class="bi bi-pin-angle-fill ann-pin" style="margin-left:4px"></i><?php endif; ?>
        </div>
        <div class="ann-subject"><?= e($ann['subject_code']) ?> — <?= e($ann['subject_name']) ?></div>
      </div>
      <div class="ann-time"><?= timeAgo($ann['created_at']) ?></div>
    </div>
    <div class="ann-title"><?= e($ann['title']) ?></div>
    <div class="ann-content"><?= e(truncate($ann['content'], 160)) ?></div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php if (isAdmin()): ?>
<!-- ── QUICK ACTIONS (Instructor) ──────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header"><span class="section-title">Quick Actions</span></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <button class="btn-primary-ch" onclick="window.location='<?= APP_URL ?>/assignments.php?action=new'">
      <i class="bi bi-plus-lg"></i> New Assignment
    </button>
    <button class="btn-outline-ch" onclick="window.location='<?= APP_URL ?>/announcements.php?action=new'">
      <i class="bi bi-megaphone"></i> Post Announcement
    </button>
    <button class="btn-outline-ch" onclick="window.location='<?= APP_URL ?>/groups.php?action=new'">
      <i class="bi bi-people"></i> Create Group
    </button>
    <button class="btn-outline-ch" onclick="window.location='<?= APP_URL ?>/subjects.php?action=new'">
      <i class="bi bi-journal-plus"></i> Add Course
    </button>
  </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/src/views/layouts/main.php';
?>
