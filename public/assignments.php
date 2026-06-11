<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/ClassroomModel.php';
require_once __DIR__ . '/../src/models/AssignmentModel.php';
AuthMiddleware::requireAuth();

$userId     = currentUserId();
$classrooms = ClassroomModel::getForUser($userId);
$todo       = AssignmentModel::getUserTodo($userId);

$pending = array_values(array_filter($todo, fn($t) => !$t['is_done']));
$done    = array_values(array_filter($todo, fn($t) => $t['is_done']));
$total   = count($todo);

$pageTitle  = 'Assignments';
$activePage = 'assignments';

// Renders one to-do row (an assignment) with a completion checkbox.
function todoRow(array $a, int $userId): void {
    $sem  = !empty($a['semester_id']) ? '&sem='.(int)$a['semester_id'] : '';
    $url  = APP_URL.'/classroom.php?id='.$a['classroom_id'].'&tab=assignments'.$sem.'&view='.$a['assignment_id'];
    $isDone = (bool)$a['is_done'];
    $overdue = !$isDone && isPastDeadline($a['deadline']);
    ?>
    <a href="<?= $url ?>" class="assignment-item">
      <button type="button" class="todo-check <?= $isDone ? 'checked' : '' ?>" data-id="<?= $a['assignment_id'] ?>" data-cid="<?= $a['classroom_id'] ?>" data-done="<?= $isDone ? '1' : '0' ?>"
              onclick="event.preventDefault();event.stopPropagation();toggleTodo(this)" title="<?= $isDone ? 'Mark as not done' : 'Mark as done' ?>">
        <i class="bi bi-check-lg"></i>
      </button>
      <div style="flex:1;min-width:0">
        <div class="assignment-item-title" style="<?= $isDone ? 'text-decoration:line-through;color:var(--clr-muted)' : '' ?>"><?= e($a['title']) ?></div>
        <div class="assignment-item-meta">
          <span class="subj-chip" style="background:<?= e($a['color']) ?>"><?= e($a['classroom_name']) ?></span>
          <?php if (!empty($a['subject_code'])): ?><span style="font-size:12px;color:var(--clr-muted)"><?= e($a['subject_code']) ?></span><?php endif; ?>
          &nbsp; Due <?= formatDate($a['deadline']) ?>
        </div>
      </div>
      <?php if ($isDone): ?>
        <span class="badge badge-done">Done</span>
      <?php elseif ($overdue): ?>
        <span class="badge badge-late">Overdue</span>
      <?php else: ?>
        <span class="badge badge-pending">Pending</span>
      <?php endif; ?>
    </a>
    <?php
}

ob_start();
?>

<div class="content-with-aside">
  <div>
    <!-- Pending -->
    <div class="card fade-in" style="margin-bottom:20px">
      <div class="section-header">
        <span class="section-title">Pending</span>
        <span style="font-size:12px;color:var(--clr-muted)"><?= count($pending) ?> remaining</span>
      </div>
      <?php if (empty($pending)): ?>
      <div class="empty-state" style="padding:20px">
        <i class="bi bi-check-circle"></i>
        <h5>All caught up!</h5>
        <p><?= $total > 0 ? 'Everything on your list is done. 🎉' : 'No assignments yet. Join or open a classroom to get started.' ?></p>
      </div>
      <?php else: ?>
      <div class="assignment-list">
        <?php foreach ($pending as $a) todoRow($a, $userId); ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Done -->
    <?php if (!empty($done)): ?>
    <div class="card fade-in">
      <div class="section-header">
        <span class="section-title">Done</span>
        <span style="font-size:12px;color:var(--clr-muted)"><?= count($done) ?> completed</span>
      </div>
      <div class="assignment-list">
        <?php foreach ($done as $a) todoRow($a, $userId); ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ASIDE -->
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:12px">My Classrooms</div>
      <div style="display:flex;flex-direction:column;gap:6px">
        <?php foreach ($classrooms as $c): ?>
        <a href="<?= APP_URL ?>/classroom.php?id=<?= $c['classroom_id'] ?>&tab=assignments" style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:var(--radius);text-decoration:none;color:inherit;transition:background .12s" onmouseover="this.style.background='var(--clr-bg)'" onmouseout="this.style.background=''">
          <div style="width:8px;height:8px;border-radius:50%;background:<?= e($c['color']) ?>;flex-shrink:0"></div>
          <span style="font-size:13px;font-weight:500;color:var(--clr-body)"><?= e($c['name']) ?></span>
          <i class="bi bi-chevron-right" style="margin-left:auto;font-size:11px;color:var(--clr-faint)"></i>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<script>
async function toggleTodo(btn) {
  const id  = parseInt(btn.dataset.id);
  const cid = parseInt(btn.dataset.cid);
  const makeDone = btn.dataset.done !== '1';
  const res = await ajaxPost(`${APP_URL}/classroom.php?id=${cid}&_ajax=1`, { action:'toggle_done', assignment_id:id, done:makeDone });
  if (!res.success) { toast(res.message,'error'); return; }
  toast(res.message,'success');
  setTimeout(() => location.reload(), 500);
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
