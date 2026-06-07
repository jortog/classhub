<?php
// ============================================================
// groups.php – Group Management
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/UserModel.php';
require_once __DIR__ . '/src/models/SubjectModel.php';
require_once __DIR__ . '/src/models/GroupModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$role   = userRole();

// ── AJAX handlers ───────────────────────────────────────────
if (isset($_GET['_ajax'])) {
    $body   = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $body['action'] ?? $_GET['action'] ?? '';

    if ($action === 'create' && isAdmin()) {
        requireCsrf();
        $subject = SubjectModel::getById((int)($body['subject_id'] ?? 0));
        if (!$subject || $subject['instructor_id'] != $userId)
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        $id = GroupModel::create([
            'subject_id'  => $subject['subject_id'],
            'group_name'  => strip_tags($body['group_name'] ?? ''),
            'description' => strip_tags($body['description'] ?? ''),
            'created_by'  => $userId,
        ]);
        jsonResponse(['success' => true, 'id' => $id, 'message' => 'Group created!']);
    }

    if ($action === 'update' && isAdmin()) {
        requireCsrf();
        $grp = GroupModel::getById((int)($body['id'] ?? 0));
        if (!$grp || $grp['instructor_id'] != $userId)
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        GroupModel::update($grp['group_id'], [
            'group_name'  => strip_tags($body['group_name'] ?? ''),
            'description' => strip_tags($body['description'] ?? ''),
        ]);
        jsonResponse(['success' => true, 'message' => 'Group updated!']);
    }

    if ($action === 'delete' && isAdmin()) {
        requireCsrf();
        $grp = GroupModel::getById((int)($body['id'] ?? 0));
        if (!$grp || $grp['instructor_id'] != $userId)
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        GroupModel::delete($grp['group_id']);
        jsonResponse(['success' => true, 'message' => 'Group deleted.']);
    }

    if ($action === 'add_member' && isAdmin()) {
        requireCsrf();
        $grp = GroupModel::getById((int)($body['group_id'] ?? 0));
        if (!$grp || $grp['instructor_id'] != $userId)
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        $studentId = (int)($body['student_id'] ?? 0);
        if (!SubjectModel::isEnrolled($studentId, $grp['subject_id']))
            jsonResponse(['success' => false, 'message' => 'Student not enrolled in subject.']);
        GroupModel::addMember($grp['group_id'], $studentId);
        // Notify student
        UserModel::pushNotification(
            [$studentId], 'group',
            'Added to Group: ' . $grp['group_name'],
            'You have been added to a group in ' . $grp['subject_code'],
            APP_URL . '/groups.php'
        );
        jsonResponse(['success' => true, 'message' => 'Member added!']);
    }

    if ($action === 'remove_member' && isAdmin()) {
        requireCsrf();
        $grp = GroupModel::getById((int)($body['group_id'] ?? 0));
        if (!$grp || $grp['instructor_id'] != $userId)
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        GroupModel::removeMember($grp['group_id'], (int)($body['student_id'] ?? 0));
        jsonResponse(['success' => true, 'message' => 'Member removed.']);
    }

    // Fetch students for a subject (for add-member dropdown)
    if ($action === 'get_students' && isAdmin()) {
        $subjectId = (int)($_GET['subject_id'] ?? 0);
        $students  = SubjectModel::getEnrolledStudents($subjectId);
        jsonResponse(['students' => $students]);
    }

    // Fetch groups list
    $sid    = (int)($_GET['subject_id'] ?? 0) ?: null;
    $groups = isAdmin()
        ? GroupModel::getForInstructor($userId, $sid)
        : GroupModel::getForStudent($userId, $sid);
    jsonResponse(['groups' => $groups]);
}

$subjects = isAdmin()
    ? SubjectModel::getForInstructor($userId)
    : SubjectModel::getForStudent($userId);

$groups = isAdmin()
    ? GroupModel::getForInstructor($userId)
    : GroupModel::getForStudent($userId);

$pageTitle  = 'Groups';
$activePage = 'groups';

ob_start();
?>

<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">Groups</span>
    <?php if (isAdmin()): ?>
    <button class="btn-primary-ch" id="newGroupBtn"><i class="bi bi-plus-lg"></i> New Group</button>
    <?php endif; ?>
  </div>

  <!-- Filter -->
  <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
    <select class="form-select" id="filterSubject" style="max-width:260px;font-size:13px">
      <option value="">All Subjects</option>
      <?php foreach ($subjects as $s): ?>
      <option value="<?= $s['subject_id'] ?>"><?= e($s['subject_code']) ?> — <?= e($s['subject_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <?php if (empty($groups)): ?>
  <div class="empty-state">
    <i class="bi bi-people"></i>
    <h5>No groups yet</h5>
    <p><?= isAdmin() ? 'Create your first group to organize students.' : 'You haven\'t been assigned to any groups yet.' ?></p>
  </div>
  <?php else: ?>
  <div class="group-grid" id="groupGrid">
    <?php foreach ($groups as $grp): ?>
    <div class="group-card" data-subject="<?= $grp['subject_id'] ?>">
      <div class="group-card-header">
        <div class="group-icon"><i class="bi bi-people-fill"></i></div>
        <div class="group-meta">
          <div class="group-name"><?= e($grp['group_name']) ?></div>
          <div class="group-subject">
            <span class="subj-chip" style="background:var(--clr-primary)"><?= e($grp['subject_code']) ?></span>
            <?= e($grp['subject_name']) ?>
          </div>
        </div>
        <?php if (isAdmin()): ?>
        <div class="group-actions">
          <button class="btn-icon-sm" title="Manage Members" onclick="manageMembers(<?= $grp['group_id'] ?>, '<?= e(addslashes($grp['group_name'])) ?>', <?= $grp['subject_id'] ?>)">
            <i class="bi bi-person-plus"></i>
          </button>
          <button class="btn-icon-sm" title="Edit Group" onclick='editGroup(<?= json_encode(["id"=>$grp['group_id'],"group_name"=>$grp['group_name'],"description"=>$grp['description'],"subject_id"=>$grp['subject_id']]) ?>)'>
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn-icon-sm" style="color:var(--clr-danger)" title="Delete Group" onclick="deleteGroup(<?= $grp['group_id'] ?>)">
            <i class="bi bi-trash"></i>
          </button>
        </div>
        <?php endif; ?>
      </div>

      <?php if (!empty($grp['description'])): ?>
      <div class="group-desc"><?= e($grp['description']) ?></div>
      <?php endif; ?>

      <div class="group-members-label">
        <i class="bi bi-people"></i> Members (<?= count($grp['members'] ?? []) ?>)
      </div>
      <div class="group-members">
        <?php if (empty($grp['members'])): ?>
        <span style="font-size:12px;color:var(--clr-muted)">No members yet</span>
        <?php else: ?>
        <?php foreach ($grp['members'] as $m): ?>
        <div class="member-chip">
          <div class="member-avatar" style="background:var(--clr-primary)">
            <?= e(getInitials($m['first_name'], $m['last_name'])) ?>
          </div>
          <span><?= e($m['first_name'] . ' ' . $m['last_name']) ?></span>
          <?php if (isAdmin()): ?>
          <button class="member-remove" onclick="removeMember(<?= $grp['group_id'] ?>, <?= $m['user_id'] ?>, this)" title="Remove">
            <i class="bi bi-x"></i>
          </button>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<style>
.group-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 16px;
}
.group-card {
  background: #fff;
  border: 1px solid var(--clr-border);
  border-radius: 14px;
  padding: 18px;
  transition: box-shadow .2s, transform .2s;
}
.group-card:hover { box-shadow: 0 4px 18px rgba(138,112,214,.13); transform: translateY(-2px); }
.group-card-header { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 12px; }
.group-icon {
  width: 42px; height: 42px;
  background: var(--clr-light);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  color: var(--clr-primary); font-size: 18px; flex-shrink: 0;
}
.group-meta { flex: 1; min-width: 0; }
.group-name { font-weight: 600; font-size: 15px; color: var(--clr-dark); margin-bottom: 4px; }
.group-subject { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--clr-muted); flex-wrap: wrap; }
.group-actions { display: flex; gap: 6px; flex-shrink: 0; }
.group-desc { font-size: 13px; color: var(--clr-muted); margin-bottom: 14px; line-height: 1.5; }
.group-members-label { font-size: 12px; font-weight: 600; color: var(--clr-dark); margin-bottom: 10px; display: flex; align-items: center; gap: 5px; }
.group-members { display: flex; flex-wrap: wrap; gap: 8px; }
.member-chip {
  display: flex; align-items: center; gap: 6px;
  background: var(--clr-bg);
  border: 1px solid var(--clr-border);
  border-radius: 20px;
  padding: 4px 10px 4px 4px;
  font-size: 12px;
}
.member-avatar {
  width: 22px; height: 22px;
  border-radius: 50%;
  color: #fff; font-size: 9px; font-weight: 700;
  display: flex; align-items: center; justify-content: center;
}
.member-remove {
  background: none; border: none; padding: 0; cursor: pointer;
  color: var(--clr-muted); line-height: 1; font-size: 12px;
  transition: color .15s;
}
.member-remove:hover { color: var(--clr-danger); }
</style>

<script>
document.getElementById('filterSubject')?.addEventListener('change', function() {
  const val = this.value;
  document.querySelectorAll('.group-card').forEach(el => {
    el.style.display = !val || el.dataset.subject === val ? '' : 'none';
  });
});

<?php if (isAdmin()): ?>
const ALL_SUBJECTS = <?= json_encode($subjects) ?>;

function openGroupModal(title, data = {}) {
  const opts = ALL_SUBJECTS.map(s =>
    `<option value="${s.subject_id}" ${data.subject_id==s.subject_id?'selected':''}>${s.subject_code} — ${s.subject_name}</option>`
  ).join('');
  showModal(title, `
    <div class="mb-3">
      <label class="form-label">Subject</label>
      <select id="grpSubject" class="form-select">${opts}</select>
    </div>
    <div class="mb-3">
      <label class="form-label">Group Name</label>
      <input type="text" id="grpName" class="form-control" value="${data.group_name||''}" placeholder="e.g. Team Alpha" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Description <span style="font-size:11px;color:var(--clr-muted)">(optional)</span></label>
      <textarea id="grpDesc" class="form-control" rows="3" placeholder="Brief description...">${data.description||''}</textarea>
    </div>
  `, `
    <button class="btn-outline-ch" onclick="hideModal()">Cancel</button>
    <button class="btn-primary-ch" id="saveGrpBtn"><i class="bi bi-check-lg"></i> ${data.id ? 'Update' : 'Create'}</button>
  `);
  document.getElementById('saveGrpBtn').addEventListener('click', async () => {
    const payload = {
      action:      data.id ? 'update' : 'create',
      id:          data.id || null,
      subject_id:  parseInt(document.getElementById('grpSubject').value),
      group_name:  document.getElementById('grpName').value.trim(),
      description: document.getElementById('grpDesc').value.trim(),
    };
    if (!payload.group_name) { toast('Group name is required.', 'error'); return; }
    const res = await ajaxPost(`${APP_URL}/groups.php?_ajax=1`, payload);
    if (res.success) { toast(res.message, 'success'); hideModal(); setTimeout(()=>location.reload(), 800); }
    else toast(res.message, 'error');
  });
}

document.getElementById('newGroupBtn')?.addEventListener('click', () => openGroupModal('Create Group'));

function editGroup(data) { openGroupModal('Edit Group', data); }

function deleteGroup(id) {
  confirmDelete('This group and all its member assignments will be permanently deleted.', async () => {
    const res = await ajaxPost(`${APP_URL}/groups.php?_ajax=1`, { action: 'delete', id });
    if (res.success) { toast(res.message, 'success'); setTimeout(()=>location.reload(), 800); }
    else toast(res.message, 'error');
  });
}

async function manageMembers(groupId, groupName, subjectId) {
  // Fetch enrolled students
  const data = await ajaxGet(`${APP_URL}/groups.php?_ajax=1&action=get_students&subject_id=${subjectId}`);
  const students = data.students || [];
  const opts = students.map(s =>
    `<option value="${s.user_id}">${s.first_name} ${s.last_name} (${s.student_number||''})</option>`
  ).join('');

  showModal(`Add Member — ${groupName}`, `
    <p style="font-size:13px;color:var(--clr-muted);margin-bottom:16px">Select a student enrolled in this subject to add to the group.</p>
    ${students.length === 0
      ? '<div class="empty-state" style="padding:20px"><i class="bi bi-person-x"></i><p>No enrolled students found.</p></div>'
      : `<div class="mb-3">
           <label class="form-label">Student</label>
           <select id="memberSelect" class="form-select">${opts}</select>
         </div>`
    }
  `, students.length ? `
    <button class="btn-outline-ch" onclick="hideModal()">Cancel</button>
    <button class="btn-primary-ch" id="addMemberBtn"><i class="bi bi-person-plus"></i> Add Member</button>
  ` : `<button class="btn-outline-ch" onclick="hideModal()">Close</button>`);

  document.getElementById('addMemberBtn')?.addEventListener('click', async () => {
    const studentId = parseInt(document.getElementById('memberSelect').value);
    const res = await ajaxPost(`${APP_URL}/groups.php?_ajax=1`, { action: 'add_member', group_id: groupId, student_id: studentId });
    if (res.success) { toast(res.message, 'success'); hideModal(); setTimeout(()=>location.reload(), 800); }
    else toast(res.message, 'error');
  });
}

async function removeMember(groupId, studentId, btn) {
  if (!confirm('Remove this member from the group?')) return;
  const res = await ajaxPost(`${APP_URL}/groups.php?_ajax=1`, { action: 'remove_member', group_id: groupId, student_id: studentId });
  if (res.success) { toast(res.message, 'success'); btn.closest('.member-chip').remove(); }
  else toast(res.message, 'error');
}
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/src/views/layouts/main.php';
?>
