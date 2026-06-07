<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/SubjectModel.php';
require_once __DIR__ . '/src/models/UserModel.php';
AuthMiddleware::guestOnly();
$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Security token mismatch.'; }
    else {
        $first  = strip_tags(trim($_POST['first_name'] ?? ''));
        $last   = strip_tags(trim($_POST['last_name'] ?? ''));
        $snum   = strip_tags(trim($_POST['student_number'] ?? ''));
        $email  = trim($_POST['email'] ?? '');
        $year   = $_POST['year_level'] ?? '';
        $pass   = $_POST['password'] ?? '';
        $conf   = $_POST['confirm_password'] ?? '';
        if (!$first||!$last||!$snum||!$email||!$pass) { $error = 'All fields are required.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Invalid email address.'; }
        elseif (strlen($pass) < 8) { $error = 'Password must be at least 8 characters.'; }
        elseif ($pass !== $conf) { $error = 'Passwords do not match.'; }
        elseif (UserModel::emailExists($email)) { $error = 'Email already registered.'; }
        elseif (UserModel::studentNumberExists($snum)) { $error = 'Student number already registered.'; }
        else {
            $uid = UserModel::create(['first_name'=>$first,'last_name'=>$last,'student_number'=>$snum,'email'=>$email,'password'=>$pass,'role'=>'Student','year_level'=>$year]);
            $stmt = db()->query('SELECT subject_id FROM subjects WHERE is_active=1');
            foreach ($stmt->fetchAll() as $s) { SubjectModel::enroll($uid, $s['subject_id']); }
            $success = 'Account created! You can now sign in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — ClassHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{--primary:#8A70D6;--primary-dark:#6c55b5;--primary-light:#f0edfb;--dark:#1a1a2e;--text:#424040;--muted:#7a7a8c;--border:#e8e4f5;--white:#ffffff;--font:'DM Sans',sans-serif}
    body{font-family:var(--font);color:var(--text);background:#f7f5ff;min-height:100vh}
    .navbar{background:var(--white);border-bottom:1px solid var(--border);padding:0 40px;height:64px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 2px 12px rgba(138,112,214,.08)}
    .navbar-brand{display:flex;align-items:center;gap:10px;font-size:20px;font-weight:800;color:var(--primary);text-decoration:none}
    .brand-icon{width:36px;height:36px;border-radius:10px;background:var(--primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px}
    .navbar-actions{display:flex;align-items:center;gap:10px}
    .btn-nav-outline{padding:8px 20px;border-radius:8px;border:1.5px solid var(--primary);color:var(--primary);font-size:13px;font-weight:600;background:none;text-decoration:none}
    .btn-nav-solid{padding:8px 20px;border-radius:8px;background:var(--primary);color:#fff;font-size:13px;font-weight:600;border:none;text-decoration:none}
    .page{max-width:1200px;margin:0 auto;padding:60px 40px;display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center}
    .left-panel{}
    .hero-badge{display:inline-flex;align-items:center;gap:6px;background:var(--primary-light);color:var(--primary);font-size:12px;font-weight:600;padding:5px 12px;border-radius:20px;margin-bottom:20px;text-transform:uppercase;letter-spacing:.05em}
    .hero-title{font-size:38px;font-weight:800;line-height:1.15;color:var(--dark);margin-bottom:16px}
    .hero-title span{color:var(--primary)}
    .hero-desc{font-size:15px;color:var(--muted);line-height:1.7;margin-bottom:28px;max-width:420px}
    .perks{display:flex;flex-direction:column;gap:14px}
    .perk{display:flex;align-items:flex-start;gap:12px}
    .perk-icon{width:36px;height:36px;border-radius:10px;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;margin-top:1px}
    .perk-text h4{font-size:14px;font-weight:700;color:var(--dark);margin-bottom:2px}
    .perk-text p{font-size:13px;color:var(--muted)}
    .right-panel{display:flex;justify-content:center}
    .form-card{width:100%;max-width:480px;background:var(--white);border-radius:24px;padding:32px;box-shadow:0 20px 60px rgba(138,112,214,.15)}
    .form-card-title{font-size:22px;font-weight:800;color:var(--dark);margin-bottom:4px}
    .form-card-sub{font-size:13px;color:var(--muted);margin-bottom:24px}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .form-group{margin-bottom:14px}
    .form-label{font-size:13px;font-weight:600;color:var(--dark);margin-bottom:6px;display:block}
    .input-wrap{position:relative}
    .input-wrap i.icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14px;pointer-events:none}
    .input-wrap input,.input-wrap select{width:100%;padding:11px 12px 11px 36px;border:1.5px solid var(--border);border-radius:9px;font-family:var(--font);font-size:14px;color:var(--dark);outline:none;transition:border-color .15s;background:#fdfcff;appearance:none}
    .input-wrap input:focus,.input-wrap select:focus{border-color:var(--primary);background:#fff}
    .input-wrap.no-icon input,.input-wrap.no-icon select{padding-left:12px}
    .pw-toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:14px;padding:0}
    .btn-submit{width:100%;padding:13px;background:var(--primary);color:#fff;border:none;border-radius:9px;font-family:var(--font);font-size:15px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 4px 14px rgba(138,112,214,.3);transition:background .15s;margin-top:4px}
    .btn-submit:hover{background:var(--primary-dark)}
    .alert{border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:16px;display:flex;align-items:center;gap:8px}
    .alert-error{background:#FFEBEE;color:#C62828}
    .alert-success{background:#E8F5E9;color:#2E7D32}
    .form-footer{text-align:center;font-size:13px;color:var(--muted);margin-top:16px}
    .form-footer a{color:var(--primary);font-weight:600;text-decoration:none}
    .footer{background:var(--dark);color:rgba(255,255,255,.6);text-align:center;padding:24px 40px;font-size:13px;margin-top:60px}
    .footer span{color:var(--primary);font-weight:600}
    @media(max-width:900px){.page{grid-template-columns:1fr;gap:32px;padding:32px 20px}.left-panel{display:none}.navbar{padding:0 20px}}
  </style>
</head>
<body>
<nav class="navbar">
  <a href="<?= APP_URL ?>/login.php" class="navbar-brand"><div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div>ClassHub</a>
  <div class="navbar-actions">
    <a href="<?= APP_URL ?>/login.php" class="btn-nav-outline">Sign In</a>
    <a href="#" class="btn-nav-solid">Register</a>
  </div>
</nav>
<div class="page">
  <div class="left-panel">
    <div class="hero-badge"><i class="bi bi-stars"></i> PUP CCIS · COMP 018</div>
    <h1 class="hero-title">Join Your <span>Class</span><br>on ClassHub</h1>
    <p class="hero-desc">Create your student account and get instant access to assignments, announcements, groups, and grades — all in one place.</p>
    <div class="perks">
      <div class="perk"><div class="perk-icon"><i class="bi bi-lightning-fill"></i></div><div class="perk-text"><h4>Instant Access</h4><p>Get enrolled in all active subjects automatically upon registration.</p></div></div>
      <div class="perk"><div class="perk-icon"><i class="bi bi-bell-fill"></i></div><div class="perk-text"><h4>Stay Updated</h4><p>Receive real-time notifications for new assignments and announcements.</p></div></div>
      <div class="perk"><div class="perk-icon"><i class="bi bi-shield-lock-fill"></i></div><div class="perk-text"><h4>Secure & Private</h4><p>Your data is protected with encrypted passwords and secure sessions.</p></div></div>
      <div class="perk"><div class="perk-icon"><i class="bi bi-bar-chart-fill"></i></div><div class="perk-text"><h4>Track Your Progress</h4><p>Monitor your grades and submission status across all subjects.</p></div></div>
    </div>
  </div>
  <div class="right-panel">
    <div class="form-card">
      <div class="form-card-title"> Account Created!</div>
      <div class="form-card-sub">You can now sign in to your account.</div>
      <?php if ($success): ?>
      <br>
      <a href="<?= APP_URL ?>/login.php" class="btn-submit" style="text-decoration:none;display:flex;align-items:center;justify-content:center;gap:8px"><i class="bi bi-box-arrow-in-right"></i> Sign In Now</a>
      <?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><i class="bi bi-exclamation-circle-fill"></i><?= e($error) ?></div><?php endif; ?>

      <?php if (!$success): ?>
      <form method="POST" action="" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">First Name</label>
            <div class="input-wrap no-icon"><input type="text" name="first_name" placeholder="Juan" value="<?= e($_POST['first_name'] ?? '') ?>" required></div>
          </div>
          <div class="form-group">
            <label class="form-label">Last Name</label>
            <div class="input-wrap no-icon"><input type="text" name="last_name" placeholder="Dela Cruz" value="<?= e($_POST['last_name'] ?? '') ?>" required></div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Student Number</label>
          <div class="input-wrap"><i class="bi bi-person-badge icon"></i><input type="text" name="student_number" placeholder="e.g. 2021-12345" value="<?= e($_POST['student_number'] ?? '') ?>" required></div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-wrap"><i class="bi bi-envelope icon"></i><input type="email" name="email" placeholder="you@email.com" value="<?= e($_POST['email'] ?? '') ?>" required></div>
        </div>
        <div class="form-group">
          <label class="form-label">Year Level</label>
          <div class="input-wrap"><i class="bi bi-mortarboard icon"></i>
            <select name="year_level">
              <option value="">Select year level</option>
              <?php foreach (['1st year BSCS','2nd year BSCS','3rd year BSCS','4th year BSCS','1st year BSIT','2nd year BSIT','3rd year BSIT','4th year BSIT'] as $y): ?>
              <option value="<?= $y ?>" <?= ($_POST['year_level'] ?? '') === $y ? 'selected' : '' ?>><?= $y ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrap"><i class="bi bi-lock icon"></i><input type="password" name="password" id="pw1" placeholder="Min. 8 characters" required><button type="button" class="pw-toggle" onclick="togglePw('pw1',this)"><i class="bi bi-eye"></i></button></div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password</label>
            <div class="input-wrap"><i class="bi bi-lock-fill icon"></i><input type="password" name="confirm_password" id="pw2" placeholder="Repeat password" required><button type="button" class="pw-toggle" onclick="togglePw('pw2',this)"><i class="bi bi-eye"></i></button></div>
          </div>
        </div>
        <button type="submit" class="btn-submit"><i class="bi bi-person-plus-fill"></i> Create Account</button>
      </form>
      <?php endif; ?>
      <?php if (!$success): ?><div class="form-footer">Already have an account? <a href="<?= APP_URL ?>/login.php">Sign in</a></div><?php endif; ?>
    </div>
  </div>
</div>
<footer class="footer">
  <p>© 2026 <span>ClassHub</span> · PUP CCIS · COMP 018 – Web Development · January 2026</p>
  <p style="margin-top:6px">Gumasing · Lapitan · Maratas · Melegrito · Ramiro</p>
</footer>
<script>
function togglePw(id,btn){const f=document.getElementById(id);f.type=f.type==='password'?'text':'password';btn.innerHTML='<i class="bi bi-'+(f.type==='password'?'eye':'eye-slash')+'"></i>';}
</script>
</body>
</html>
