<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/ClassroomModel.php';
require_once __DIR__ . '/../src/models/GroupModel.php';
AuthMiddleware::requireAuth();

$userId     = currentUserId();
$classrooms = ClassroomModel::getForUser($userId);

// Gather all groups the user is in, across all classrooms
$allGroups = [];
foreach ($classrooms as $c) {
    $myGroups = GroupModel::getUserGroups($c['classroom_id'], $userId);
    foreach ($myGroups as $g) {
        $g['classroom_name'] = $c['name'];
        $g['classroom_color'] = $c['color'];
        $g['classroom_id'] = $c['classroom_id'];
        $allGroups[] = $g;
    }
}

$pageTitle  = 'Groups';
$activePage = 'groups';
ob_start();
?>

<div class="content-with-aside">
  <div>
    <?php if (empty($allGroups)): ?>
    <div class="card fade-in">
      <div class="empty-state">
        <i class="bi bi-people"></i>
        <h5>You're not in any groups</h5>
        <p>Your instructor will assign you to groups within each classroom.</p>
      </div>
    </div>
    <?php else: ?>
    <div class="group-grid">
      <?php foreach ($allGroups as $g): ?>
      <div class="group-card fade-in">
        <div class="group-card-header">
          <div class="group-card-icon"><i class="bi bi-people-fill"></i></div>
          <div style="flex:1;min-width:0">
            <div class="group-card-name"><?= e($g['group_name']) ?></div>
            <a href="<?= APP_URL ?>/classroom.php?id=<?= $g['classroom_id'] ?>&tab=groups"
               class="subj-chip" style="background:<?= e($g['classroom_color']) ?>;text-decoration:none;margin-top:3px;display:inline-block">
              <?= e($g['classroom_name']) ?>
            </a>
            <?php if (!empty($g['term_name'])): ?>
            <div style="font-size:11px;color:var(--clr-muted);margin-top:4px"><?= e($g['term_name']) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <?php if ($g['description']): ?>
        <p style="font-size:12.5px;color:var(--clr-muted);margin-bottom:12px"><?= e($g['description']) ?></p>
        <?php endif; ?>
        <div style="font-size:12px;font-weight:600;color:var(--clr-muted);margin-bottom:8px">Members (<?= count($g['members']) ?>)</div>
        <div style="display:flex;flex-wrap:wrap">
          <?php foreach ($g['members'] as $m): ?>
          <div class="member-chip">
            <div class="member-chip-avatar"><?= e(getInitials($m['first_name'],$m['last_name'])) ?></div>
            <?= e($m['first_name'].' '.$m['last_name']) ?>
            <?php if ($m['user_id'] === $userId): ?>
            <span style="font-size:10px;color:var(--clr-primary);font-weight:600">(you)</span>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- ASIDE -->
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:12px">My Classrooms</div>
      <?php foreach ($classrooms as $c): ?>
      <a href="<?= APP_URL ?>/classroom.php?id=<?= $c['classroom_id'] ?>&tab=groups"
         style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:var(--radius);text-decoration:none;color:var(--clr-body);font-size:13px;transition:background .12s"
         onmouseover="this.style.background='var(--clr-bg)'" onmouseout="this.style.background=''">
        <div style="width:8px;height:8px;border-radius:50%;background:<?= e($c['color']) ?>;flex-shrink:0"></div>
        <?= e(truncate($c['name'],28)) ?>
        <i class="bi bi-arrow-right" style="margin-left:auto;font-size:12px;color:var(--clr-faint)"></i>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
