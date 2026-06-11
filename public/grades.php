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

// Group by classroom + compute averages
$byClassroom = [];
foreach ($submissions as $s) {
    $cid = $s['classroom_id'];
    $byClassroom[$cid] ??= [
        'name'    => $s['classroom_name'],
        'color'   => $s['color'],
        'items'   => [],
        'graded'  => 0,
        'total'   => 0,
        'maxTotal'=> 0,
    ];
    $byClassroom[$cid]['items'][] = $s;
    if ($s['status'] === 'Graded' && $s['grade'] !== null) {
        $byClassroom[$cid]['graded']++;
        $byClassroom[$cid]['total']   += $s['grade'];
        $byClassroom[$cid]['maxTotal']+= $s['max_points'];
    }
}

$pageTitle  = 'Grades';
$activePage = 'grades';
ob_start();
?>

<!-- Summary cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:24px">
  <?php foreach ($byClassroom as $cid => $group): ?>
  <?php
    $avg = $group['maxTotal'] > 0 ? round(($group['total'] / $group['maxTotal']) * 100, 1) : null;
    $avgColor = $avg === null ? 'var(--clr-muted)' : ($avg >= 75 ? 'var(--clr-success)' : ($avg >= 60 ? 'var(--clr-warning)' : 'var(--clr-danger)'));
  ?>
  <a href="#classroom-<?= $cid ?>" style="text-decoration:none">
    <div class="stat-card" style="flex-direction:column;align-items:flex-start;gap:8px;border-left:4px solid <?= e($group['color']) ?>;cursor:pointer;transition:box-shadow .15s" onmouseover="this.style.boxShadow='var(--shadow-md)'" onmouseout="this.style.boxShadow=''">
      <div style="font-size:11px;font-weight:700;color:var(--clr-muted);letter-spacing:.04em;text-transform:uppercase"><?= e(truncate($group['name'],24)) ?></div>
      <div style="font-size:26px;font-weight:800;color:<?= $avgColor ?>;font-family:var(--font-display)">
        <?= $avg !== null ? $avg.'%' : '—' ?>
      </div>
      <div style="font-size:12px;color:var(--clr-muted)"><?= $group['graded'] ?> graded · <?= count($group['items']) ?> total</div>
    </div>
  </a>
  <?php endforeach; ?>
</div>

<?php if (empty($byClassroom)): ?>
<div class="card">
  <div class="empty-state">
    <i class="bi bi-bar-chart"></i>
    <h5>No grades yet</h5>
    <p>Your grades will appear here once your submissions are graded.</p>
  </div>
</div>
<?php else: ?>
<?php foreach ($byClassroom as $cid => $group): ?>
<div class="card fade-in" id="classroom-<?= $cid ?>" style="margin-bottom:20px">
  <div class="section-header">
    <div style="display:flex;align-items:center;gap:8px">
      <div style="width:12px;height:12px;border-radius:3px;background:<?= e($group['color']) ?>"></div>
      <span class="section-title"><?= e($group['name']) ?></span>
    </div>
    <a href="<?= APP_URL ?>/classroom.php?id=<?= $cid ?>&tab=assignments" class="view-all">View Classroom</a>
  </div>
  <div class="table-wrap">
    <table class="grades-table">
      <thead>
        <tr>
          <th>Assignment</th>
          <th>Deadline</th>
          <th>Status</th>
          <th>Score</th>
          <th>Max</th>
          <th>%</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($group['items'] as $item): ?>
      <?php
        $pct = ($item['grade'] !== null && $item['max_points'] > 0)
          ? round(($item['grade'] / $item['max_points']) * 100, 1) : null;
        $pctColor = $pct === null ? '' : ($pct >= 75 ? 'var(--clr-success)' : ($pct >= 60 ? 'var(--clr-warning)' : 'var(--clr-danger)'));
      ?>
      <tr>
        <td>
          <a href="<?= APP_URL ?>/classroom.php?id=<?= $cid ?>&tab=assignments<?= !empty($item['semester_id']) ? '&sem='.(int)$item['semester_id'] : '' ?>&view=<?= $item['assignment_id'] ?>" style="color:var(--clr-primary);font-weight:600;text-decoration:none">
            <?= e($item['title']) ?>
          </a>
          <?php if (!empty($item['subject_code'])): ?>
          <div style="font-size:11px;color:var(--clr-muted);margin-top:2px"><?= e($item['subject_code']) ?></div>
          <?php endif; ?>
          <?php if ($item['feedback']): ?>
          <div style="font-size:11px;color:var(--clr-muted);margin-top:2px" title="<?= e($item['feedback']) ?>">
            <i class="bi bi-chat-square-text"></i> <?= e(truncate($item['feedback'],40)) ?>
          </div>
          <?php endif; ?>
        </td>
        <td style="font-size:12px;color:<?= isPastDeadline($item['deadline']) ? 'var(--clr-danger)' : 'var(--clr-muted)' ?>">
          <?= formatDate($item['deadline']) ?>
        </td>
        <td><span class="badge badge-<?= strtolower($item['status']) ?>"><?= $item['status'] ?></span></td>
        <td style="font-weight:700;color:var(--clr-dark)"><?= $item['grade'] !== null ? $item['grade'] : '—' ?></td>
        <td style="color:var(--clr-muted)"><?= $item['max_points'] ?></td>
        <td>
          <?php if ($pct !== null): ?>
          <div style="display:flex;align-items:center;gap:6px">
            <div style="width:40px;height:5px;background:var(--clr-border);border-radius:3px;overflow:hidden">
              <div style="width:<?= $pct ?>%;height:100%;background:<?= $pctColor ?>;border-radius:3px"></div>
            </div>
            <span style="font-weight:700;color:<?= $pctColor ?>"><?= $pct ?>%</span>
          </div>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <?php if ($group['graded'] > 0): ?>
      <tfoot>
        <tr style="background:var(--clr-primary-lt)">
          <td colspan="3" style="font-weight:700;font-size:13px;color:var(--clr-primary)">Average</td>
          <td style="font-weight:700;color:var(--clr-dark)"><?= round($group['total'],1) ?></td>
          <td style="color:var(--clr-muted)"><?= $group['maxTotal'] ?></td>
          <td style="font-weight:800;color:<?= $avgColor ?>">
            <?= $group['maxTotal'] > 0 ? round(($group['total']/$group['maxTotal'])*100,1).'%' : '—' ?>
          </td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
