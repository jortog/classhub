<?php
// ============================================================
// announcements.php – Announcement Management
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/UserModel.php';
require_once __DIR__ . '/src/models/SubjectModel.php';
require_once __DIR__ . '/src/models/AnnouncementModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$role   = userRole();

// AJAX handlers
if (isset($_GET['_ajax'])) {
    $body   = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $body['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';

    if ($action === 'create' && isAdmin()) {
        requireCsrf();
        $subject = SubjectModel::getById((int)($body['subject_id'] ?? 0));
        if (!$subject || $subject['instructor_id'] != $userId) {
            jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        }
        $id = AnnouncementModel::create([
            'subject_id' => $subject['subject_id'],
            'title'      => strip_tags($body['title'] ?? ''),
            'content'    => strip_tags($body['content'] ?? ''),
            'posted_by'  => $userId,
            'is_pinned'  => (int)($body['is_pinned'] ?? 0),
        ]);
        // Notify students
        $students = SubjectModel::getEnrolledStudents($subject['subject_id']);
        $ids = array_column($students, 'user_id');
        if ($ids) UserModel::pushNotification($ids, 'announcement', $body['title'] ?? 'New Announcement', truncate($body['content'] ?? '', 80), APP_URL . '/announcements.php');
        jsonResponse(['success' => true, 'id' => $id, 'message' => 'Announcement posted!']);
    }

    if ($action === 'update' && isAdmin()) {
        requireCsrf();
        $ann = AnnouncementModel::getById((int)($body['id'] ?? 0));
        if (!$ann || $ann['instructor_id'] != $userId) jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        AnnouncementModel::update($ann['announcement_id'], [
            'title'    => strip_tags($body['title'] ?? ''),
            'content'  => strip_tags($body['content'] ?? ''),
            'is_pinned'=> (int)($body['is_pinned'] ?? 0),
        ]);
        jsonResponse(['success' => true, 'message' => 'Announcement updated!']);
    }

    if ($action === 'delete' && isAdmin()) {
        requireCsrf();
        $ann = AnnouncementModel::getById((int)($body['id'] ?? 0));
        if (!$ann || $ann['instructor_id'] != $userId) jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        AnnouncementModel::delete($ann['announcement_id']);
        jsonResponse(['success' => true, 'message' => 'Announcement deleted.']);
    }

    // Fetch list
    $sid  = (int)($_GET['subject_id'] ?? 0) ?: null;
    $list = isAdmin()
        ? AnnouncementModel::getForInstructor($userId, $sid)
        : AnnouncementModel::getForStudent($userId, $sid);
    jsonResponse(['announcements' => $list]);
}

$subjects = isAdmin()
    ? SubjectModel::getForInstructor($userId)
    : SubjectModel::getForStudent($userId);

$announcements = isAdmin()
    ? AnnouncementModel::getForInstructor($userId)
    : AnnouncementModel::getForStudent($userId);

$pageTitle  = 'Announcements';
$activePage = 'announcements';

ob_start();
?>

<div class="card-section fade-in">
  <div class="section-header">
    <span class="section-title">Announcements</span>
    <?php if (isAdmin()): ?>
    <button class="btn-primary-ch" id="newAnnBtn"><i class="bi bi-plus-lg"></i> Post Announcement</button>
    <?php endif; ?>
  </div>

  <!-- Filter -->
  <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
    <select class="form-select" id="filterSubject" style="max-width:240px;font-size:13px">
      <option value="">All Subjects</option>
      <?php foreach ($subjects as $s): ?>
      <option value="<?= $s['subject_id'] ?>"><?= e($s['subject_code']) ?> — <?= e($s['subject_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select class="form-select" id="filterPinned" style="max-width:160px;font-size:13px">
      <option value="">All</option>
      <option value="1">Pinned only</option>
    </select>
  </div>

  <div id="annList">
    <?php if (empty($announcements)): ?>
    <div class="empty-state">
      <i class="bi bi-megaphone"></i>
      <h5>No announcements yet</h5>
      <p><?= isAdmin() ? 'Post your first announcement to notify your students.' : 'Your instructors haven\'t posted any announcements.' ?></p>
    </div>
    <?php else: ?>
    <?php foreach ($announcements as $ann):
      $initials = getInitials($ann['poster_first'], $ann['poster_last']);
      $color = $ann['color'] ?? '#8A70D6';
    ?>
    <div class="announcement-item" data-subject="<?= $ann['subject_id'] ?>" data-pinned="<?= $ann['is_pinned'] ?>">
      <div class="ann-header">
        <div class="ann-avatar" style="background:<?= e($color) ?>"><?= e($initials) ?></div>
        <div class="ann-author-wrap">
          <div class="ann-author">
            <?= e($ann['poster_first'] . ' ' . $ann['poster_last']) ?>
            <?php if ($ann['is_pinned']): ?>
            <i class="bi bi-pin-angle-fill ann-pin" title="Pinned"></i>
            <?php endif; ?>
          </div>
          <div class="ann-subject">
            <span class="subj-chip" style="background:<?= e($color) ?>"><?= e($ann['subject_code']) ?></span>
            <?= e($ann['subject_name']) ?>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
          <div class="ann-time"><?= timeAgo($ann['created_at']) ?></div>
          <?php if (isAdmin()): ?>
          <button class="btn-icon-sm" style="border:1px solid var(--clr-border)" onclick='editAnnouncement(<?= json_encode(["id"=>$ann['announcement_id'],"title"=>$ann['title'],"content"=>$ann['content'],"subject_id"=>$ann['subject_id'],"is_pinned"=>$ann['is_pinned']]) ?>)'><i class="bi bi-pencil"></i></button>
          <button class="btn-icon-sm" style="border:1px solid var(--clr-border);color:var(--clr-danger)" onclick="deleteAnn(<?= $ann['announcement_id'] ?>)"><i class="bi bi-trash"></i></button>
          <?php endif; ?>
        </div>
      </div>
      <div class="ann-title"><?= e($ann['title']) ?></div>
      <div class="ann-content"><?= nl2br(e($ann['content'])) ?></div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<script>
document.getElementById('filterSubject')?.addEventListener('change', filterAnns);
document.getElementById('filterPinned')?.addEventListener('change', filterAnns);

function filterAnns() {
  const sub     = document.getElementById('filterSubject').value;
  const pinned  = document.getElementById('filterPinned').value;
  document.querySelectorAll('.announcement-item').forEach(el => {
    const subMatch    = !sub    || el.dataset.subject === sub;
    const pinnedMatch = !pinned || el.dataset.pinned === pinned;
    el.style.display  = (subMatch && pinnedMatch) ? '' : 'none';
  });
}

<?php if (isAdmin()): ?>
function openAnnModal(title, data = {}) {
  const subjects = <?= json_encode($subjects) ?>;
  const opts = subjects.map(s => `<option value="${s.subject_id}" ${data.subject_id==s.subject_id?'selected':''}>${s.subject_code} — ${s.subject_name}</option>`).join('');
  showModal(title, `
    <div class="mb-3">
      <label class="form-label">Subject</label>
      <select id="annSubject" class="form-select">${opts}</select>
    </div>
    <div class="mb-3">
      <label class="form-label">Title</label>
      <input type="text" id="annTitle" class="form-control" value="${data.title||''}" placeholder="Announcement title" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Content</label>
      <textarea id="annContent" class="form-control" rows="6" placeholder="Write your announcement...">${data.content||''}</textarea>
    </div>
    <div>
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
        <input type="checkbox" id="annPinned" ${data.is_pinned?'checked':''} style="accent-color:var(--clr-primary)">
        Pin this announcement
      </label>
    </div>
  `, `
    <button class="btn-outline-ch" onclick="hideModal()">Cancel</button>
    <button class="btn-primary-ch" id="saveAnnBtn"><i class="bi bi-check-lg"></i> ${data.id ? 'Update' : 'Post'}</button>
  `);
  document.getElementById('saveAnnBtn').addEventListener('click', async () => {
    const payload = {
      action:     data.id ? 'update' : 'create',
      id:         data.id || null,
      subject_id: parseInt(document.getElementById('annSubject').value),
      title:      document.getElementById('annTitle').value.trim(),
      content:    document.getElementById('annContent').value.trim(),
      is_pinned:  document.getElementById('annPinned').checked ? 1 : 0,
    };
    if (!payload.title || !payload.content) { toast('Title and content are required.', 'error'); return; }
    const res = await ajaxPost(`${APP_URL}/announcements.php?_ajax=1`, payload);
    if (res.success) { toast(res.message, 'success'); hideModal(); setTimeout(()=>location.reload(), 800); }
    else toast(res.message, 'error');
  });
}

document.getElementById('newAnnBtn')?.addEventListener('click', () => openAnnModal('Post Announcement'));

function editAnnouncement(data) { openAnnModal('Edit Announcement', data); }

function deleteAnn(id) {
  confirmDelete('This announcement will be permanently deleted.', async () => {
    const res = await ajaxPost(`${APP_URL}/announcements.php?_ajax=1`, { action: 'delete', id });
    if (res.success) { toast(res.message, 'success'); setTimeout(()=>location.reload(), 800); }
    else toast(res.message, 'error');
  });
}
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/src/views/layouts/main.php';
?>
