<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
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
        if (!$first || !$last || !$email) { $error = 'Name and email are required.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Invalid email.'; }
        elseif (UserModel::emailExists($email, $userId)) { $error = 'Email already in use.'; }
        else {
            UserModel::update($userId, ['first_name'=>$first,'last_name'=>$last,'email'=>$email]);
            $user = UserModel::findById($userId);
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name']  = $user['last_name'];
            $_SESSION['full_name']  = $user['first_name'].' '.$user['last_name'];
            $_SESSION['email']      = $user['email'];
            $success = 'Profile updated!';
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

$pageTitle  = 'Settings';
$activePage = 'settings';
$activeTab  = $_GET['tab'] ?? 'profile';
if (!in_array($activeTab, ['profile', 'password'], true)) $activeTab = 'profile';
ob_start();
?>

<div class="settings-layout">
  <!-- Settings Nav -->
  <div class="settings-nav">
    <?php foreach ([
      ['profile',   'bi-person-fill',      'Profile'],
      ['password',  'bi-lock-fill',        'Password'],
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
        <div class="settings-profile-head">
          <div class="settings-profile-initials"><?= e(getInitials($user['first_name'], $user['last_name'])) ?></div>
          <div>
            <div class="settings-profile-name"><?= e($user['first_name'].' '.$user['last_name']) ?></div>
            <div class="settings-profile-email"><?= e($user['email']) ?></div>
          </div>
        </div>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="sub" value="profile">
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
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
