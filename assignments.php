<?php
// ============================================================
// assignments.php – Assignment Management
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/UserModel.php';
require_once __DIR__ . '/src/models/SubjectModel.php';
require_once __DIR__ . '/src/models/AssignmentModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$role   = userRole();

// Handle AJAX requests
if (isset($_GET['_ajax'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    if ($action === 'create' && isAdmin()) {
        requireCsrf();
        $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $subjectId = (int)($data['subject_id'] ?? 0);

        // Validate instructor owns this subject
        $subject = SubjectModel::getById($subjectId);
        if (!$subject || $subject['instructor_id'] != $userId) {
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $file = null;
        if (!empty($_FILES['attachment']['name'])) {
            $file = handleFileUpload($_FILES['attachment'], 'assign');
        }

        $id = AssignmentModel::create([
            'subject_id'  => $subjectId,
            'title'       => strip_tags($data['title'] ?? ''),
            'description' => strip_tags($data['description'] ?? ''),
            'deadline'    => $data['deadline'] ?? '',
            'max_points'  => (float)($data['max_points'] ?? 100),
            'status'      => $data['status'] ?? 'Published',
            'attachment'  => $file,
            'created_by'  => $userId,
        ]);

        // Notify enrolled students
        $students = SubjectModel::getEnrolledStudents($subjectId);
        $studentIds = array_column($students, 'user_id');
        if (!empty($studentIds)) {
            UserModel::pushNotification($studentIds, 'assignment',
                'New Assignment Posted',
                ($data['title'] ?? 'Assignment') . ' is now available.',
                APP_URL . '/assignments.php?id=' . $id
            );
        }

        jsonResponse(['success' => true, 'id' => $id, 'message' => 'Assignment created!']);
    }

    if ($action === 'delete' && isAdmin()) {
        requireCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $aid  = (int)($data['id'] ?? 0);
        $a    = AssignmentModel::getById($aid);
        if (!$a || $a['instructor_id'] != $userId) {
            jsonResponse(['success' => false, 'message' => 'Not found or access denied.'], 403);
        }
        AssignmentModel::delete($aid);
        jsonResponse(['success' => true, 'message' => 'Assignment deleted.']);
    }

    if ($action === 'grade' && isAdmin()) {
        requireCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $sid  = (int)($data['submission_id'] ?? 0);
        $grade = (float)($data['grade'] ?? 0);
        $feedback = strip_tags($data['feedback'] ?? '');
        AssignmentModel::gradeSubmission($sid, $grade, $feedback);

        // Notify student
        $stmt = db()->prepare('SELECT sub.student_id, a.title, sub.grade FROM submissions sub JOIN assignments a ON a.assignment_id = sub.assignment_id WHERE sub.submission_id = ?');
        $stmt->execute([$sid]);
        $sub = $stmt->fetch();
        if ($sub) {
            UserModel::pushNotification([$sub['student_id']], 'grade',
                'Assignment Graded',
                '"' . $sub['title'] . '" has been graded.',
                APP_URL . '/grades.php'
            );
        }

        jsonResponse(['success' => true, 'message' => 'Grade saved!']);
    }

    if ($action === 'submit' && isStudent()) {
        // File upload submission
        $aid = (int)($_POST['assignment_id'] ?? 0);
        $a   = AssignmentModel::getById($aid);
        if (!$a || !SubjectModel::isEnrolled($a['subject_id'], $userId)) {
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $file = null;
        $origName = null;
        if (!empty($_FILES['file']['name'])) {
            $file = handleFileUpload($_FILES['file'], 'sub_' . $userId);
            $origName = $_FILES['file']['name'];
            if (!$file) {
                jsonResponse(['success' => false, 'message' => 'Invalid file. Check size (max 10MB) and type.']);
            }
        }

        AssignmentModel::upsertSubmission([
            'assignment_id' => $aid,
            'student_id'    => $userId,
            'file_path'     => $file,
            'original_name' => $origName,
            'deadline'      => $a['deadline'],
        ]);

        // Notify instructor
        UserModel::pushNotification([$a['instructor_id']], 'submission',
            'New Submission',
            $_SESSION['full_name'] . ' submitted "' . $a['title'] . '".',
            APP_URL . '/assignments.php?id=' . $aid
        );

        jsonResponse(['success' => true, 'message' => 'Submission received!']);
    }

    // List assignments
    $subjectId = (int)($_GET['subject_id'] ?? 0) ?: null;
    $assignments = isAdmin()
        ? AssignmentModel::getForInstructor($userId, $subjectId)
        : AssignmentModel::getForStudent($userId, $subjectId);
    jsonResponse(['assignments' => $assignments]);
}

// Specific assignment detail view
$assignmentId = (int)($_GET['id'] ?? 0);
$assignment   = $assignmentId ? AssignmentModel::getById($assignmentId) : null;
$submissions  = [];

if ($assignment && isAdmin()) {
    if ($assignment['instructor_id'] != $userId) redirect(APP_URL . '/assignments.php');
    $submissions = AssignmentModel::getSubmissions($assignment['assignment_id']);
}

$mySubmission = ($assignment && $role === 'Student')
    ? AssignmentModel::getSubmission($assignment['assignment_id'], $userId)
    : null;

$subjects = isAdmin()
    ? SubjectModel::getForInstructor($userId)
    : SubjectModel::getForStudent($userId);

$allAssignments = isAdmin()
    ? AssignmentModel::getForInstructor($userId)
    : AssignmentModel::getForStudent($userId);

$pageTitle  = $assignment ? e($assignment['title']) : 'Assignments';
$activePage = 'assignments';

ob_start();
?>

<?php if ($assignment): ?>
<!-- ── ASSIGNMENT DETAIL VIEW ─────────────────────────────── -->
<div style="margin-bottom:16px">
  <a href="<?= APP_URL ?>/assignments.php" style="color:var(--clr-text-muted);font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:5px">
    <i class="bi bi-chevron-left"></i> Back to Assignments
  </a>
</div>

<div class="card-section fade-in">
  <div style="display:flex;align-items:flex-start;gap:14px;margin-bottom:20px">
    <div style="width:50px;height:50px;border-radius:12px;background:<?= e($assignment['color']) ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:22px;flex-shrink:0">
      <i class="bi bi-clipboard2-text-fill"></i>
    </div>
    <div style="flex:1">
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <h2 style="font-size:20px;font-weight:800;margin:0"><?= e($assignment['title']) ?></h2>
        <span class="badge-ch badge-<?= strtolower($assignment['status']) ?>"><?= e($assignment['status']) ?></span>
        <?php if (isPastDeadline($assignment['deadline'])): ?>
        <span class="badge-ch badge-late">Past Due</span>
        <?php endif; ?>
      </div>
      <div style="font-size:13px;color:var(--clr-text-muted);margin-top:5px;display:flex;gap:16px;flex-wrap:wrap">
        <span><i class="bi bi-journal-bookmark"></i> <?= e($assignment['subject_code']) ?> — <?= e($assignment['subject_name']) ?></span>
        <span><i class="bi bi-clock"></i> <?= formatDateTime($assignment['deadline']) ?></span>
        <span><i class="bi bi-trophy"></i> <?= $assignment['max_points'] ?> pts</span>
        <span><i class="bi bi-person"></i> <?= e($assignment['instr_first'] . ' ' . $assignment['instr_last']) ?></span>
      </div>
    </div>
    <?php if (isAdmin()): ?>
    <div style="display:flex;gap:8px">
      <button class="btn-outline-ch" style="padding:7px 14px;font-size:13px" onclick="openEditModal()">
        <i class="bi bi-pencil"></i> Edit
      </button>
      <button class="btn-danger-ch" style="padding:7px 14px;font-size:13px" onclick="deleteAssignment(<?= $assignment['assignment_id'] ?>)">
        <i class="bi bi-trash"></i>
      </button>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($assignment['description']): ?>
  <div style="background:var(--clr-bg);border-radius:10px;padding:16px;margin-bottom:16px">
    <div style="font-size:13px;font-weight:600;color:var(--clr-text-muted);margin-bottom:6px">INSTRUCTIONS</div>
    <p style="font-size:14px;line-height:1.65;margin:0"><?= nl2br(e($assignment['description'])) ?></p>
  </div>
  <?php endif; ?>

  <?php if ($assignment['attachment']): ?>
  <a href="<?= APP_URL ?>/assets/uploads/assignments/<?= e($assignment['attachment']) ?>" class="btn-outline-ch" style="display:inline-flex;align-items:center;gap:6px;font-size:13px" download>
    <i class="bi bi-download"></i> Download Attachment
  </a>
  <?php endif; ?>
</div>

<?php if (isStudent()): ?>
<!-- ── STUDENT SUBMISSION ────────────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-title" style="margin-bottom:16px">My Submission</div>
  <?php if ($mySubmission): ?>
  <div style="background:var(--clr-primary-xlight);border-radius:12px;padding:16px;margin-bottom:16px">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
      <div>
        <div style="font-weight:700;margin-bottom:3px"><i class="bi bi-check-circle-fill" style="color:var(--clr-primary)"></i> Submitted</div>
        <div style="font-size:13px;color:var(--clr-text-muted)"><?= formatDateTime($mySubmission['submission_date']) ?></div>
        <?php if ($mySubmission['original_name']): ?>
        <div style="font-size:13px;margin-top:4px"><i class="bi bi-file-earmark"></i> <?= e($mySubmission['original_name']) ?></div>
        <?php endif; ?>
      </div>
      <div>
        <span class="badge-ch badge-<?= strtolower($mySubmission['status']) ?>"><?= e($mySubmission['status']) ?></span>
        <?php if ($mySubmission['grade'] !== null): ?>
        <div class="grade-display" style="margin-top:6px;justify-content:flex-end">
          <span class="grade-score"><?= $mySubmission['grade'] ?></span>
          <span class="grade-max">/ <?= $assignment['max_points'] ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($mySubmission['feedback']): ?>
    <div style="margin-top:12px;padding-top:12px;border-top:1px solid rgba(138,112,214,.2)">
      <div style="font-size:12px;font-weight:600;color:var(--clr-primary);margin-bottom:4px">FEEDBACK</div>
      <p style="font-size:13.5px;margin:0"><?= nl2br(e($mySubmission['feedback'])) ?></p>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (!isPastDeadline($assignment['deadline']) || !$mySubmission): ?>
  <form id="submissionForm" enctype="multipart/form-data">
    <input type="hidden" name="assignment_id" value="<?= $assignment['assignment_id'] ?>">
    <div class="file-drop-zone">
      <input type="file" name="file" id="fileInput" style="display:none"
             accept=".pdf,.doc,.docx,.zip,.rar,.png,.jpg,.jpeg,.txt">
      <i class="bi bi-cloud-upload"></i>
      <p><span>Click to upload</span> or drag & drop your file</p>
      <p class="file-name" style="font-size:12px;color:var(--clr-primary);margin-top:6px"></p>
      <p style="font-size:11px;margin-top:4px">PDF, DOC, DOCX, ZIP, PNG, JPG — max 10MB</p>
    </div>
    <div style="margin-top:12px;display:flex;gap:8px">
      <button type="submit" class="btn-primary-ch">
        <i class="bi bi-upload"></i> <?= $mySubmission ? 'Resubmit' : 'Submit Assignment' ?>
      </button>
    </div>
  </form>
  <?php else: ?>
  <div style="text-align:center;padding:16px;color:var(--clr-text-muted);font-size:13.5px">
    <i class="bi bi-lock-fill" style="font-size:24px;display:block;margin-bottom:8px;opacity:.4"></i>
    Submission closed — deadline has passed.
  </div>
  <?php endif; ?>
</div>

<?php elseif (isAdmin()): ?>
<!-- ── INSTRUCTOR SUBMISSIONS VIEW ─────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">Submissions (<?= count($submissions) ?>)</span>
    <span style="font-size:13px;color:var(--clr-text-muted)"><?= count($submissions) ?> / <?= count(SubjectModel::getEnrolledStudents($assignment['subject_id'])) ?> students</span>
  </div>

  <?php if (empty($submissions)): ?>
  <div class="empty-state"><i class="bi bi-inbox"></i><h5>No submissions yet</h5><p>Students haven't submitted yet.</p></div>
  <?php else: ?>
  <div style="overflow-x:auto">
    <table class="course-table grades-table" style="width:100%">
      <thead>
        <tr>
          <th>Student</th>
          <th>Submitted</th>
          <th>Status</th>
          <th>File</th>
          <th>Grade</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($submissions as $sub): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="width:30px;height:30px;border-radius:50%;background:var(--clr-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0">
                <?= getInitials($sub['first_name'], $sub['last_name']) ?>
              </div>
              <div>
                <div style="font-weight:600;font-size:13.5px"><?= e($sub['first_name'] . ' ' . $sub['last_name']) ?></div>
                <div style="font-size:11.5px;color:var(--clr-text-muted)"><?= e($sub['student_number']) ?></div>
              </div>
            </div>
          </td>
          <td style="font-size:12.5px"><?= formatDateTime($sub['submission_date']) ?></td>
          <td><span class="badge-ch badge-<?= strtolower($sub['status']) ?>"><?= e($sub['status']) ?></span></td>
          <td>
            <?php if ($sub['file_path']): ?>
            <a href="<?= APP_URL ?>/assets/uploads/assignments/<?= e($sub['file_path']) ?>" download class="btn-outline-ch" style="padding:4px 10px;font-size:11.5px">
              <i class="bi bi-download"></i> <?= e(truncate($sub['original_name'] ?? 'file', 20)) ?>
            </a>
            <?php else: ?><span style="color:var(--clr-text-muted);font-size:12px">No file</span><?php endif; ?>
          </td>
          <td>
            <?php if ($sub['grade'] !== null): ?>
            <span style="font-weight:700;color:var(--clr-primary)"><?= $sub['grade'] ?>/<?= $assignment['max_points'] ?></span>
            <?php else: ?><span style="color:var(--clr-text-muted);font-size:12.5px">—</span><?php endif; ?>
          </td>
          <td>
            <button class="btn-outline-ch" style="padding:5px 12px;font-size:12px"
              onclick='openGradeModal(<?= json_encode(['id'=>$sub['submission_id'],'name'=>$sub['first_name'].' '.$sub['last_name'],'grade'=>$sub['grade'],'feedback'=>$sub['feedback'],'max'=>$assignment['max_points']]) ?>)'>
              <i class="bi bi-star"></i> Grade
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php else: ?>
<!-- ── ASSIGNMENTS LIST ───────────────────────────────────── -->

<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">
      <?= isAdmin() ? 'All Assignments' : 'My Assignments' ?>
    </span>
    <?php if (isAdmin()): ?>
    <button class="btn-primary-ch" id="newAssignBtn"><i class="bi bi-plus-lg"></i> New Assignment</button>
    <?php endif; ?>
  </div>

  <!-- Filter bar -->
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
    <select class="form-select" id="filterSubject" style="max-width:220px;font-size:13px">
      <option value="">All Subjects</option>
      <?php foreach ($subjects as $s): ?>
      <option value="<?= $s['subject_id'] ?>"><?= e($s['subject_code']) ?> — <?= e($s['subject_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select class="form-select" id="filterStatus" style="max-width:160px;font-size:13px">
      <option value="">All Status</option>
      <option value="pending">Pending</option>
      <option value="submitted">Submitted</option>
      <option value="graded">Graded</option>
      <option value="late">Late</option>
    </select>
  </div>

  <div id="assignmentsList">
    <?php if (empty($allAssignments)): ?>
    <div class="empty-state"><i class="bi bi-clipboard2"></i><h5>No assignments yet</h5>
    <p><?= isAdmin() ? 'Create your first assignment.' : 'No assignments posted yet.' ?></p></div>
    <?php else: ?>
    <?php foreach ($allAssignments as $a):
      $isPast = isPastDeadline($a['deadline']);
      $diff   = strtotime($a['deadline']) - time();
      $isSoon = $diff < 86400 && !$isPast;
      $dlClass = $isPast ? 'deadline-past' : ($isSoon ? 'deadline-urgent' : 'deadline-ok');
    ?>
    <div class="assignment-card"
         data-subject="<?= $a['subject_id'] ?>"
         data-status="<?= strtolower($a['submission_status'] ?? ($isPast ? 'late' : 'pending')) ?>"
         onclick="window.location='<?= APP_URL ?>/assignments.php?id=<?= $a['assignment_id'] ?>'">
      <div class="ac-icon" style="background:<?= e($a['color']) ?>">
        <i class="bi bi-clipboard2-text-fill"></i>
      </div>
      <div class="ac-body">
        <div class="ac-title"><?= e($a['title']) ?></div>
        <div class="ac-meta">
          <span><?= e($a['subject_code']) ?></span>
          <span class="<?= $dlClass ?>"><i class="bi bi-clock" style="margin-right:2px"></i><?= formatDateTime($a['deadline']) ?></span>
          <?php if (isStudent() && !empty($a['submission_status'])): ?>
          <span class="badge-ch badge-<?= strtolower($a['submission_status']) ?>"><?= e($a['submission_status']) ?></span>
          <?php elseif (isStudent()): ?>
          <span class="badge-ch badge-pending">Not submitted</span>
          <?php endif; ?>
          <?php if (isAdmin()): ?>
          <span><i class="bi bi-people" style="margin-right:2px"></i><?= $a['submission_count'] ?? 0 ?>/<?= $a['student_count'] ?? 0 ?></span>
          <span class="badge-ch badge-<?= strtolower($a['status']) ?>"><?= e($a['status']) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <i class="bi bi-chevron-right" style="color:var(--clr-text-muted)"></i>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<script>
// ── Filter ───────────────────────────────────────────────────
const filterSubject = document.getElementById('filterSubject');
const filterStatus  = document.getElementById('filterStatus');

function applyFilter() {
  const sub = filterSubject?.value;
  const st  = filterStatus?.value;
  document.querySelectorAll('.assignment-card').forEach(card => {
    const subMatch = !sub || card.dataset.subject === sub;
    const stMatch  = !st  || card.dataset.status === st;
    card.style.display = (subMatch && stMatch) ? '' : 'none';
  });
}

filterSubject?.addEventListener('change', applyFilter);
filterStatus?.addEventListener('change', applyFilter);

// ── New Assignment Modal (Instructor) ─────────────────────────
<?php if (isAdmin()): ?>
document.getElementById('newAssignBtn')?.addEventListener('click', () => {
  const subjects = <?= json_encode($subjects) ?>;
  const opts = subjects.map(s => `<option value="${s.subject_id}">${s.subject_code} — ${s.subject_name}</option>`).join('');
  const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0,16);

  showModal('Create New Assignment', `
    <form id="newAssignForm">
      <div class="mb-3">
        <label class="form-label">Subject</label>
        <select name="subject_id" class="form-select" required>${opts}</select>
      </div>
      <div class="mb-3">
        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-control" placeholder="Assignment title" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Instructions / Description</label>
        <textarea name="description" class="form-control" rows="4" placeholder="Describe the assignment..."></textarea>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px" class="mb-3">
        <div>
          <label class="form-label">Deadline</label>
          <input type="datetime-local" name="deadline" class="form-control" value="${tomorrow}" required>
        </div>
        <div>
          <label class="form-label">Max Points</label>
          <input type="number" name="max_points" class="form-control" value="100" min="1" max="1000">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="Published">Published</option>
          <option value="Draft">Draft</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Attachment (optional)</label>
        <div class="file-drop-zone">
          <input type="file" name="attachment" style="display:none">
          <i class="bi bi-paperclip"></i>
          <p><span>Click to attach</span> a file</p>
          <p class="file-name" style="font-size:12px;color:var(--clr-primary)"></p>
        </div>
      </div>
    </form>
  `, `
    <button class="btn-outline-ch" onclick="hideModal()">Cancel</button>
    <button class="btn-primary-ch" id="submitNewAssign"><i class="bi bi-check-lg"></i> Create</button>
  `);

  // Re-init file drop zone
  const zone = document.querySelector('#newAssignForm .file-drop-zone');
  const input = zone.querySelector('input[type=file]');
  zone.addEventListener('click', () => input.click());
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => { e.preventDefault(); zone.classList.remove('drag-over'); if(e.dataTransfer.files.length){ input.files=e.dataTransfer.files; zone.querySelector('.file-name').textContent=e.dataTransfer.files[0].name;} });
  input.addEventListener('change', () => { zone.querySelector('.file-name').textContent = input.files[0]?.name || ''; });

  document.getElementById('submitNewAssign').addEventListener('click', async () => {
    const form = document.getElementById('newAssignForm');
    const fd   = new FormData(form);
    fd.append('action', 'create');
    fd.append('csrf_token', CSRF_TOKEN);
    try {
      const res = await fetch(`${APP_URL}/assignments.php?_ajax=1`, { method: 'POST', body: fd, headers: {'X-Requested-With':'XMLHttpRequest'} });
      const data = await res.json();
      if (data.success) { toast(data.message, 'success'); hideModal(); setTimeout(()=>location.reload(), 800); }
      else toast(data.message, 'error');
    } catch { toast('Error creating assignment.', 'error'); }
  });
});

function deleteAssignment(id) {
  confirmDelete('This will permanently delete the assignment and all submissions.', async () => {
    const data = await ajaxPost(`${APP_URL}/assignments.php?_ajax=1`, { action: 'delete', id });
    if (data.success) { toast(data.message, 'success'); setTimeout(()=>window.location='<?= APP_URL ?>/assignments.php', 800); }
    else toast(data.message, 'error');
  });
}

function openGradeModal(sub) {
  showModal(`Grade: ${sub.name}`, `
    <div class="mb-3">
      <label class="form-label">Grade (out of ${sub.max})</label>
      <input type="number" id="gradeInput" class="form-control" value="${sub.grade || ''}" min="0" max="${sub.max}" step="0.5">
    </div>
    <div class="mb-3">
      <label class="form-label">Feedback</label>
      <textarea id="feedbackInput" class="form-control" rows="4" placeholder="Write feedback for the student...">${sub.feedback || ''}</textarea>
    </div>
  `, `
    <button class="btn-outline-ch" onclick="hideModal()">Cancel</button>
    <button class="btn-primary-ch" id="saveGradeBtn"><i class="bi bi-check-lg"></i> Save Grade</button>
  `);
  document.getElementById('saveGradeBtn').addEventListener('click', async () => {
    const grade    = parseFloat(document.getElementById('gradeInput').value);
    const feedback = document.getElementById('feedbackInput').value;
    const res = await ajaxPost(`${APP_URL}/assignments.php?_ajax=1`, { action: 'grade', submission_id: sub.id, grade, feedback });
    if (res.success) { toast(res.message, 'success'); hideModal(); setTimeout(()=>location.reload(), 800); }
    else toast(res.message, 'error');
  });
}
<?php endif; ?>

// ── Student submission form ────────────────────────────────────
<?php if (isStudent() && $assignment): ?>
document.getElementById('submissionForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('[type=submit]');
  btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Uploading...';
  const fd = new FormData(e.target);
  fd.append('action', 'submit');
  fd.append('csrf_token', CSRF_TOKEN);
  try {
    const res = await fetch(`${APP_URL}/assignments.php?_ajax=1`, { method: 'POST', body: fd, headers: {'X-Requested-With':'XMLHttpRequest'} });
    const data = await res.json();
    if (data.success) { toast(data.message, 'success'); setTimeout(()=>location.reload(), 900); }
    else { toast(data.message, 'error'); btn.disabled = false; btn.innerHTML = '<i class="bi bi-upload"></i> Submit Assignment'; }
  } catch { toast('Upload failed.', 'error'); btn.disabled = false; }
});
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/src/views/layouts/main.php';
?>
