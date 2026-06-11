<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/ClassroomModel.php';
require_once __DIR__ . '/../src/models/AssignmentModel.php';
require_once __DIR__ . '/../src/models/AnnouncementModel.php';
AuthMiddleware::requireAuth();

$userId     = currentUserId();
$classrooms = ClassroomModel::getForUser($userId);
$upcoming   = AssignmentModel::getUpcoming($userId, 5);
$recent     = AnnouncementModel::getRecent($userId, 4);

// Assignment tracking stats across all the member's classrooms.
// These intentionally focus on what's actionable now (open / due soon /
// overdue) instead of an ever-growing lifetime total.
$todoItems = AssignmentModel::getUserTodo($userId);
$pending = 0; $dueSoon = 0; $overdue = 0; $completed = 0;
$weekFromNow = strtotime('+7 days');
foreach ($todoItems as $t) {
    if ($t['is_done']) { $completed++; continue; }
    $pending++;
    $dl = strtotime($t['deadline']);
    if ($dl < time())            $overdue++;
    elseif ($dl <= $weekFromNow) $dueSoon++;
}

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
ob_start();
?>

<!-- Stats -->
<div class="stat-grid">
  <?php foreach ([
    ['Pending',       $pending,   'bi-list-check',              '#DBEAFE','#2563EB', 'Assignments still to do'],
    ['Due This Week', $dueSoon,   'bi-calendar-week-fill',      '#DCFCE7','#16A34A', 'Pending and due within 7 days'],
    ['Overdue',       $overdue,   'bi-exclamation-circle-fill', '#FEE2E2','#DC2626', 'Past the deadline, not done'],
    ['Completed',     $completed, 'bi-check-circle-fill',       '#F3E8FF','#7C3AED', 'Assignments you have marked done'],
  ] as [$label, $val, $icon, $bg, $color, $hint]): ?>
  <a href="<?= APP_URL ?>/assignments.php" class="stat-card" style="text-decoration:none;color:inherit" title="<?= e($hint) ?>">
    <div class="stat-icon" style="background:<?= $bg ?>;color:<?= $color ?>">
      <i class="bi <?= $icon ?>"></i>
    </div>
    <div>
      <div class="stat-info-val"><?= $val ?></div>
      <div class="stat-info-label"><?= $label ?></div>
    </div>
  </a>
  <?php endforeach; ?>
</div>

<div class="content-with-aside">
  <!-- MAIN -->
  <div>

    <!-- My Classrooms -->
    <div class="card" style="margin-bottom:20px">
      <div class="section-header">
        <span class="section-title">My Classrooms</span>
        <a href="<?= APP_URL ?>/classrooms.php" class="view-all">View All</a>
      </div>
      <?php if (empty($classrooms)): ?>
      <div class="empty-state empty-state-compact">
        <i class="bi bi-grid-3x3-gap"></i>
        <h5>No classrooms yet</h5>
        <p>Join a classroom using a code, or create one.</p>
        <div class="empty-actions">
          <button class="btn btn-primary" onclick="showJoinModal()"><i class="bi bi-key"></i> Join Classroom</button>
          <button class="btn btn-outline" onclick="showCreateModal()"><i class="bi bi-plus-lg"></i> Create</button>
        </div>
      </div>
      <?php else: ?>
      <div class="classroom-grid">
        <?php foreach (array_slice($classrooms, 0, 4) as $c): ?>
        <a href="<?= APP_URL ?>/classroom.php?id=<?= $c['classroom_id'] ?>" class="classroom-card">
          <div class="classroom-card-header" style="background:<?= e($c['color']) ?>;color:<?= e($c['color']) ?>">
            <?php if (!empty($c['section_code']) && strcasecmp(trim($c['section_code']), trim($c['name'])) !== 0): ?>
            <div class="classroom-card-code"><?= e($c['section_code']) ?></div>
            <?php endif; ?>
            <div class="classroom-card-name"><?= e($c['name']) ?></div>
          </div>
          <div class="classroom-card-body">
            <?php if ($c['current_semester']): ?>
            <div class="classroom-meta"><i class="bi bi-calendar3"></i><?= e($c['current_semester']) ?></div>
            <?php endif; ?>
          </div>
          <div class="classroom-footer">
            <div class="classroom-stat"><i class="bi bi-people"></i><?= $c['member_count'] ?> members · <?= $c['course_count'] ?> courses</div>
            <span class="classroom-role-badge <?= $c['my_role']==='Admin' ? 'role-admin' : 'role-member' ?>"><?= $c['my_role'] ?></span>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Recent Announcements -->
    <div class="card">
      <div class="section-header">
        <span class="section-title">Recent Announcements</span>
        <a href="<?= APP_URL ?>/announcements.php" class="view-all">View All</a>
      </div>
      <?php if (empty($recent)): ?>
      <div class="empty-state" style="padding:20px"><i class="bi bi-megaphone"></i><p>No announcements yet.</p></div>
      <?php else: ?>
      <?php foreach ($recent as $ann): ?>
      <div class="announcement-item">
        <div style="display:flex;align-items:center;gap:8px">
          <span class="subj-chip" style="background:<?= e($ann['color']) ?>"><?= e($ann['classroom_name']) ?></span>
          <?php if ($ann['is_pinned']): ?><i class="bi bi-pin-angle-fill" style="color:var(--clr-primary);font-size:12px"></i><?php endif; ?>
        </div>
        <div class="announcement-title" style="margin-top:5px"><?= e($ann['title']) ?></div>
        <div class="announcement-meta"><?= timeAgo($ann['created_at']) ?></div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>

  <!-- ASIDE -->
  <div>
    <!-- Calendar -->
    <div class="calendar-widget" id="calendarWidget"></div>

    <!-- Upcoming -->
    <div class="upcoming-widget">
      <div class="section-header" style="margin-bottom:10px">
        <span class="section-title" style="font-size:13px">Upcoming</span>
        <a href="<?= APP_URL ?>/assignments.php" class="view-all">View All</a>
      </div>
      <div id="upcomingList">
        <div style="text-align:center;padding:14px;font-size:12px;color:var(--clr-muted)">Loading…</div>
      </div>
    </div>
  </div>
</div>

<script>
function showJoinModal() {
  showModal('Join a Classroom', `
    <p style="font-size:13px;color:var(--clr-muted);margin-bottom:16px">Enter the classroom code provided by your admin.</p>
    <div class="form-group">
      <label class="form-label">Classroom Code</label>
      <input type="text" id="joinCodeInput" class="form-control" placeholder="e.g. BSCS31A" style="text-transform:uppercase;letter-spacing:.1em;font-size:18px;font-weight:700;text-align:center" maxlength="10">
    </div>
  `, `
    <button class="btn btn-ghost" onclick="hideModal()">Cancel</button>
    <button class="btn btn-primary" id="joinBtn"><i class="bi bi-key"></i> Join</button>
  `);
  document.getElementById('joinBtn').addEventListener('click', async () => {
    const code = document.getElementById('joinCodeInput').value.trim().toUpperCase();
    if (!code) { toast('Please enter a classroom code.', 'error'); return; }
    const res = await ajaxPost(`${APP_URL}/classrooms.php?_ajax=1`, { action: 'join', code });
    if (res.success) { toast(res.message, 'success'); hideModal(); setTimeout(() => location.reload(), 800); }
    else toast(res.message, 'error');
  });
}

function showCreateModal() {
  window.location.href = `${APP_URL}/classrooms.php?create=1`;
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
