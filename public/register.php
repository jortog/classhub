<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
AuthMiddleware::guestOnly();

$error = ''; $success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Security token mismatch.'; }
    else {
        $first = strip_tags(trim($_POST['first_name'] ?? ''));
        $last  = strip_tags(trim($_POST['last_name']  ?? ''));
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $conf  = $_POST['confirm_password'] ?? '';

        if (!$first || !$last || !$email || !$pass)     { $error = 'All fields are required.'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Invalid email address.'; }
        elseif (strlen($pass) < 8)                       { $error = 'Password must be at least 8 characters.'; }
        elseif ($pass !== $conf)                          { $error = 'Passwords do not match.'; }
        elseif (UserModel::emailExists($email))           { $error = 'Email already registered.'; }
        else {
            UserModel::create(['first_name'=>$first,'last_name'=>$last,'email'=>$email,'password'=>$pass]);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ClassHub — Create Account</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{--primary:#2563EB;--primary-dk:#1D4ED8;--primary-lt:#EFF6FF;--dark:#0F172A;--muted:#64748B;--border:#E2E8F0;--font:'Inter',system-ui,sans-serif;--display:'Outfit',sans-serif}
    body{font-family:var(--font);background:var(--primary-lt);min-height:100vh;display:flex;flex-direction:column}
    .nav{background:#fff;border-bottom:1px solid var(--border);height:60px;display:flex;align-items:center;justify-content:space-between;padding:0 40px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
    .nav-brand{display:flex;align-items:center;gap:9px;font-family:var(--display);font-size:18px;font-weight:800;color:var(--primary);text-decoration:none}
    .brand-ico{width:32px;height:32px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px}
    .page{flex:1;display:grid;grid-template-columns:1fr 1fr;gap:0;max-width:100%}
    /* LEFT PANEL */
    .left-panel{background:var(--primary);padding:52px 48px;display:flex;flex-direction:column;justify-content:center;color:#fff}
    .left-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.15);color:#fff;font-size:11px;font-weight:600;padding:4px 12px;border-radius:20px;margin-bottom:22px;letter-spacing:.05em;text-transform:uppercase}
    .left-title{font-family:var(--display);font-size:36px;font-weight:800;line-height:1.15;margin-bottom:14px}
    .left-desc{font-size:14px;opacity:.8;line-height:1.7;margin-bottom:32px;max-width:380px}
    .perk-list{display:flex;flex-direction:column;gap:16px}
    .perk{display:flex;align-items:flex-start;gap:12px}
    .perk-ico{width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;margin-top:1px}
    .perk-title{font-size:14px;font-weight:700;margin-bottom:2px}
    .perk-desc{font-size:12px;opacity:.75}
    /* RIGHT PANEL */
    .right-panel{background:#fff;display:flex;align-items:center;justify-content:center;padding:40px}
    .form-card{width:100%;max-width:440px}
    .form-card-title{font-family:var(--display);font-size:24px;font-weight:800;color:var(--dark);margin-bottom:4px}
    .form-card-sub{font-size:13px;color:var(--muted);margin-bottom:24px}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .form-group{margin-bottom:14px}
    .form-label{display:block;font-size:13px;font-weight:600;color:var(--dark);margin-bottom:5px}
    .input-wrap{position:relative}
    .input-wrap i.ico{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14px;pointer-events:none}
    .input-wrap input{width:100%;padding:10px 12px 10px 34px;border:1.5px solid var(--border);border-radius:9px;font-family:var(--font);font-size:13.5px;color:var(--dark);outline:none;transition:border-color .15s}
    .input-wrap input:focus{border-color:var(--primary)}
    .input-no-icon input{padding-left:12px}
    .pw-toggle{position:absolute;right:11px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:14px;padding:0}
    .btn-submit{width:100%;padding:12px;background:var(--primary);color:#fff;border:none;border-radius:9px;font-family:var(--font);font-size:14px;font-weight:700;cursor:pointer;box-shadow:0 3px 12px rgba(37,99,235,.3);transition:background .15s;display:flex;align-items:center;justify-content:center;gap:7px;margin-top:4px}
    .btn-submit:hover{background:var(--primary-dk)}
    .alert{border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:14px;display:flex;align-items:center;gap:7px}
    .alert-error{background:#FEF2F2;color:#DC2626}
    .form-foot{text-align:center;font-size:12.5px;color:var(--muted);margin-top:16px}
    .form-foot a{color:var(--primary);font-weight:600;text-decoration:none}
    /* Success state */
    .success-box{text-align:center;padding:20px 0}
    .success-icon{width:64px;height:64px;background:#DCFCE7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:28px;color:#16A34A}
    @media(max-width:900px){.page{grid-template-columns:1fr}.left-panel{display:none}}
  </style>
</head>
<body>
<nav class="nav">
  <a href="<?= APP_URL ?>/login.php" class="nav-brand">
    <div class="brand-ico"><i class="bi bi-mortarboard-fill"></i></div>ClassHub
  </a>
  <a href="<?= APP_URL ?>/login.php" style="font-size:13px;font-weight:600;color:var(--primary);text-decoration:none">Already have an account? Sign in</a>
</nav>

<div class="page">
  <!-- LEFT -->
  <div class="left-panel">
    <div class="left-badge"><i class="bi bi-mortarboard-fill"></i> PUP CCIS · COMP 018</div>
    <h1 class="left-title">Join Your<br>Classroom on<br>ClassHub</h1>
    <p class="left-desc">Create your account and join classrooms with a code. Access assignments, announcements, and grades — all in one place.</p>
    <div class="perk-list">
      <div class="perk"><div class="perk-ico"><i class="bi bi-key-fill"></i></div><div><div class="perk-title">Join with a Code</div><div class="perk-desc">Get a classroom code from your admin and join instantly.</div></div></div>
      <div class="perk"><div class="perk-ico"><i class="bi bi-bell-fill"></i></div><div><div class="perk-title">Stay Updated</div><div class="perk-desc">Get real-time notifications for new assignments and announcements.</div></div></div>
      <div class="perk"><div class="perk-ico"><i class="bi bi-bar-chart-fill"></i></div><div><div class="perk-title">Track Your Progress</div><div class="perk-desc">Monitor your grades and submission status across all classrooms.</div></div></div>
    </div>
  </div>

  <!-- RIGHT -->
  <div class="right-panel">
    <div class="form-card">
      <?php if ($success): ?>
      <div class="success-box">
        <div class="success-icon"><i class="bi bi-check-lg"></i></div>
        <div class="form-card-title">Account Created!</div>
        <p style="font-size:13px;color:var(--muted);margin:8px 0 24px">Your account is ready. Sign in and join a classroom using a classroom code.</p>
        <a href="<?= APP_URL ?>/login.php" class="btn-submit" style="text-decoration:none;display:flex">
          <i class="bi bi-box-arrow-in-right"></i> Sign In Now
        </a>
      </div>
      <?php else: ?>
      <div class="form-card-title">Create Account</div>
      <div class="form-card-sub">Register to get started with ClassHub</div>

      <?php if ($error): ?><div class="alert alert-error"><i class="bi bi-exclamation-circle-fill"></i><?= e($error) ?></div><?php endif; ?>

      <form method="POST" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">First Name</label>
            <div class="input-wrap input-no-icon"><input type="text" name="first_name" placeholder="Juan" value="<?= e($_POST['first_name']??'') ?>" required></div>
          </div>
          <div class="form-group">
            <label class="form-label">Last Name</label>
            <div class="input-wrap input-no-icon"><input type="text" name="last_name" placeholder="Dela Cruz" value="<?= e($_POST['last_name']??'') ?>" required></div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-wrap"><i class="bi bi-envelope ico"></i><input type="email" name="email" placeholder="you@email.com" value="<?= e($_POST['email']??'') ?>" required></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrap"><i class="bi bi-lock ico"></i><input type="password" name="password" id="pw1" placeholder="Min. 8 characters" required><button type="button" class="pw-toggle" onclick="togglePw('pw1',this)"><i class="bi bi-eye"></i></button></div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password</label>
            <div class="input-wrap"><i class="bi bi-lock-fill ico"></i><input type="password" name="confirm_password" id="pw2" placeholder="Repeat password" required><button type="button" class="pw-toggle" onclick="togglePw('pw2',this)"><i class="bi bi-eye"></i></button></div>
          </div>
        </div>
        <button type="submit" class="btn-submit"><i class="bi bi-person-plus-fill"></i> Create Account</button>
      </form>
      <div class="form-foot">Already have an account? <a href="<?= APP_URL ?>/login.php">Sign in</a></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function togglePw(id,btn){const f=document.getElementById(id);f.type=f.type==='password'?'text':'password';btn.innerHTML='<i class="bi bi-'+(f.type==='password'?'eye':'eye-slash')+'"></i>';}
</script>
</body>
</html>
