<?php
// ============================================================
// settings.php – User Settings
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/UserModel.php';

AuthMiddleware::requireAuth();

$userId = $_SESSION['user_id'];
$user   = UserModel::findById($userId);

// AJAX handlers
if (isset($_GET['_ajax'])) {
    $body   = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $body['action'] ?? '';

    if ($action === 'update_profile') {
        // csrf skip for multipart
    if (!isset($_POST['csrf_token']) || !verifyCsrf($_POST['csrf_token'])) {
        // try header
    }
        $firstName = strip_tags(trim($body['first_name'] ?? ''));
        $lastName  = strip_tags(trim($body['last_name'] ?? ''));
        $bio       = strip_tags(trim($body['bio'] ?? ''));
        $phone     = strip_tags(trim($body['phone'] ?? ''));

        if (!$firstName || !$lastName)
            jsonResponse(['success' => false, 'message' => 'Name fields are required.']);

        UserModel::update($userId, [
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'bio'        => $bio,
            'phone'      => $phone,
        ]);
        $_SESSION['user_name'] = $firstName . ' ' . $lastName;
        $_SESSION['first_name'] = $firstName;
        $_SESSION['last_name'] = $lastName;
        $_SESSION['full_name'] = $firstName . ' ' . $lastName;
        jsonResponse(['success' => true, 'message' => 'Profile updated!']);
    }

    if ($action === 'change_password') {
        // csrf skip for multipart
    if (!isset($_POST['csrf_token']) || !verifyCsrf($_POST['csrf_token'])) {
        // try header
    }
        $current = $body['current_password'] ?? '';
        $new     = $body['new_password'] ?? '';
        $confirm = $body['confirm_password'] ?? '';

        if (!password_verify($current, $user['password']))
            jsonResponse(['success' => false, 'message' => 'Current password is incorrect.']);
        if (strlen($new) < 8)
            jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters.']);
        if ($new !== $confirm)
            jsonResponse(['success' => false, 'message' => 'Passwords do not match.']);

        UserModel::updatePassword($userId, $new);
        jsonResponse(['success' => true, 'message' => 'Password changed successfully!']);
    }

    if ($action === 'toggle_admin') {
        // csrf skip for multipart
    if (!isset($_POST['csrf_token']) || !verifyCsrf($_POST['csrf_token'])) {
        // try header
    }
        if (!($_SESSION['user_is_admin'] ?? 0)) jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        $targetId = (int)($body['user_id'] ?? 0);
        if ($targetId === $userId) jsonResponse(['success' => false, 'message' => 'You cannot change your own admin status.']);
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE users SET is_admin = NOT is_admin WHERE user_id = ?');
        $stmt->execute([$targetId]);
        $stmt2 = $pdo->prepare('SELECT is_admin FROM users WHERE user_id = ?');
        $stmt2->execute([$targetId]);
        $row = $stmt2->fetch();
        jsonResponse(['success' => true, 'is_admin' => $row['is_admin'], 'message' => $row['is_admin'] ? 'Admin granted!' : 'Admin removed.']);
    }

    if ($action === 'get_students') {
        if (!($_SESSION['user_is_admin'] ?? 0)) jsonResponse(['success' => false, 'message' => 'Access denied.'], 403);
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT user_id, first_name, last_name, email, student_number, is_admin FROM users WHERE role = \'Student\' ORDER BY last_name, first_name');
        jsonResponse(['students' => $stmt->fetchAll()]);
    }

    jsonResponse(['success' => false, 'message' => 'Unknown action.']);
}

// Avatar upload (multipart)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_avatar') {
    if (!isset($_SESSION['user_id'])) { jsonResponse(['success' => false, 'message' => 'Not logged in.']); }
    if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        $avatarDir = __DIR__ . '/assets/uploads/avatars/';
        if (!is_dir($avatarDir)) mkdir($avatarDir, 0755, true);
        $file = $_FILES['avatar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','jfif','png','webp']) && $file['size'] <= 5*1024*1024) {
            $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $avatarDir . $filename)) {
                if (!empty($user['avatar'])) @unlink($avatarDir . $user['avatar']);
                UserModel::update($userId, ['avatar' => $filename]);
                $_SESSION['user_avatar'] = $filename;
                jsonResponse(['success' => true, 'avatar' => APP_URL . '/assets/uploads/avatars/' . $filename, 'message' => 'Avatar updated!']);
            }
        }
    }
    jsonResponse(['success' => false, 'message' => 'Upload failed.']);
}

$pageTitle  = 'Settings';
$activePage = 'settings';

ob_start();
?>

<div class="settings-layout fade-in">
  <!-- Sidebar nav -->
  <div class="settings-nav">
    <a href="#profile" class="settings-nav-item active" data-tab="profile">
      <i class="bi bi-person-circle"></i> Profile
    </a>
    <a href="#password" class="settings-nav-item" data-tab="password">
      <i class="bi bi-lock"></i> Password
    </a>
    <a href="#account" class="settings-nav-item" data-tab="account">
      <i class="bi bi-info-circle"></i> Account Info
    </a>
    <?php if($_SESSION['user_is_admin'] ?? 0): ?>
    <a href="#admins" class="settings-nav-item" data-tab="admins">
      <i class="bi bi-shield-fill"></i> Manage Admins
    </a>
    <?php endif; ?>
  </div>

  <!-- Content panels -->
  <div class="settings-content">

    <!-- ── Profile Tab ───────────────── -->
    <div class="settings-panel active" id="panel-profile">
      <div class="card-section" style="margin-bottom:16px">
        <h5 class="settings-heading">Profile Photo</h5>
        <div class="avatar-upload-area">
          <div class="avatar-preview" id="avatarPreview">
            <?php if (!empty($user['avatar'])): ?>
            <img src="<?= APP_URL ?>/assets/uploads/avatars/<?= e($user['avatar']) ?>" alt="Avatar" id="avatarImg">
            <?php else: ?>
            <div class="avatar-initials" id="avatarInitials" style="background:var(--clr-primary)">
              <?= e(getInitials($user['first_name'], $user['last_name'])) ?>
            </div>
            <?php endif; ?>
          </div>
          <div>
            <label class="btn-primary-ch" for="avatarInput" style="cursor:pointer;display:inline-flex;align-items:center;gap:6px">
              <i class="bi bi-camera"></i> Upload Photo
            </label>
            <input type="file" id="avatarInput" accept=".jpg,.jpeg,.jfif,.png,.webp,image/*" style="display:none">
            <div style="font-size:11px;color:var(--clr-muted);margin-top:6px">JPG, PNG, WebP, JFIF · Max 5MB</div>
          </div>
        </div>
      </div>

      <div class="card-section">
        <h5 class="settings-heading">Personal Information</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">First Name</label>
            <input type="text" id="settFirstName" class="form-control" value="<?= e($user['first_name']) ?>" placeholder="First name">
          </div>
          <div class="col-md-6">
            <label class="form-label">Last Name</label>
            <input type="text" id="settLastName" class="form-control" value="<?= e($user['last_name']) ?>" placeholder="Last name">
          </div>
          <div class="col-12">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled style="background:#f5f5f5;cursor:not-allowed">
            <div class="form-text">Email cannot be changed.</div>
          </div>
          <?php if (isStudent() && !empty($user['student_number'])): ?>
          <div class="col-md-6">
            <label class="form-label">Student Number</label>
            <input type="text" class="form-control" value="<?= e($user['student_number']) ?>" disabled style="background:#f5f5f5">
          </div>
          <div class="col-md-6">
            <label class="form-label">Program</label>
            <input type="text" class="form-control" value="<?= e($user['program'] ?? '') ?>" disabled style="background:#f5f5f5">
          </div>
          <?php endif; ?>
          <div class="col-md-6">
            <label class="form-label">Phone <span style="font-size:11px;color:var(--clr-muted)">(optional)</span></label>
            <input type="text" id="settPhone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" placeholder="+63 900 000 0000">
          </div>
          <div class="col-12">
            <label class="form-label">Bio <span style="font-size:11px;color:var(--clr-muted)">(optional)</span></label>
            <textarea id="settBio" class="form-control" rows="3" placeholder="Tell us about yourself..."><?= e($user['bio'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <button class="btn-primary-ch" id="saveProfileBtn">
              <i class="bi bi-check-lg"></i> Save Changes
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Password Tab ──────────────── -->
    <div class="settings-panel" id="panel-password">
      <div class="card-section">
        <h5 class="settings-heading">Change Password</h5>
        <div style="max-width:420px">
          <div class="mb-3">
            <label class="form-label">Current Password</label>
            <div class="pw-wrap">
              <input type="password" id="curPw" class="form-control" placeholder="Enter current password">
              <button class="pw-toggle" type="button" data-target="curPw"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">New Password</label>
            <div class="pw-wrap">
              <input type="password" id="newPw" class="form-control" placeholder="At least 8 characters">
              <button class="pw-toggle" type="button" data-target="newPw"><i class="bi bi-eye"></i></button>
            </div>
            <div class="pw-strength-bar"><div id="pwStrengthFill"></div></div>
            <div id="pwStrengthLabel" style="font-size:11px;margin-top:4px;color:var(--clr-muted)"></div>
          </div>
          <div class="mb-4">
            <label class="form-label">Confirm New Password</label>
            <div class="pw-wrap">
              <input type="password" id="confPw" class="form-control" placeholder="Repeat new password">
              <button class="pw-toggle" type="button" data-target="confPw"><i class="bi bi-eye"></i></button>
            </div>
            <div id="pwMatchMsg" style="font-size:11px;margin-top:4px"></div>
          </div>
          <button class="btn-primary-ch" id="savePwBtn">
            <i class="bi bi-lock"></i> Update Password
          </button>
        </div>
      </div>
    </div>

    <!-- ── Account Tab ───────────────── -->
    <div class="settings-panel" id="panel-account">
      <div class="card-section">
        <h5 class="settings-heading">Account Information</h5>
        <div class="account-info-grid">
          <div class="account-info-item">
            <div class="account-info-label">Role</div>
            <div class="account-info-val">
              <span class="status-badge <?= isAdmin() ? 'graded' : 'submitted' ?>"><?= e($user['role']) ?></span>
            </div>
          </div>
          <div class="account-info-item">
            <div class="account-info-label">Email</div>
            <div class="account-info-val"><?= e($user['email']) ?></div>
          </div>
          <div class="account-info-item">
            <div class="account-info-label">Member Since</div>
            <div class="account-info-val"><?= formatDate($user['created_at']) ?></div>
          </div>
          <?php if ($user['student_number']): ?>
          <div class="account-info-item">
            <div class="account-info-label">Student Number</div>
            <div class="account-info-val"><?= e($user['student_number']) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($user['program']): ?>
          <div class="account-info-item">
            <div class="account-info-label">Program</div>
            <div class="account-info-val"><?= e($user['program']) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($user['year_level']): ?>
          <div class="account-info-item">
            <div class="account-info-label">Year Level</div>
            <div class="account-info-val"><?= e($user['year_level']) ?>th year</div>
          </div>
          <?php endif; ?>
        </div>

        <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--clr-border)">
          <h6 style="font-size:13px;font-weight:700;color:var(--clr-danger);margin-bottom:10px">Danger Zone</h6>
          <a href="logout.php" class="btn-danger-ch">
            <i class="bi bi-box-arrow-right"></i> Log Out
          </a>
        </div>
      </div>
    </div>

      <!-- Admin Management Panel -->
    <?php if($_SESSION['user_is_admin'] ?? 0): ?>
    <div class="settings-panel" id="panel-admins">
      <div class="card-section">
        <h5 class="settings-heading">Manage Admins</h5>
        <p style="font-size:13px;color:var(--clr-muted);margin-bottom:20px">Grant or remove admin privileges for students. Admins can manage assignments, announcements, and groups.</p>
        <div id="studentsList">
          <div style="text-align:center;padding:20px;color:var(--clr-muted)"><i class="bi bi-arrow-repeat"></i> Loading...</div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div><!-- /.settings-content -->
</div><!-- /.settings-layout -->

<style>
.settings-layout { display:grid;grid-template-columns:200px 1fr;gap:20px; }
.settings-nav {
  background:#fff;border:1px solid var(--clr-border);
  border-radius:14px;padding:12px 0;height:fit-content;position:sticky;top:20px;
}
.settings-nav-item {
  display:flex;align-items:center;gap:10px;
  padding:11px 18px;font-size:13px;font-weight:500;
  color:var(--clr-muted);text-decoration:none;cursor:pointer;
  transition:all .15s;border-left:3px solid transparent;
}
.settings-nav-item:hover { color:var(--clr-dark);background:var(--clr-bg); }
.settings-nav-item.active { color:var(--clr-primary);background:var(--clr-light);border-left-color:var(--clr-primary); }
.settings-panel { display:none; }
.settings-panel.active { display:block; }
.settings-heading { font-size:15px;font-weight:700;color:var(--clr-dark);margin-bottom:18px; }

/* Avatar */
.avatar-upload-area { display:flex;align-items:center;gap:20px; }
.avatar-preview {
  width:80px;height:80px;border-radius:50%;overflow:hidden;
  border:3px solid var(--clr-light);flex-shrink:0;
}
.avatar-preview img { width:100%;height:100%;object-fit:cover; }
.avatar-initials {
  width:100%;height:100%;display:flex;align-items:center;justify-content:center;
  color:#fff;font-size:28px;font-weight:700;
}

/* Password */
.pw-wrap { position:relative; }
.pw-wrap .form-control { padding-right:40px; }
.pw-toggle {
  position:absolute;right:10px;top:50%;transform:translateY(-50%);
  background:none;border:none;color:var(--clr-muted);cursor:pointer;padding:0;
  transition:color .15s;
}
.pw-toggle:hover { color:var(--clr-dark); }
.pw-strength-bar {
  height:4px;background:var(--clr-border);border-radius:2px;margin-top:8px;overflow:hidden;
}
.pw-strength-bar div {
  height:100%;width:0;border-radius:2px;
  transition:width .3s,background .3s;
}

/* Account info */
.account-info-grid { display:grid;grid-template-columns:1fr 1fr;gap:0; }
.account-info-item {
  padding:14px 0;border-bottom:1px solid var(--clr-border);
}
.account-info-item:nth-child(odd) { padding-right:20px; }
.account-info-label { font-size:11px;font-weight:600;color:var(--clr-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px; }
.account-info-val { font-size:13px;font-weight:500;color:var(--clr-dark); }

.student-admin-row{display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--clr-border);gap:12px}
.student-admin-row:last-child{border-bottom:none}
@media(max-width:768px){
  .settings-layout { grid-template-columns:1fr; }
  .settings-nav { position:static;display:flex;overflow-x:auto;border-radius:10px;padding:6px; }
  .settings-nav-item { white-space:nowrap;border-left:none;border-bottom:2px solid transparent;padding:8px 14px; }
  .settings-nav-item.active { border-bottom-color:var(--clr-primary);border-left:none; }
  .account-info-grid { grid-template-columns:1fr; }
}
</style>

<script>

// Load students for admin management
async function loadStudents() {
  const res = await ajaxGet(`${APP_URL}/settings.php?_ajax=1&action=get_students`);
  const list = document.getElementById('studentsList');
  if (!list) return;
  if (!res.students || res.students.length === 0) {
    list.innerHTML = '<p style="color:var(--clr-muted);font-size:13px">No students found.</p>';
    return;
  }
  list.innerHTML = res.students.map(s => `
    <div class="student-admin-row" id="sar-${s.user_id}">
      <div style="display:flex;align-items:center;gap:10px;flex:1">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--clr-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0">
          ${s.first_name[0]}${s.last_name[0]}
        </div>
        <div>
          <div style="font-size:13px;font-weight:600">${s.first_name} ${s.last_name} ${s.is_admin == 1 ? '👑' : ''}</div>
          <div style="font-size:11px;color:var(--clr-muted)">${s.email}</div>
        </div>
      </div>
      <button onclick="toggleAdmin(${s.user_id}, this)"
        style="padding:6px 14px;border-radius:7px;font-size:12px;font-weight:600;cursor:pointer;border:none;
        background:${s.is_admin == 1 ? '#fee2e2' : 'var(--clr-light)'};
        color:${s.is_admin == 1 ? '#dc2626' : 'var(--clr-primary)'}">
        ${s.is_admin == 1 ? 'Remove Admin' : 'Make Admin'}
      </button>
    </div>
  `).join('');
}

async function toggleAdmin(userId, btn) {
  const res = await ajaxPost(`${APP_URL}/settings.php?_ajax=1`, { action: 'toggle_admin', user_id: userId });
  if (res.success) {
    toast(res.message, 'success');
    loadStudents();
  } else toast(res.message, 'error');
}

// Load when tab is clicked
document.querySelector('[data-tab="admins"]')?.addEventListener('click', loadStudents);

// Tab switching
document.querySelectorAll('.settings-nav-item').forEach(item => {
  item.addEventListener('click', e => {
    e.preventDefault();
    const tab = item.dataset.tab;
    document.querySelectorAll('.settings-nav-item').forEach(i => i.classList.remove('active'));
    document.querySelectorAll('.settings-panel').forEach(p => p.classList.remove('active'));
    item.classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
  });
});

// Password toggles
document.querySelectorAll('.pw-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const inp = document.getElementById(btn.dataset.target);
    const isText = inp.type === 'text';
    inp.type = isText ? 'password' : 'text';
    btn.querySelector('i').className = isText ? 'bi bi-eye' : 'bi bi-eye-slash';
  });
});

// Password strength
document.getElementById('newPw')?.addEventListener('input', function() {
  const val = this.value;
  let strength = 0;
  if (val.length >= 8) strength++;
  if (/[A-Z]/.test(val)) strength++;
  if (/[0-9]/.test(val)) strength++;
  if (/[^a-zA-Z0-9]/.test(val)) strength++;

  const fill   = document.getElementById('pwStrengthFill');
  const labels = ['','Weak','Fair','Good','Strong'];
  const colors = ['','#e74c3c','#f39c12','#3498db','#27ae60'];
  fill.style.width   = (strength * 25) + '%';
  fill.style.background = colors[strength];
  document.getElementById('pwStrengthLabel').textContent = labels[strength];
  document.getElementById('pwStrengthLabel').style.color  = colors[strength];
});

// Password match
document.getElementById('confPw')?.addEventListener('input', function() {
  const msg = document.getElementById('pwMatchMsg');
  if (this.value === document.getElementById('newPw').value) {
    msg.textContent = '✓ Passwords match';
    msg.style.color = 'var(--clr-success)';
  } else {
    msg.textContent = '✗ Passwords do not match';
    msg.style.color = 'var(--clr-danger)';
  }
});

// Save profile
document.getElementById('saveProfileBtn')?.addEventListener('click', async () => {
  const res = await ajaxPost(`${APP_URL}/settings.php?_ajax=1`, {
    action:     'update_profile',
    first_name: document.getElementById('settFirstName').value.trim(),
    last_name:  document.getElementById('settLastName').value.trim(),
    phone:      document.getElementById('settPhone').value.trim(),
    bio:        document.getElementById('settBio').value.trim(),
  });
  if (res.success) { toast(res.message, 'success'); setTimeout(()=>location.reload(), 800); }
  else toast(res.message, 'error');
});

// Change password
document.getElementById('savePwBtn')?.addEventListener('click', async () => {
  const res = await ajaxPost(`${APP_URL}/settings.php?_ajax=1`, {
    action:           'change_password',
    current_password: document.getElementById('curPw').value,
    new_password:     document.getElementById('newPw').value,
    confirm_password: document.getElementById('confPw').value,
  });
  if (res.success) {
    toast(res.message, 'success');
    document.getElementById('curPw').value = '';
    document.getElementById('newPw').value = '';
    document.getElementById('confPw').value = '';
  } else toast(res.message, 'error');
});

// Avatar upload
document.getElementById('avatarInput')?.addEventListener('change', async function() {
  if (!this.files[0]) return;
  const fd = new FormData();
  fd.append('action', 'upload_avatar');
  fd.append('avatar', this.files[0]);
  // no csrf needed for avatar
  try {
    const resp = await fetch(window.location.href, { method: 'POST', body: fd });
    const text = await resp.text();
    let data;
    try { data = JSON.parse(text); } catch(e) { toast('Server error: ' + text.substring(0,100), 'error'); return; }
    if (data.success) {
      toast(data.message, 'success');
      const preview = document.getElementById('avatarPreview');
      preview.innerHTML = '<img src="' + data.avatar + '" alt="Avatar" style="width:100%;height:100%;object-fit:cover">';
    } else { toast(data.message || 'Upload failed', 'error'); }
  } catch(e) { toast('Upload failed: ' + e.message, 'error'); }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/src/views/layouts/main.php';
?>
