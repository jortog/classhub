<?php
// ============================================================
// subjects.php – Subject List & Detail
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

// AJAX: enroll student
if (isset($_GET['_ajax'])) {
    $body   = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $body['action'] ?? '';

    if ($action === 'unenroll') {
        $subjectId = (int)($body['subject_id'] ?? 0);
        if (!SubjectModel::isEnrolled($userId, $subjectId))
            jsonResponse(['success' => false, 'message' => 'Not enrolled.']);
        $stmt = db()->prepare('DELETE FROM subject_enrollments WHERE subject_id = ? AND student_id = ?');
        $stmt->execute([$subjectId, $userId]);
        jsonResponse(['success' => true, 'message' => 'Unenrolled successfully!']);
    }

    if ($action === 'enroll') {
        $subjectId = (int)($body['subject_id'] ?? 0);
        $subject   = SubjectModel::getById($subjectId);
        if (!$subject) jsonResponse(['success' => false, 'message' => 'Subject not found.']);
        if (SubjectModel::isEnrolled($userId, $subjectId))
            jsonResponse(['success' => false, 'message' => 'Already enrolled.']);
        SubjectModel::enroll($subjectId, $userId);
        jsonResponse(['success' => true, 'message' => 'Enrolled successfully!', 'subject' => $subject['subject_name']]);
    }

    if ($action === 'create' && isAdmin()) {
        requireCsrf();
        $id = SubjectModel::create([
            'subject_code' => strtoupper(strip_tags($body['subject_code'] ?? '')),
            'subject_name' => strip_tags($body['subject_name'] ?? ''),
            'description'  => strip_tags($body['description'] ?? ''),
            'instructor_id'=> $userId,
            'schedule'     => strip_tags($body['schedule'] ?? ''),
            'room'         => strip_tags($body['room'] ?? ''),
        ]);
        jsonResponse(['success' => true, 'id' => $id, 'message' => 'Subject created!']);
    }

    jsonResponse(['success' => false, 'message' => 'Unknown action.']);
}

// Subject detail view
$detailId = (int)($_GET['id'] ?? 0);
$detail   = null;
$enrolled = [];
$detailAssignments = [];
$detailAnnouncements = [];

if ($detailId) {
    $detail = SubjectModel::getById($detailId);
    if ($detail) {
        $enrolled  = SubjectModel::getEnrolledStudents($detailId);
        $detailAssignments   = isAdmin()
            ? AssignmentModel::getForInstructor($userId, $detailId)
            : AssignmentModel::getForStudent($userId, $detailId);
        $detailAnnouncements = isAdmin()
            ? AnnouncementModel::getForInstructor($userId, $detailId)
            : AnnouncementModel::getForStudent($userId, $detailId);
    }
}

$subjects = isAdmin()
    ? SubjectModel::getForInstructor($userId)
    : SubjectModel::getForStudent($userId);

$pageTitle  = $detail ? e($detail['subject_code']) . ' — ' . e($detail['subject_name']) : 'Subjects';
$activePage = 'subjects';

// Accent colors for subject cards
$accentColors = ['#8A70D6','#6C63FF','#7C83DB','#9B7FD4','#A78BDF','#7B68EE'];

ob_start();
?>

<?php if ($detail): ?>
<!-- ── Subject Detail View ─────────────────────────── -->
<div class="fade-in">
  <a href="subjects.php" class="back-link"><i class="bi bi-arrow-left"></i> All Subjects</a>

  <div class="card-section" style="margin-bottom:16px">
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
      <div class="subj-detail-icon">
        <i class="bi bi-book-half"></i>
      </div>
      <div style="flex:1;min-width:0">
        <div style="font-size:12px;font-weight:600;color:var(--clr-primary);text-transform:uppercase;letter-spacing:.05em"><?= e($detail['subject_code']) ?></div>
        <h2 style="margin:4px 0 6px;font-size:22px;font-weight:700"><?= e($detail['subject_name']) ?></h2>
        <?php if ($detail['description']): ?>
        <p style="font-size:13px;color:var(--clr-muted);margin:0"><?= e($detail['description']) ?></p>
        <?php endif; ?>
      </div>
      <div style="display:flex;gap:20px;flex-wrap:wrap">
        <?php if ($detail['schedule']): ?>
        <div class="subj-detail-stat">
          <i class="bi bi-clock"></i> <?= e($detail['schedule']) ?>
        </div>
        <?php endif; ?>
        <?php if ($detail['room']): ?>
        <div class="subj-detail-stat">
          <i class="bi bi-geo-alt"></i> <?= e($detail['room']) ?>
        </div>
        <?php endif; ?>
        <div class="subj-detail-stat">
          <i class="bi bi-people"></i> <?= count($enrolled) ?> students
        </div>
      </div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px" class="subject-detail-grid">
    <!-- Assignments -->
    <div class="card-section">
      <div class="section-header" style="margin-bottom:14px">
        <span class="section-title" style="font-size:15px">Assignments</span>
        <a href="assignments.php?subject=<?= $detailId ?>" class="view-all-link">View All</a>
      </div>
      <?php if (empty($detailAssignments)): ?>
      <div style="text-align:center;padding:24px;color:var(--clr-muted);font-size:13px">
        <i class="bi bi-journal-x" style="font-size:28px;display:block;margin-bottom:8px"></i>
        No assignments yet
      </div>
      <?php else: ?>
      <?php foreach (array_slice($detailAssignments, 0, 5) as $asgn): ?>
      <a href="assignments.php?id=<?= $asgn['assignment_id'] ?>" class="subj-assignment-row">
        <div>
          <div class="subj-asgn-title"><?= e($asgn['title']) ?></div>
          <div class="subj-asgn-meta"><?= formatDate($asgn['deadline']) ?></div>
        </div>
        <span class="status-badge <?= statusBadgeClass($asgn['status'] ?? 'pending') ?>"><?= e($asgn['status'] ?? 'Pending') ?></span>
      </a>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Announcements -->
    <div class="card-section">
      <div class="section-header" style="margin-bottom:14px">
        <span class="section-title" style="font-size:15px">Announcements</span>
        <a href="announcements.php?subject=<?= $detailId ?>" class="view-all-link">View All</a>
      </div>
      <?php if (empty($detailAnnouncements)): ?>
      <div style="text-align:center;padding:24px;color:var(--clr-muted);font-size:13px">
        <i class="bi bi-megaphone" style="font-size:28px;display:block;margin-bottom:8px"></i>
        No announcements yet
      </div>
      <?php else: ?>
      <?php foreach (array_slice($detailAnnouncements, 0, 5) as $ann): ?>
      <div class="subj-ann-row">
        <?php if ($ann['is_pinned']): ?>
        <i class="bi bi-pin-angle-fill" style="color:var(--clr-primary);font-size:12px;flex-shrink:0"></i>
        <?php endif; ?>
        <div style="min-width:0">
          <div class="subj-asgn-title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($ann['title']) ?></div>
          <div class="subj-asgn-meta"><?= timeAgo($ann['created_at']) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <?php if (isAdmin()): ?>
  <!-- Enrolled Students -->
  <div class="card-section">
    <div class="section-header" style="margin-bottom:14px">
      <span class="section-title" style="font-size:15px">Enrolled Students (<?= count($enrolled) ?>)</span>
    </div>
    <?php if (empty($enrolled)): ?>
    <div class="empty-state"><i class="bi bi-person-x"></i><p>No students enrolled yet.</p></div>
    <?php else: ?>
    <div class="enrolled-grid">
      <?php foreach ($enrolled as $st): ?>
      <div class="enrolled-card">
        <div class="enrolled-avatar" style="background:var(--clr-primary)">
          <?= e(getInitials($st['first_name'], $st['last_name'])) ?>
        </div>
        <div class="enrolled-info">
          <div class="enrolled-name"><?= e($st['first_name'] . ' ' . $st['last_name']) ?></div>
          <div class="enrolled-sub"><?= e($st['email']) ?></div>
          <?php if ($st['student_number']): ?>
          <div class="enrolled-sub"><?= e($st['student_number']) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php else: ?>
<!-- ── Subject List View ─────────────────────────── -->
<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">
      <?= isAdmin() ? 'My Subjects' : 'Enrolled Subjects' ?>
    </span>
    <?php if (isAdmin()): ?>
    <button class="btn-primary-ch" id="newSubjectBtn"><i class="bi bi-plus-lg"></i> New Subject</button>
    <?php endif; ?>
  </div>

  <!-- Available subjects to enroll -->
  <?php
  if (isStudent()) {
      $allSubjects = SubjectModel::getAllActive();
      $enrolledIds = array_column($subjects, 'subject_id');
      $available = array_filter($allSubjects, fn($s) => !in_array($s['subject_id'], $enrolledIds));
  }
  ?>
  <?php if (isStudent() && !empty($available ?? [])): ?>
  <div style="margin-bottom:24px">
    <div class="section-header" style="margin-bottom:14px">
      <span class="section-title" style="font-size:15px">Available Subjects</span>
    </div>
    <div class="subjects-grid">
      <?php foreach ($available as $i => $s): ?>
      <?php $color = $accentColors[$i % count($accentColors)]; ?>
      <div class="subject-card" style="--subj-color:<?= $color ?>;cursor:default">
        <div class="subject-card-top">
          <div class="subject-card-icon"><i class="bi bi-book-half"></i></div>
          <div class="subject-card-code"><?= e($s['subject_code']) ?></div>
        </div>
        <div class="subject-card-name"><?= e($s['subject_name']) ?></div>
        <?php if ($s['description']): ?>
        <div class="subject-card-desc"><?= e(truncate($s['description'], 80)) ?></div>
        <?php endif; ?>
        <div class="subject-card-footer" style="border-top:1px solid var(--clr-border);margin-top:auto">
          <button class="btn-primary-ch" style="width:100%;justify-content:center"
            onclick="enrollSubject(<?= $s['subject_id'] ?>, this)">
            <i class="bi bi-plus-lg"></i> Enroll
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="section-header" style="margin-bottom:14px">
    <span class="section-title" style="font-size:15px">My Enrolled Subjects</span>
  </div>
  <?php endif; ?>
  <?php if (empty($subjects)): ?>
  <div class="empty-state">
    <i class="bi bi-book"></i>
    <h5>No subjects found</h5>
    <p><?= isAdmin() ? 'Create your first subject to get started.' : 'You are not enrolled in any subjects.' ?></p>
  </div>
  <?php else: ?>
  <div class="subjects-grid">
    <?php foreach ($subjects as $i => $s): ?>
    <?php $color = $accentColors[$i % count($accentColors)]; ?>
    <a href="subjects.php?id=<?= $s['subject_id'] ?>" class="subject-card" style="--subj-color:<?= $color ?>">
      <div class="subject-card-top">
        <div class="subject-card-icon">
          <i class="bi bi-book-half"></i>
        </div>
        <div class="subject-card-code"><?= e($s['subject_code']) ?></div>
      </div>
      <div class="subject-card-name"><?= e($s['subject_name']) ?></div>
      <?php if ($s['description']): ?>
      <div class="subject-card-desc"><?= e(truncate($s['description'], 80)) ?></div>
      <?php endif; ?>
      <div class="subject-card-footer">
        <?php if ($s['schedule']): ?>
        <span><i class="bi bi-clock"></i> <?= e($s['schedule']) ?></span>
        <?php endif; ?>
        <?php if ($s['room']): ?>
        <span><i class="bi bi-geo-alt"></i> <?= e($s['room']) ?></span>
        <?php endif; ?>
      </div>
      <?php if (isStudent()): ?>
      <div style="padding:0 20px 14px;display:flex;justify-content:flex-end">
        <button class="btn-danger-ch" style="font-size:11px;padding:4px 10px;border-radius:6px" onclick="event.preventDefault();unenrollSubject(<?= $s['subject_id'] ?>, '<?= e(addslashes($s['subject_name'])) ?>', this)">
          <i class="bi bi-box-arrow-left"></i> Unenroll
        </button>
      </div>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<style>
/* Back link */
.back-link {
  display:inline-flex;align-items:center;gap:6px;color:var(--clr-primary);
  font-size:13px;font-weight:600;text-decoration:none;margin-bottom:14px;
  transition:opacity .15s;
}
.back-link:hover { opacity:.7; }

/* Subject detail */
.subj-detail-icon {
  width:60px;height:60px;border-radius:16px;
  background:var(--clr-light);color:var(--clr-primary);
  display:flex;align-items:center;justify-content:center;
  font-size:26px;flex-shrink:0;
}
.subj-detail-stat {
  display:flex;align-items:center;gap:5px;
  font-size:12px;color:var(--clr-muted);
}
.subj-assignment-row {
  display:flex;align-items:center;justify-content:space-between;
  padding:10px 0;border-bottom:1px solid var(--clr-border);
  text-decoration:none;color:inherit;gap:12px;
  transition:opacity .15s;
}
.subj-assignment-row:last-child { border-bottom:none; }
.subj-assignment-row:hover { opacity:.75; }
.subj-asgn-title { font-size:13px;font-weight:500;color:var(--clr-dark);margin-bottom:2px; }
.subj-asgn-meta  { font-size:11px;color:var(--clr-muted); }
.subj-ann-row { display:flex;align-items:center;gap:8px;padding:10px 0;border-bottom:1px solid var(--clr-border); }
.subj-ann-row:last-child { border-bottom:none; }

/* Enrolled grid */
.enrolled-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px; }
.enrolled-card {
  display:flex;align-items:center;gap:12px;
  padding:12px;border:1px solid var(--clr-border);border-radius:10px;
  background:#fafafa;
}
.enrolled-avatar {
  width:40px;height:40px;border-radius:50%;
  color:#fff;font-size:14px;font-weight:700;
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.enrolled-name { font-size:13px;font-weight:600;color:var(--clr-dark); }
.enrolled-sub  { font-size:11px;color:var(--clr-muted); }

/* Subject card grid */
.subjects-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px; }
.subject-card {
  display:flex;flex-direction:column;
  border-radius:16px;overflow:hidden;
  border:1px solid var(--clr-border);
  text-decoration:none;color:inherit;
  transition:box-shadow .2s,transform .2s;
  background:#fff;
}
.subject-card:hover { box-shadow:0 6px 24px rgba(138,112,214,.18);transform:translateY(-3px); }
.subject-card-top {
  background:var(--subj-color,var(--clr-primary));
  padding:20px 20px 14px;
  display:flex;justify-content:space-between;align-items:flex-start;
}
.subject-card-icon {
  width:44px;height:44px;border-radius:12px;
  background:rgba(255,255,255,.25);
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-size:20px;
}
.subject-card-code { font-size:13px;font-weight:700;color:#fff;background:rgba(0,0,0,.18);padding:4px 10px;border-radius:20px; }
.subject-card-name { font-size:15px;font-weight:700;color:var(--clr-dark);padding:14px 20px 6px; }
.subject-card-desc { font-size:12px;color:var(--clr-muted);padding:0 20px;line-height:1.5; }
.subject-card-footer {
  margin-top:auto;padding:12px 20px;
  border-top:1px solid var(--clr-border);
  display:flex;gap:14px;flex-wrap:wrap;
  font-size:11px;color:var(--clr-muted);
}
.subject-card-footer span { display:flex;align-items:center;gap:4px; }

@media(max-width:768px){
  .subject-detail-grid { grid-template-columns:1fr !important; }
}
</style>

<?php if (isAdmin() && !$detail): ?>
<script>
document.getElementById('newSubjectBtn')?.addEventListener('click', () => {
  showModal('Create Subject', `
    <div class="mb-3">
      <label class="form-label">Subject Code</label>
      <input type="text" id="sCode" class="form-control" placeholder="e.g. COSC 101" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Subject Name</label>
      <input type="text" id="sName" class="form-control" placeholder="Full subject name" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Description <span style="font-size:11px;color:var(--clr-muted)">(optional)</span></label>
      <textarea id="sDesc" class="form-control" rows="3" placeholder="Brief description..."></textarea>
    </div>
    <div class="row g-3">
      <div class="col-6">
        <label class="form-label">Schedule</label>
        <input type="text" id="sSched" class="form-control" placeholder="e.g. MWF 1:00–2:30PM">
      </div>
      <div class="col-6">
        <label class="form-label">Room</label>
        <input type="text" id="sRoom" class="form-control" placeholder="e.g. Lab 3">
      </div>
    </div>
  `, `
    <button class="btn-outline-ch" onclick="hideModal()">Cancel</button>
    <button class="btn-primary-ch" id="saveSubBtn"><i class="bi bi-check-lg"></i> Create</button>
  `);
  document.getElementById('saveSubBtn').addEventListener('click', async () => {
    const payload = {
      action:       'create',
      subject_code: document.getElementById('sCode').value.trim(),
      subject_name: document.getElementById('sName').value.trim(),
      description:  document.getElementById('sDesc').value.trim(),
      schedule:     document.getElementById('sSched').value.trim(),
      room:         document.getElementById('sRoom').value.trim(),
    };
    if (!payload.subject_code || !payload.subject_name) { toast('Code and name are required.', 'error'); return; }
    const res = await ajaxPost(`${APP_URL}/subjects.php?_ajax=1`, payload);
    if (res.success) { toast(res.message, 'success'); hideModal(); setTimeout(()=>location.reload(), 800); }
    else toast(res.message, 'error');
  });
});
</script>
<?php endif; ?>

<script>
function showEnrollSuccess(subjectName) {
  const overlay = document.createElement('div');
  overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:9999;display:flex;align-items:center;justify-content:center';
  overlay.innerHTML = `
    <div style="background:#fff;border-radius:20px;padding:40px;max-width:400px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.2);position:relative">
      <button onclick="this.closest('[style]').remove();location.reload()" style="position:absolute;top:14px;right:16px;background:none;border:none;font-size:20px;cursor:pointer;color:#888">&times;</button>
      <div style="width:60px;height:60px;border-radius:50%;background:#e8f5e9;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:28px">✅</div>
      <h3 style="font-size:22px;font-weight:800;color:#1a1a2e;margin-bottom:8px">Enrolled!</h3>
      <p style="font-size:14px;color:#7a7a8c;margin-bottom:24px">You have successfully enrolled in <strong>${subjectName}</strong>.</p>
      <button onclick="this.closest('[style]').remove();location.reload()" style="background:#8A70D6;color:#fff;border:none;border-radius:10px;padding:12px 32px;font-size:15px;font-weight:700;cursor:pointer;width:100%">Okay</button>
    </div>`;
  document.body.appendChild(overlay);
}

async function unenrollSubject(subjectId, subjectName, btn) {
  const confirmed = await new Promise(resolve => {
    const overlay = document.createElement('div');
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:9999;display:flex;align-items:center;justify-content:center';
    overlay.innerHTML = `
      <div style="background:#fff;border-radius:20px;padding:36px;max-width:380px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.2)">
        <div style="width:56px;height:56px;border-radius:50%;background:#fee2e2;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:26px">⚠️</div>
        <h3 style="font-size:20px;font-weight:800;color:#1a1a2e;margin-bottom:8px">Unenroll?</h3>
        <p style="font-size:13px;color:#7a7a8c;margin-bottom:24px">Are you sure you want to unenroll from <strong>${subjectName}</strong>? You can re-enroll anytime.</p>
        <div style="display:flex;gap:10px">
          <button id="cancelUnenroll" style="flex:1;padding:11px;border-radius:10px;border:2px solid #e8e4f5;background:#fff;font-size:14px;font-weight:600;cursor:pointer;color:#7a7a8c">Cancel</button>
          <button id="confirmUnenroll" style="flex:1;padding:11px;border-radius:10px;border:none;background:#dc2626;color:#fff;font-size:14px;font-weight:700;cursor:pointer">Yes, Unenroll</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
    overlay.querySelector('#confirmUnenroll').onclick = () => { overlay.remove(); resolve(true); };
    overlay.querySelector('#cancelUnenroll').onclick = () => { overlay.remove(); resolve(false); };
  });
  if (!confirmed) return;
  btn.disabled = true;
  try {
    const res = await fetch(APP_URL + '/subjects.php?_ajax=1', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({action:'unenroll', subject_id:subjectId})
    });
    const data = await res.json();
    if (data && data.success) {
      toast(data.message, 'success');
      setTimeout(() => location.reload(), 900);
    } else {
      toast(data.message || 'Failed', 'error');
      btn.disabled = false;
    }
  } catch(e) { toast('Error: ' + e.message, 'error'); btn.disabled = false; }
}

async function enrollSubject(subjectId, btn) {
  const subjectName = btn.closest('.subject-card').querySelector('.subject-card-name').textContent.trim();
  const confirmed = await new Promise(resolve => {
    const overlay = document.createElement('div');
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:9999;display:flex;align-items:center;justify-content:center';
    overlay.innerHTML = `
      <div style="background:#fff;border-radius:20px;padding:36px;max-width:380px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.2)">
        <div style="width:56px;height:56px;border-radius:50%;background:#f0edfb;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-size:26px">📚</div>
        <h3 style="font-size:20px;font-weight:800;color:#1a1a2e;margin-bottom:8px">Enroll?</h3>
        <p style="font-size:13px;color:#7a7a8c;margin-bottom:24px">Do you want to enroll in <strong>${subjectName}</strong>?</p>
        <div style="display:flex;gap:10px">
          <button id="cancelEnroll" style="flex:1;padding:11px;border-radius:10px;border:2px solid #e8e4f5;background:#fff;font-size:14px;font-weight:600;cursor:pointer;color:#7a7a8c">Cancel</button>
          <button id="confirmEnroll" style="flex:1;padding:11px;border-radius:10px;border:none;background:#8A70D6;color:#fff;font-size:14px;font-weight:700;cursor:pointer">Yes, Enroll</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
    overlay.querySelector('#confirmEnroll').onclick = () => { overlay.remove(); resolve(true); };
    overlay.querySelector('#cancelEnroll').onclick = () => { overlay.remove(); resolve(false); };
  });
  if (!confirmed) return;
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-hourglass"></i> Enrolling...';
  try {
    const res = await fetch(APP_URL + '/subjects.php?_ajax=1', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({action:'enroll', subject_id:subjectId, csrf_token: window.CSRF_TOKEN || document.querySelector('[name=csrf_token]')?.value || ''})
    });
    const data = await res.json();
    if (data && data.success) {
      showEnrollSuccess(data.subject);
    } else {
      toast(data.message || 'Enrollment failed', 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-plus-lg"></i> Enroll';
    }
  } catch(e) {
    alert('Error: ' + e.message);
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-plus-lg"></i> Enroll';
  }
}
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/src/views/layouts/main.php';
?>
