<?php
require_once __DIR__ . '/../config/app.php';
AuthMiddleware::requireAuth();

$userId = currentUserId();

// AJAX
if (isset($_GET['_ajax'])) {
    $body   = getJsonBody();
    $action = $body['action'] ?? '';

    if ($action === 'join') {
        requireCsrf();
        $code = strtoupper(trim($body['code'] ?? ''));
        if (!$code) jsonResponse(['success'=>false,'message'=>'Please enter a code.']);
        $classroom = ClassroomModel::getByCode($code);
        if (!$classroom) jsonResponse(['success'=>false,'message'=>'Classroom not found. Check the code and try again.']);
        if (ClassroomModel::isMember($classroom['classroom_id'], $userId))
            jsonResponse(['success'=>false,'message'=>'You are already a member of this classroom.']);
        ClassroomModel::join($classroom['classroom_id'], $userId);
        jsonResponse(['success'=>true,'message'=>'Joined '.$classroom['name'].'!','classroom_id'=>$classroom['classroom_id']]);
    }

    if ($action === 'create') {
        requireCsrf();
        $name = strip_tags(trim($body['name'] ?? ''));
        if (!$name) jsonResponse(['success'=>false,'message'=>'Classroom name is required.']);
        $colors = ['#2563EB','#7C3AED','#0891B2','#059669','#DC2626','#D97706','#DB2777','#0F172A'];
        $id = ClassroomModel::create([
            'name'         => $name,
            'description'  => strip_tags($body['description'] ?? ''),
            'section_code' => strtoupper(strip_tags($body['section_code'] ?? $name)),
            'program_code' => strtoupper(strip_tags($body['program_code'] ?? '')),
            'year_level'   => (int)($body['year_level'] ?? 0) ?: null,
            'block'        => strtoupper(strip_tags($body['block'] ?? '')),
            'color'        => in_array($body['color']??'',$colors) ? $body['color'] : $colors[0],
            'created_by'   => $userId,
        ]);
        jsonResponse(['success'=>true,'id'=>$id,'message'=>'Classroom created!']);
    }

    if ($action === 'leave') {
        requireCsrf();
        $cid = (int)($body['classroom_id'] ?? 0);
        $role = ClassroomModel::getUserRole($cid, $userId);
        if ($role === 'Admin') {
            // Check if last admin
            $admins = array_filter(ClassroomModel::getMembers($cid), fn($m)=>$m['role']==='Admin');
            if (count($admins) <= 1) jsonResponse(['success'=>false,'message'=>'You are the only admin. Transfer admin role before leaving.']);
        }
        ClassroomModel::leave($cid, $userId);
        jsonResponse(['success'=>true,'message'=>'Left the classroom.']);
    }

    jsonResponse(['success'=>false,'message'=>'Unknown action.']);
}

$classrooms = ClassroomModel::getForUser($userId);
$pageTitle  = 'My Classrooms';
$activePage = 'classrooms';
$showCreate = isset($_GET['create']);
$colors     = ['#2563EB','#7C3AED','#0891B2','#059669','#DC2626','#D97706','#DB2777','#0F172A'];

ob_start();
?>

<div class="card fade-in">
  <div class="section-header">
    <span class="section-title">My Classrooms</span>
    <div style="display:flex;gap:8px">
      <button class="btn btn-outline" id="joinBtn"><i class="bi bi-key"></i> Join Classroom</button>
      <button class="btn btn-primary" id="createBtn"><i class="bi bi-plus-lg"></i> Create</button>
    </div>
  </div>

  <?php if (empty($classrooms)): ?>
  <div class="empty-state empty-state-compact">
    <i class="bi bi-grid-3x3-gap"></i>
    <h5>No classrooms yet</h5>
    <p>Join a classroom using a code from your admin, or create your own.</p>
    <div class="empty-actions">
      <button class="btn btn-primary" id="joinBtn2"><i class="bi bi-key"></i> Join Classroom</button>
      <button class="btn btn-outline" id="createBtn2"><i class="bi bi-plus-lg"></i> Create</button>
    </div>
  </div>
  <?php else: ?>
  <div class="classroom-grid" style="margin-top:4px">
    <?php foreach ($classrooms as $c): ?>
    <a href="<?= APP_URL ?>/classroom.php?id=<?= $c['classroom_id'] ?>" class="classroom-card">
      <div class="classroom-card-header" style="background:<?= e($c['color']) ?>;color:<?= e($c['color']) ?>">
        <?php if (!empty($c['section_code']) && strcasecmp(trim($c['section_code']), trim($c['name'])) !== 0): ?>
        <div class="classroom-card-code"><?= e($c['section_code']) ?></div>
        <?php endif; ?>
        <div class="classroom-card-name"><?= e($c['name']) ?></div>
        <div style="font-size:12px;color:rgba(255,255,255,.7);margin-top:4px">Code: <?= e($c['code']) ?></div>
      </div>
      <?php if ($c['description']): ?>
      <div class="classroom-card-body">
        <div style="font-size:12px;color:var(--clr-muted)"><?= e(truncate($c['description'],80)) ?></div>
      </div>
      <?php endif; ?>
      <div class="classroom-footer">
        <?php if (!empty($c['faculty'])): ?>
        <span style="font-size:11px;color:var(--clr-muted)"><?= e($c['faculty']) ?></span>
        <?php endif; ?>
        <?php if ($c['my_role']==='Admin'): ?>
        <span class="classroom-role-badge role-admin">Admin</span>
        <?php endif; ?>
        <?php if ($c['my_role']!=='Admin'): ?>
        <button class="btn btn-sm btn-ghost" style="margin-left:auto;color:var(--clr-danger)" onclick="event.preventDefault();event.stopPropagation();unenroll(<?= $c['classroom_id'] ?>,'<?= e(addslashes($c['name'])) ?>')"><i class="bi bi-box-arrow-right"></i> Unenroll</button>
        <?php endif; ?>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<script>
const COLORS = <?= json_encode($colors) ?>;

function openJoinModal() {
  showModal('Join a Classroom', `
    <p style="font-size:13px;color:var(--clr-muted);margin-bottom:16px">Enter the 7-character classroom code provided by your admin.</p>
    <div class="form-group">
      <label class="form-label">Classroom Code</label>
      <input type="text" id="joinCode" class="form-control" placeholder="e.g. BSCS31A" style="text-transform:uppercase;letter-spacing:.12em;font-size:20px;font-weight:700;text-align:center" maxlength="10">
    </div>
  `, `
    <button class="btn btn-ghost" onclick="hideModal()">Cancel</button>
    <button class="btn btn-primary" id="doJoin"><i class="bi bi-key"></i> Join</button>
  `);
  document.getElementById('doJoin').addEventListener('click', async () => {
    const code = document.getElementById('joinCode').value.trim().toUpperCase();
    if (!code) { toast('Enter a classroom code.','error'); return; }
    try {
      const res = await ajaxPost(`${APP_URL}/classrooms.php?_ajax=1`,{action:'join',code});
      if (res.success) {
        toast(res.message,'success');
        hideModal();
        setTimeout(()=>location.href=`${APP_URL}/classroom.php?id=${res.classroom_id}`,1200);
      } else {
        toast(res.message || 'Could not join.','error');
      }
    } catch (err) {
      toast('Error joining classroom: ' + err.message,'error');
    }
  });
}

function unenroll(id, name) {
  confirmDelete(`Unenroll from "${name}"? You can rejoin later with the code.`, async () => {
    try {
      const res = await ajaxPost(`${APP_URL}/classrooms.php?_ajax=1`,{action:'leave',classroom_id:id});
      if (res.success) { toast(res.message,'success'); setTimeout(()=>location.reload(),900); }
      else toast(res.message,'error');
    } catch (err) { toast('Error: ' + err.message,'error'); }
  });
}

function openCreateModal() {
  const colorSwatches = COLORS.map(c=>`
    <button type="button" onclick="document.getElementById('selColor').value='${c}';document.querySelectorAll('.swatch').forEach(s=>s.style.outline='none');this.style.outline='3px solid #000';this.style.outlineOffset='2px'"
      class="swatch" style="width:28px;height:28px;border-radius:7px;background:${c};border:none;cursor:pointer;transition:transform .1s" onmouseover="this.style.transform='scale(1.15)'" onmouseout="this.style.transform=''"></button>
  `).join('');

  showModal('Create Classroom', `
    <div class="form-group">
      <label class="form-label">Classroom / Section Name *</label>
      <input type="text" id="cName" class="form-control" placeholder="e.g. 1 - BSCS 3-1" required>
    </div>
    <div class="form-group">
      <label class="form-label">Section Code</label>
      <input type="text" id="cSection" class="form-control" placeholder="e.g. BSCS 3-1">
    </div>
    <div class="form-group">
      <label class="form-label">Program</label>
      <input type="text" id="cProgram" class="form-control" placeholder="BSCS">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group">
        <label class="form-label">Year Level</label>
        <input type="number" id="cLevel" class="form-control" min="1" max="5" placeholder="3">
      </div>
      <div class="form-group">
        <label class="form-label">Block</label>
        <input type="text" id="cBlock" class="form-control" placeholder="1">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Description</label>
      <textarea id="cDesc" class="form-control" rows="2" placeholder="Brief descriptionÃ¢â‚¬Â¦"></textarea>
    </div>
    <div class="form-group">
      <label class="form-label">Color</label>
      <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">${colorSwatches}</div>
      <input type="hidden" id="selColor" value="${COLORS[0]}">
    </div>
  `, `
    <button class="btn btn-ghost" onclick="hideModal()">Cancel</button>
    <button class="btn btn-primary" id="doCreate"><i class="bi bi-plus-lg"></i> Create</button>
  `);
  // Pre-select first color
  setTimeout(()=>document.querySelectorAll('.swatch')[0]?.click(),50);

  document.getElementById('doCreate').addEventListener('click', async () => {
    const payload = {
      action:'create',
      name:        document.getElementById('cName').value.trim(),
      section_code:document.getElementById('cSection').value.trim(),
      program_code:document.getElementById('cProgram').value.trim(),
      year_level:  document.getElementById('cLevel').value.trim(),
      block:       document.getElementById('cBlock').value.trim(),
      description: document.getElementById('cDesc').value.trim(),
      color:       document.getElementById('selColor').value,
    };
    if (!payload.name) { toast('Classroom name is required.','error'); return; }
    const res = await ajaxPost(`${APP_URL}/classrooms.php?_ajax=1`,payload);
    if (res.success) { toast(res.message,'success'); hideModal(); setTimeout(()=>location.href=`${APP_URL}/classroom.php?id=${res.id}`,800); }
    else toast(res.message,'error');
  });
}

document.getElementById('joinBtn')?.addEventListener('click', openJoinModal);
document.getElementById('joinBtn2')?.addEventListener('click', openJoinModal);
document.getElementById('createBtn')?.addEventListener('click', openCreateModal);
document.getElementById('createBtn2')?.addEventListener('click', openCreateModal);

<?php if ($showCreate): ?>
window.addEventListener('load', () => openCreateModal());
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>



<!-- LIVEMARKER-12345 -->


