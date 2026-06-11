<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/ClassroomModel.php';
require_once __DIR__ . '/../src/models/AssignmentModel.php';
AuthMiddleware::requireAuth();

$userId      = currentUserId();
$classrooms  = ClassroomModel::getForUser($userId);
$submissions = AssignmentModel::getUserSubmissions($userId);

// Group submissions by classroom
$byClassroom = [];
foreach ($submissions as $s) {
    $byClassroom[$s['classroom_id']] ??= [
        'name'  => $s['classroom_name'],
        'color' => $s['color'],
        'items' => [],
    ];
    $byClassroom[$s['classroom_id']]['items'][] = $s;
}

// Upcoming (not submitted)
$upcoming = AssignmentModel::getUpcoming($userId, 20);

$pageTitle  = 'Assignments';
$activePage = 'assignments';
ob_start();
?>

<div class="content-with-aside">
  <div>
    <!-- Upcoming / Pending -->
    <div class="card fade-in" style="margin-bottom:20px">
      <div class="section-header">
        <span class="section-title">Pending & Upcoming</span>
        <span style="font-size:12px;color:var(--clr-muted)"><?= count($upcoming) ?> assignments</span>
      </div>
      <?php if (empty($upcoming)): ?>
      <div class="empty-state" style="padding:20px">
        <i class="bi bi-check-circle"></i>
        <h5>All caught up!</h5>
        <p>No pending assignments. Great work! 🎉</p>
      </div>
      <?php else: ?>
      <div class="assignment-list">
        <?php foreach ($upcoming as $a): ?>
        <?php
          $dl   = strtotime($a['deadline']);
          $diff = ceil(($dl - time()) / 86400);
          $color = $diff < 0 ? 'var(--clr-danger)' : ($diff <= 2 ? 'var(--clr-warning)' : 'var(--clr-success)');
          $label = $diff < 0 ? 'Overdue' : ($diff === 0 ? 'Due today' : $diff.'d left');
        ?>
        <a href="<?= APP_URL ?>/classroom.php?id=<?= $a['classroom_id'] ?>&tab=assignments<?= !empty($a['semester_id']) ? '&sem='.(int)$a['semester_id'] : '' ?>&view=<?= $a['assignment_id'] ?>" class="assignment-item">
          <div class="assignment-item-icon" style="background:<?= e($a['color']) ?>1a;color:<?= e($a['color']) ?>">
            <i class="bi bi-journal-text"></i>
          </div>
          <div style="flex:1;min-width:0">
            <div class="assignment-item-title"><?= e($a['title']) ?></div>
            <div class="assignment-item-meta">
              <span class="subj-chip" style="background:<?= e($a['color']) ?>"><?= e($a['classroom_name']) ?></span>
              <?php if (!empty($a['subject_code'])): ?><span style="font-size:12px;color:var(--clr-muted)"><?= e($a['subject_code']) ?></span><?php endif; ?>
              &nbsp; Due <?= formatDate($a['deadline']) ?>
            </div>
          </div>
          <span style="font-size:12px;font-weight:600;color:<?= $color ?>"><?= $label ?></span>
          <span class="badge badge-pending" style="margin-left:4px">Pending</span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- All Submissions by Classroom -->
    <?php if (!empty($byClassroom)): ?>
    <?php foreach ($byClassroom as $cid => $group): ?>
    <div class="card fade-in" style="margin-bottom:16px">
      <div class="section-header">
        <div style="display:flex;align-items:center;gap:8px">
          <div style="width:10px;height:10px;border-radius:50%;background:<?= e($group['color']) ?>"></div>
          <span class="section-title"><?= e($group['name']) ?></span>
        </div>
        <a href="<?= APP_URL ?>/classroom.php?id=<?= $cid ?>&tab=assignments" class="view-all">Open Classroom</a>
      </div>
      <div class="table-wrap">
        <table class="grades-table">
          <thead>
            <tr>
              <th>Assignment</th>
              <th>Deadline</th>
              <th>Status</th>
              <th>Grade</th>
              <th>Max Pts</th>
              <th>Feedback</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($group['items'] as $item): ?>
          <tr>
            <td>
              <a href="<?= APP_URL ?>/classroom.php?id=<?= $cid ?>&tab=assignments<?= !empty($item['semester_id']) ? '&sem='.(int)$item['semester_id'] : '' ?>&view=<?= $item['assignment_id'] ?>" style="color:var(--clr-primary);font-weight:600;text-decoration:none;font-size:13px">
                <?= e($item['title']) ?>
              </a>
              <?php if (!empty($item['subject_code'])): ?>
              <div style="font-size:11px;color:var(--clr-muted);margin-top:2px"><?= e($item['subject_code']) ?></div>
              <?php endif; ?>
            </td>
            <td style="font-size:12px;color:<?= isPastDeadline($item['deadline']) ? 'var(--clr-danger)' : 'var(--clr-muted)' ?>">
              <?= formatDate($item['deadline']) ?>
            </td>
            <td><span class="badge badge-<?= strtolower($item['status']) ?>"><?= $item['status'] ?></span></td>
            <td>
              <?php if ($item['grade'] !== null): ?>
              <?php $pct = $item['max_points'] > 0 ? ($item['grade']/$item['max_points']) : 0; ?>
              <span class="grade-mini-bar"><span class="grade-mini-fill <?= $pct >= 0.75 ? 'pass' : 'fail' ?>" style="width:<?= round($pct*100) ?>%"></span></span>
              <strong><?= $item['grade'] ?></strong>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td><?= $item['max_points'] ?></td>
            <td style="font-size:12px;color:var(--clr-muted)"><?= $item['feedback'] ? e(truncate($item['feedback'],50)) : '—' ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- ASIDE: stats -->
  <div>
    <div class="card" style="margin-bottom:14px">
      <div class="card-title" style="margin-bottom:14px">Submission Summary</div>
      <?php
        $counts = ['Submitted'=>0,'Late'=>0,'Graded'=>0,'Pending'=>0];
        foreach ($submissions as $s) {
            $key = $s['status'];
            if (isset($counts[$key])) $counts[$key]++;
        }
        $badges = ['Submitted'=>'submitted','Late'=>'late','Graded'=>'graded','Pending'=>'pending'];
      ?>
      <?php foreach ($counts as $label => $count): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--clr-border)">
        <span class="badge badge-<?= $badges[$label] ?>"><?= $label ?></span>
        <strong style="font-size:16px;color:var(--clr-dark)"><?= $count ?></strong>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-title" style="margin-bottom:12px">My Classrooms</div>
      <div style="display:flex;flex-direction:column;gap:6px">
        <?php foreach ($classrooms as $c): ?>
        <a href="<?= APP_URL ?>/classroom.php?id=<?= $c['classroom_id'] ?>&tab=assignments" style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:var(--radius);text-decoration:none;color:inherit;transition:background .12s" onmouseover="this.style.background='var(--clr-bg)'" onmouseout="this.style.background=''">
          <div style="width:8px;height:8px;border-radius:50%;background:<?= e($c['color']) ?>;flex-shrink:0"></div>
          <span style="font-size:13px;font-weight:500;color:var(--clr-body)"><?= e($c['name']) ?></span>
          <span style="margin-left:auto;font-size:11px;color:var(--clr-muted)"><?= $c['assignment_count'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
