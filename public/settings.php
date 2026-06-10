<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/ClassroomModel.php';
AuthMiddleware::requireAuth();

$userId = currentUserId();
$user   = UserModel::findById($userId);
$error  = ''; $success = '';

// Profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $sub = $_POST['sub'] ?? '';

    if ($sub === 'profile') {
        $first = strip_tags(trim($_POST['first_name'] ?? ''));
        $last  = strip_tags(trim($_POST['last_name']  ?? ''));
        $email = trim($_POST['email'] ?? '');
        $bio   = strip_tags(trim($_POST['bio'] ?? ''));
        $phone = strip_tags(trim($_POST['phone'] ?? ''));
        if (!$first || !$last || !$email) { $error = 'Name and email are required.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Invalid email.'; }
        elseif (UserModel::emailExists($email, $userId)) { $error = 'Email already in use.'; }
        else {
            // Avatar upload
            $avatarFile = null;
            if (!empty($_FILES['avatar']['size'])) {
                $uploaded = handleFileUpload($_FILES['avatar'], UPLOAD_AVATARS, AVATAR_EXTENSIONS);
                if ($uploaded) {
                    // Delete old avatar
                    if (!empty($user['avatar'])) @unlink(UPLOAD_AVATARS . $user['avatar']);
                    $avatarFile = $uploaded;
                } else { $error = 'Invalid avatar. Use JPG, PNG, or WEBP (max 10MB).'; }
            }
            if (!$error) {
                $updateData = ['first_name'=>$first,'last_name'=>$last,'email'=>$email,'bio'=>$bio,'phone'=>$phone];
                if ($avatarFile) $updateData['avatar'] = $avatarFile;
                UserModel::update($userId, $updateData);
                $user = UserModel::findById($userId);
                // Update session
                $_SESSION['first_name']  = $user['first_name'];
                $_SESSION['last_name']   = $user['last_name'];
                $_SESSION['full_name']   = $user['first_name'].' '.$user['last_name'];
                $_SESSION['email']       = $user['email'];
                $_SESSION['user_avatar'] = $user['avatar'];
                $success = 'Profile updated!';
            }
        }
    }

    if ($sub === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) { $error = 'Current password is incorrect.'; }
        elseif (strlen($new) < 8) { $error = 'New password must be at least 8 characters.'; }
        elseif ($new !== $confirm) { $error = 'Passwords do not match.'; }
        else {
            UserModel::updatePassword($userId, $new);
            $success = 'Password changed successfully!';
        }
    }
}

$classrooms = ClassroomModel::getForUser($userId);

$pageTitle  = 'Settings';
$activePage = 'settings';
$activeTab  = $_GET['tab'] ?? 'profile';
ob_start();
?>

<div class="settings-layout">
  <!-- Settings Nav -->
  <div class="settings-nav">
    <?php foreach ([
      ['profile',   'bi-person-fill',      'Profile'],
      ['password',  'bi-lock-fill',        'Password'],
      ['classrooms','bi-grid-3x3-gap-fill','My Classrooms'],
    ] as [$t,$ico,$lbl]): ?>
    <div class="settings-nav-item <?= $activeTab===$t?'active':'' ?>"
         onclick="switchSettingsTab('<?= $t ?>')" data-tab="<?= $t ?>">
      <i class="bi <?= $ico ?>"></i> <?= $lbl ?>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Settings Panels -->
  <div>
    <?php if ($error): ?>
    <div class="card" style="background:#FEF2F2;border-color:#FECACA;color:#DC2626;margin-bottom:14px;padding:12px 16px;display:flex;align-items:center;gap:8px">
      <i class="bi bi-exclamation-circle-fill"></i><?= e($error) ?>
    </div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="card" style="background:#F0FDF4;border-color:#BBF7D0;color:#16A34A;margin-bottom:14px;padding:12px 16px;display:flex;align-items:center;gap:8px">
      <i class="bi bi-check-circle-fill"></i><?= e($success) ?>
    </div>
    <?php endif; ?>

    <!-- Profile -->
    <div class="settings-panel <?= $activeTab==='profile'?'active':'' ?>" id="panel-profile">
      <div class="card fade-in">
        <div class="card-title" style="margin-bottom:20px">Profile Settings</div>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="sub" value="profile">
          <!-- Avatar -->
          <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px">
            <div class="user-avatar" style="width:72px;height:72px;font-size:22px" id="avatarPreview">
              <?php if (!empty($user['avatar'])): ?>
              <img src="<?= APP_URL ?>/assets/uploads/avatars/<?= e($user['avatar']) ?>" alt="Avatar" id="avatarImg">
              <?php else: ?>
              <span id="avatarInitials"><?= e(getInitials($user['first_name'],$user['last_name'])) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <label class="btn btn-outline" style="cursor:pointer;font-size:12px">
                <i class="bi bi-camera"></i> Change Photo
                <input type="file" name="avatar" id="avatarInput" style="display:none" accept=".jpg,.jpeg,.jfif,.png,.webp">
              </label>
              <div style="font-size:11px;color:var(--clr-muted);margin-top:5px">JPG, PNG, WEBP · Max 10MB</div>
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div class="form-group">
              <label class="form-label">First Name</label>
              <input type="text" name="first_name" class="form-control" value="<?= e($user['first_name']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Last Name</label>
              <input type="text" name="last_name" class="form-control" value="<?= e($user['last_name']) ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= e($user['phone']??'') ?>" placeholder="Optional">
          </div>
          <div class="form-group">
            <label class="form-label">Bio</label>
            <textarea name="bio" class="form-control" rows="3" placeholder="Tell us about yourself…"><?= e($user['bio']??'') ?></textarea>
          </div>
          <div style="display:flex;justify-content:flex-end">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Password -->
    <div class="settings-panel <?= $activeTab==='password'?'active':'' ?>" id="panel-password">
      <div class="card fade-in">
        <div class="card-title" style="margin-bottom:20px">Change Password</div>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="sub" value="password">
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <div class="input-with-icon">
              <i class="bi bi-lock"></i>
              <input type="password" name="current_password" class="form-control" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <div class="input-with-icon">
              <i class="bi bi-lock-fill"></i>
              <input type="password" name="new_password" class="form-control" placeholder="Min. 8 characters" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <div class="input-with-icon">
              <i class="bi bi-lock-fill"></i>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end">
            <button type="submit" class="btn btn-primary"><i class="bi bi-shield-check"></i> Update Password</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Classrooms -->
    <div class="settings-panel <?= $activeTab==='classrooms'?'active':'' ?>" id="panel-classrooms">
      <div class="card fade-in">
        <div class="card-title" style="margin-bottom:16px">My Classrooms</div>
        <?php if (empty($classrooms)): ?>
        <div class="empty-state" style="padding:20px"><i class="bi bi-grid-3x3-gap"></i><p>No classrooms yet.</p></div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px">
          <?php foreach ($classrooms as $c): ?>
          <div style="display:flex;align-items:center;gap:14px;padding:14px;border:1px solid var(--clr-border);border-radius:var(--radius);border-left:4px solid <?= e($c['color']) ?>">
            <div style="flex:1;min-width:0">
              <div style="font-weight:600;font-size:14px;color:var(--clr-dark)"><?= e($c['name']) ?></div>
              <div style="font-size:12px;color:var(--clr-muted)">
                Code: <strong><?= e($c['code']) ?></strong>
                · <?= $c['member_count'] ?> members
                · <?= $c['assignment_count'] ?> assignments
              </div>
            </div>
            <span class="classroom-role-badge <?= $c['my_role']==='Admin'?'role-admin':'role-member' ?>"><?= $c['my_role'] ?></span>
            <a href="<?= APP_URL ?>/classroom.php?id=<?= $c['classroom_id'] ?>" class="btn btn-sm btn-ghost"><i class="bi bi-arrow-right"></i></a>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--clr-border)">
          <p style="font-size:13px;color:var(--clr-muted);margin-bottom:10px">Want to join or create a classroom?</p>
          <a href="<?= APP_URL ?>/classrooms.php" class="btn btn-primary"><i class="bi bi-grid-3x3-gap"></i> Manage Classrooms</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function switchSettingsTab(t) {
  document.querySelectorAll('.settings-panel').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.settings-nav-item').forEach(n=>n.classList.remove('active'));
  document.getElementById('panel-'+t)?.classList.add('active');
  document.querySelector(`[data-tab="${t}"]`)?.classList.add('active');
  history.replaceState(null,'',`?tab=${t}`);
}

document.getElementById('avatarInput')?.addEventListener('change', function() {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const preview = document.getElementById('avatarPreview');
    preview.innerHTML = `<img src="${e.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover">`;
  };
  reader.readAsDataURL(file);
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
