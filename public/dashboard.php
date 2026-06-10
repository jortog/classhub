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

// Stats
$totalClassrooms = count($classrooms);
$totalAssignments = 0; $pending = 0; $submitted = 0;
foreach ($classrooms as $c) $totalAssignments += $c['assignment_count'];

$submissions = AssignmentModel::getUserSubmissions($userId);
foreach ($submissions as $s) {
    if ($s['status'] === 'Submitted' || $s['status'] === 'Late') $submitted++;
    elseif ($s['status'] === 'Pending') $pending++;
}

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
ob_start();
?>

<!-- Stats -->
<div class="stat-grid">
  <?php foreach ([
    ['My Classrooms',   $totalClassrooms,    'bi-grid-3x3-gap-fill', '#DBEAFE','#2563EB'],
    ['Assignments',     $totalAssignments,   'bi-journal-text',      '#DCFCE7','#16A34A'],
    ['Submitted',       $submitted,          'bi-check-circle-fill', '#F3E8FF','#7C3AED'],
    ['Pending',         $pending,            'bi-clock-fill',        '#FEF3C7','#D97706'],
  ] as [$label, $val, $icon, $bg, $color]): ?>
  <div class="stat-card">
    <div class="stat-icon" style="background:<?= $bg ?>;color:<?= $color ?>">
      <i class="bi <?= $icon ?>"></i>
    </div>
    <div>
      <div class="stat-info-val"><?= $val ?></div>
      <div class="stat-info-label"><?= $label ?></div>
    </div>
  </div>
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
      <div class="empty-state" style="padding:28px">
        <i class="bi bi-grid-3x3-gap"></i>
        <h5>No classrooms yet</h5>
        <p>Join a classroom using a code, or create one.</p>
        <div style="display:flex;gap:8px;justify-content:center;margin-top:14px">
          <button class="btn btn-primary" onclick="showJoinModal()"><i class="bi bi-key"></i> Join Classroom</button>
          <button class="btn btn-outline" onclick="showCreateModal()"><i class="bi bi-plus-lg"></i> Create</button>
        </div>
      </div>
      <?php else: ?>
      <div class="classroom-grid">
        <?php foreach (array_slice($classrooms, 0, 4) as $c): ?>
        <a href="<?= APP_URL ?>/classroom.php?id=<?= $c['classroom_id'] ?>" class="classroom-card">
          <div class="classroom-card-header" style="background:<?= e($c['color']) ?>;color:<?= e($c['color']) ?>">
            <?php if ($c['subject_code']): ?>
            <div class="classroom-card-code"><?= e($c['subject_code']) ?></div>
            <?php endif; ?>
            <div class="classroom-card-name"><?= e($c['name']) ?></div>
          </div>
          <div class="classroom-card-body">
            <?php if ($c['schedule']): ?>
            <div class="classroom-meta"><i class="bi bi-clock"></i><?= e($c['schedule']) ?></div>
            <?php endif; ?>
            <?php if ($c['room']): ?>
            <div class="classroom-meta"><i class="bi bi-geo-alt"></i><?= e($c['room']) ?></div>
            <?php endif; ?>
          </div>
          <div class="classroom-footer">
            <div class="classroom-stat"><i class="bi bi-people"></i><?= $c['member_count'] ?> members</div>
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
    <!-- Profile -->
    <div class="profile-card">
      <div class="profile-card-avatar">
        <?php if (!empty($_SESSION['user_avatar'])): ?>
        <img src="<?= APP_URL ?>/assets/uploads/avatars/<?= e($_SESSION['user_avatar']) ?>" alt="Avatar">
        <?php else: ?>
        <?= e(getInitials($_SESSION['first_name']??'U', $_SESSION['last_name']??'')) ?>
        <?php endif; ?>
      </div>
      <div class="profile-card-name"><?= e($_SESSION['full_name'] ?? '') ?></div>
      <div class="profile-card-email"><?= e($_SESSION['email'] ?? '') ?></div>
      <div style="margin-top:12px;display:flex;gap:6px;justify-content:center">
        <a href="<?= APP_URL ?>/classrooms.php" class="btn btn-primary btn-sm"><i class="bi bi-key"></i> Join Class</a>
        <a href="<?= APP_URL ?>/settings.php" class="btn btn-ghost btn-sm"><i class="bi bi-gear"></i> Settings</a>
      </div>
    </div>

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
      <input type="text" id="joinCodeInput" class="form-control" placeholder="e.g. COMP016A" style="text-transform:uppercase;letter-spacing:.1em;font-size:18px;font-weight:700;text-align:center" maxlength="10">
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
