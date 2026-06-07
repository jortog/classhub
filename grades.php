<?php
// ============================================================
// grades.php – Grade Overview
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/UserModel.php';
require_once __DIR__ . '/src/models/SubjectModel.php';
require_once __DIR__ . '/src/models/AssignmentModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$role   = userRole();

// Instructors see a student's grades if ?student_id is given; otherwise redirect
if (isAdmin() && !isset($_GET['student_id'])) {
    // Show instructor view: all subjects with grading summary
}

$subjects = isAdmin()
    ? SubjectModel::getForInstructor($userId)
    : SubjectModel::getForStudent($userId);

// For student: get all submissions with grades
$submissions = [];
$bySubject   = [];

if (isStudent()) {
    $submissions = AssignmentModel::getStudentSubmissions($userId);
    foreach ($submissions as $sub) {
        $bySubject[$sub['subject_id']]['subject'] = [
            'id'   => $sub['subject_id'],
            'code' => $sub['subject_code'],
            'name' => $sub['subject_name'],
        ];
        $bySubject[$sub['subject_id']]['items'][] = $sub;
    }
}

if (isAdmin()) {
    // Instructor grade book: per subject show all students and their scores
    $filterSubject = (int)($_GET['subject_id'] ?? 0) ?: null;
    $gradebook     = [];
    foreach ($subjects as $subj) {
        if ($filterSubject && $subj['subject_id'] != $filterSubject) continue;
        $students    = SubjectModel::getEnrolledStudents($subj['subject_id']);
        $assignments = AssignmentModel::getForInstructor($userId, $subj['subject_id']);
        $gradebook[] = [
            'subject'     => $subj,
            'students'    => $students,
            'assignments' => $assignments,
        ];
    }
}

$pageTitle  = 'Grades';
$activePage = 'grades';

ob_start();
?>

<?php if (isStudent()): ?>
<!-- ── Student Grade View ────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header" style="margin-bottom:20px">
    <span class="section-title">My Grades</span>
  </div>

  <?php if (empty($bySubject)): ?>
  <div class="empty-state">
    <i class="bi bi-bar-chart"></i>
    <h5>No graded submissions yet</h5>
    <p>Your grades will appear here once your instructor reviews your work.</p>
  </div>
  <?php else: ?>

  <!-- Overall GPA Strip -->
  <?php
  $totalPoints = 0; $earnedPoints = 0; $gradedCount = 0;
  foreach ($submissions as $sub) {
      if ($sub['grade'] !== null && $sub['max_points'] > 0) {
          $totalPoints  += $sub['max_points'];
          $earnedPoints += $sub['grade'];
          $gradedCount++;
      }
  }
  $overallPct = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 1) : null;
  ?>
  <?php if ($overallPct !== null): ?>
  <div class="grade-summary-strip">
    <div class="grade-summary-item">
      <div class="grade-summary-val"><?= $overallPct ?>%</div>
      <div class="grade-summary-label">Overall</div>
    </div>
    <div class="grade-summary-item">
      <div class="grade-summary-val"><?= $gradedCount ?></div>
      <div class="grade-summary-label">Graded</div>
    </div>
    <div class="grade-summary-item">
      <div class="grade-summary-val"><?= count($submissions) - $gradedCount ?></div>
      <div class="grade-summary-label">Pending</div>
    </div>
    <div class="grade-summary-item">
      <div class="grade-summary-val"><?= letterGrade($overallPct) ?></div>
      <div class="grade-summary-label">Letter Grade</div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Per-subject tables -->
  <?php foreach ($bySubject as $sid => $group): ?>
  <?php
  $items = $group['items'];
  $subj  = $group['subject'];
  $subTotal = $subEarned = 0;
  foreach ($items as $it) {
      if ($it['grade'] !== null && $it['max_points'] > 0) {
          $subTotal   += $it['max_points'];
          $subEarned  += $it['grade'];
      }
  }
  $subPct = $subTotal > 0 ? round(($subEarned / $subTotal) * 100, 1) : null;
  ?>
  <div style="margin-bottom:28px">
    <div class="grade-subj-header">
      <span class="subj-chip" style="background:var(--clr-primary)"><?= e($subj['code']) ?></span>
      <span style="font-weight:600;font-size:14px"><?= e($subj['name']) ?></span>
      <?php if ($subPct !== null): ?>
      <span class="grade-subj-pct"><?= $subPct ?>% — <?= letterGrade($subPct) ?></span>
      <?php endif; ?>
    </div>

    <div class="grades-table-wrap">
      <table class="grades-table"><colgroup><col><col><col><col><col><col></colgroup>
        <thead>
          <tr>
            <th>Assignment</th>
            <th>Deadline</th>
            <th>Submitted</th>
            <th>Score</th>
            <th>%</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td>
            <a href="assignments.php?id=<?= $it['assignment_id'] ?>" class="grade-asgn-link">
              <?= e(truncate($it['title'], 50)) ?>
            </a>
          </td>
          <td class="grade-meta"><?= formatDate($it['deadline']) ?></td>
          <td class="grade-meta">
            <?php if ($it['submission_date']): ?>
            <?= formatDateTime($it['submission_date']) ?>
            <?php else: ?>
            <span style="color:var(--clr-muted)">—</span>
            <?php endif; ?>
          </td>
          <td class="grade-score">
            <?php if ($it['grade'] !== null): ?>
            <strong><?= $it['grade'] ?></strong> / <?= $it['max_points'] ?>
            <?php else: ?>
            <span style="color:var(--clr-muted)">—</span>
            <?php endif; ?>
          </td>
          <td class="grade-pct">
            <?php if ($it['grade'] !== null && $it['max_points'] > 0): ?>
            <?php $pct = round(($it['grade'] / $it['max_points']) * 100, 1); ?>
            <div class="grade-mini-bar" title="<?= $pct ?>%">
              <div class="grade-mini-fill <?= $pct >= 75 ? 'pass' : 'fail' ?>" style="width:<?= min($pct, 100) ?>%"></div>
            </div>
            <span style="font-size:11px"><?= $pct ?>%</span>
            <?php else: ?>
            <span style="color:var(--clr-muted)">—</span>
            <?php endif; ?>
          </td>
          <td>
            <?php
            if (!$it['submission_date']) $st = 'missing';
            elseif ($it['grade'] !== null) $st = 'graded';
            else $st = 'submitted';
            ?>
            <span class="status-badge <?= statusBadgeClass($st) ?>"><?= ucfirst($st) ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php elseif (isAdmin()): ?>
<!-- ── Instructor Grade Book ──────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header" style="margin-bottom:16px">
    <span class="section-title">Grade Book</span>
  </div>

  <!-- Subject Filter -->
  <div style="margin-bottom:20px">
    <select class="form-select" id="subjFilter" style="max-width:300px;font-size:13px" onchange="window.location='grades.php?subject_id='+this.value">
      <option value="">All Subjects</option>
      <?php foreach ($subjects as $s): ?>
      <option value="<?= $s['subject_id'] ?>" <?= (isset($_GET['subject_id']) && $_GET['subject_id'] == $s['subject_id']) ? 'selected' : '' ?>>
        <?= e($s['subject_code']) ?> — <?= e($s['subject_name']) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </div>

  <?php if (empty($gradebook)): ?>
  <div class="empty-state"><i class="bi bi-bar-chart"></i><p>No data to display.</p></div>
  <?php else: ?>
  <?php foreach ($gradebook as $gb): ?>
  <div style="margin-bottom:32px">
    <div class="grade-subj-header">
      <span class="subj-chip" style="background:var(--clr-primary)"><?= e($gb['subject']['subject_code']) ?></span>
      <span style="font-weight:600;font-size:15px"><?= e($gb['subject']['subject_name']) ?></span>
      <span style="font-size:12px;color:var(--clr-muted)"><?= count($gb['students']) ?> students · <?= count($gb['assignments']) ?> assignments</span>
    </div>

    <?php if (empty($gb['assignments']) || empty($gb['students'])): ?>
    <p style="font-size:13px;color:var(--clr-muted);margin:12px 0">No assignments or students yet.</p>
    <?php else: ?>
    <div class="grades-table-wrap" style="overflow-x:auto">
      <table class="grades-table instructor-gradebook">
        <thead>
          <tr>
            <th style="min-width:160px">Student</th>
            <?php foreach ($gb['assignments'] as $asgn): ?>
            <th style="min-width:110px;max-width:150px" title="<?= e($asgn['title']) ?>">
              <?= e(truncate($asgn['title'], 18)) ?>
              <div style="font-size:10px;font-weight:400;color:rgba(255,255,255,.7)"><?= $asgn['max_points'] ?>pts</div>
            </th>
            <?php endforeach; ?>
            <th style="min-width:80px">Average</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($gb['students'] as $st): ?>
        <?php
          $studentTotal = $studentEarned = 0;
          $scores = [];
          foreach ($gb['assignments'] as $asgn) {
              $sub = AssignmentModel::getSubmission($asgn['assignment_id'], $st['user_id']);
              $scores[$asgn['assignment_id']] = $sub;
              if ($sub && $sub['grade'] !== null && $asgn['max_points'] > 0) {
                  $studentTotal   += $asgn['max_points'];
                  $studentEarned  += $sub['grade'];
              }
          }
          $avgPct = $studentTotal > 0 ? round(($studentEarned / $studentTotal) * 100, 1) : null;
        ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="width:28px;height:28px;border-radius:50%;background:var(--clr-primary);color:#fff;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <?= e(getInitials($st['first_name'], $st['last_name'])) ?>
              </div>
              <div>
                <div style="font-size:12px;font-weight:600"><?= e($st['first_name'].' '.$st['last_name']) ?></div>
                <?php if ($st['student_number']): ?>
                <div style="font-size:10px;color:var(--clr-muted)"><?= e($st['student_number']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <?php foreach ($gb['assignments'] as $asgn): ?>
          <?php $sub = $scores[$asgn['assignment_id']]; ?>
          <td class="grade-cell <?= $sub && $sub['grade'] !== null ? 'graded' : '' ?>">
            <?php if ($sub && $sub['grade'] !== null): ?>
            <strong><?= $sub['grade'] ?></strong><span style="font-size:10px;color:var(--clr-muted)">/<?= $asgn['max_points'] ?></span>
            <?php elseif ($sub): ?>
            <span class="status-badge submitted" style="font-size:10px">Sub.</span>
            <?php else: ?>
            <span style="color:var(--clr-border)">—</span>
            <?php endif; ?>
          </td>
          <?php endforeach; ?>
          <td>
            <?php if ($avgPct !== null): ?>
            <span style="font-weight:700;color:<?= $avgPct >= 75 ? 'var(--clr-success)' : 'var(--clr-danger)' ?>"><?= $avgPct ?>%</span>
            <?php else: ?>
            <span style="color:var(--clr-muted)">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php endif; ?>

<style>
.grade-summary-strip {
  display:flex;gap:0;background:var(--clr-light);border-radius:14px;overflow:hidden;
  margin-bottom:28px;
}
.grade-summary-item {
  flex:1;text-align:center;padding:20px 16px;
  border-right:1px solid var(--clr-border);
}
.grade-summary-item:last-child { border-right:none; }
.grade-summary-val { font-size:26px;font-weight:700;color:var(--clr-primary); }
.grade-summary-label { font-size:11px;color:var(--clr-muted);margin-top:4px; }

.grade-subj-header {
  display:flex;align-items:center;gap:10px;flex-wrap:wrap;
  margin-bottom:12px;padding-bottom:12px;
  border-bottom:2px solid var(--clr-light);
}
.grade-subj-pct {
  margin-left:auto;font-size:13px;font-weight:700;
  color:var(--clr-primary);
}
.grades-table-wrap { overflow-x:auto;border-radius:10px;border:1px solid var(--clr-border); }
.grades-table td:nth-child(1),.grades-table th:nth-child(1){width:30%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.grades-table td:nth-child(2),.grades-table th:nth-child(2){width:13%}
.grades-table td:nth-child(3),.grades-table th:nth-child(3){width:18%}
.grades-table td:nth-child(4),.grades-table th:nth-child(4){width:15%}
.grades-table td:nth-child(5),.grades-table th:nth-child(5){width:12%}
.grades-table td:nth-child(6),.grades-table th:nth-child(6){width:12%} /* col-widths */
.grades-table { width:100%;border-collapse:collapse;font-size:13px;table-layout:fixed; }
.grades-table thead th {
  background:var(--clr-primary);color:#fff;
  padding:10px 14px;font-weight:600;font-size:12px;
  text-align:left;white-space:nowrap;
}
.grades-table tbody tr { border-bottom:1px solid var(--clr-border); }
.grades-table tbody tr:last-child { border-bottom:none; }
.grades-table tbody tr:hover { background:#f9f7ff; }
.grades-table tbody td { padding:10px 14px;vertical-align:middle;text-align:left; }
.grades-table thead th { text-align:left; }
.grade-asgn-link {
  color:var(--clr-primary);font-weight:500;text-decoration:none;
}
.grade-asgn-link:hover { text-decoration:underline; }
.grade-meta { font-size:12px;color:var(--clr-muted); }
.grade-score { font-size:13px; }
.grade-mini-bar {
  width:60px;height:5px;background:var(--clr-border);border-radius:3px;display:inline-block;vertical-align:middle;margin-right:4px;
}
.grade-mini-fill { height:100%;border-radius:3px; }
.grade-mini-fill.pass { background:var(--clr-success); }
.grade-mini-fill.fail { background:var(--clr-danger); }
.grade-pct { white-space:nowrap; }

/* Instructor gradebook */
.instructor-gradebook thead th { text-align:center; }
.instructor-gradebook thead th:first-child { text-align:left; }
.grade-cell { text-align:center;font-size:12px; }
.grade-cell.graded { background:#f0fdf4; }
</style>

<?php
// Helper function for letter grade
function letterGrade($pct) {
    if ($pct >= 97) return 'A+';
    if ($pct >= 93) return 'A';
    if ($pct >= 90) return 'A−';
    if ($pct >= 87) return 'B+';
    if ($pct >= 83) return 'B';
    if ($pct >= 80) return 'B−';
    if ($pct >= 75) return 'C';
    if ($pct >= 70) return 'D';
    return 'F';
}

$content = ob_get_clean();
require_once __DIR__ . '/src/views/layouts/main.php';
?>
