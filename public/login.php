<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
AuthMiddleware::guestOnly();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Security token mismatch.'; }
    else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) { $error = 'Please fill in all fields.'; }
        else {
            $user = UserModel::authenticate($email, $password);
            if ($user) {
                UserModel::loginSession($user);
                $redirect = $_SESSION['redirect_after_login'] ?? APP_URL . '/dashboard.php';
                unset($_SESSION['redirect_after_login']);
                redirect($redirect);
            } else { $error = 'Invalid email or password.'; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ClassHub — Sign In</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{
      --primary:#2563EB;--primary-dk:#1D4ED8;--primary-lt:#EFF6FF;
      --dark:#0F172A;--body:#334155;--muted:#64748B;--border:#E2E8F0;
      --font:'Inter',system-ui,sans-serif;--display:'Outfit',sans-serif;
    }
    body{font-family:var(--font);background:var(--primary-lt);min-height:100vh;display:flex;flex-direction:column}
    /* NAVBAR */
    .nav{background:#fff;border-bottom:1px solid var(--border);height:60px;display:flex;align-items:center;justify-content:space-between;padding:0 40px;position:sticky;top:0;z-index:10;box-shadow:0 1px 4px rgba(0,0,0,.06)}
    .nav-brand{display:flex;align-items:center;gap:9px;font-family:var(--display);font-size:18px;font-weight:800;color:var(--primary);text-decoration:none}
    .brand-ico{width:32px;height:32px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px}
    .nav-actions{display:flex;gap:8px}
    .btn-nav-ghost{padding:7px 18px;border-radius:8px;border:1.5px solid var(--border);background:#fff;font-family:var(--font);font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;text-decoration:none;transition:all .15s}
    .btn-nav-ghost:hover{border-color:var(--primary);color:var(--primary)}
    .btn-nav-solid{padding:7px 18px;border-radius:8px;background:var(--primary);font-family:var(--font);font-size:13px;font-weight:600;color:#fff;border:none;cursor:pointer;text-decoration:none;transition:background .15s}
    .btn-nav-solid:hover{background:var(--primary-dk)}
    /* HERO */
    .hero{flex:1;display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center;max-width:1140px;margin:0 auto;padding:60px 40px;width:100%}
    .hero-badge{display:inline-flex;align-items:center;gap:6px;background:#fff;color:var(--primary);font-size:12px;font-weight:600;padding:5px 12px;border-radius:20px;margin-bottom:20px;border:1px solid #BFDBFE;letter-spacing:.04em;text-transform:uppercase}
    .hero-title{font-family:var(--display);font-size:44px;font-weight:800;line-height:1.1;color:var(--dark);margin-bottom:16px}
    .hero-title em{color:var(--primary);font-style:normal}
    .hero-desc{font-size:15px;color:var(--muted);line-height:1.7;margin-bottom:28px;max-width:440px}
    .feature-list{display:flex;flex-direction:column;gap:12px;margin-bottom:32px}
    .feature-item{display:flex;align-items:center;gap:10px;font-size:13.5px;color:var(--body)}
    .feature-icon{width:28px;height:28px;background:#DBEAFE;color:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0}
    .hero-cta{display:flex;gap:10px;flex-wrap:wrap}
    .btn-cta-primary{display:inline-flex;align-items:center;gap:7px;padding:12px 26px;border-radius:10px;background:var(--primary);color:#fff;font-size:14px;font-weight:700;text-decoration:none;box-shadow:0 4px 14px rgba(37,99,235,.3);transition:all .2s;border:none;cursor:pointer}
    .btn-cta-primary:hover{background:var(--primary-dk);transform:translateY(-1px)}
    .btn-cta-outline{display:inline-flex;align-items:center;gap:7px;padding:12px 26px;border-radius:10px;background:#fff;color:var(--primary);font-size:14px;font-weight:700;text-decoration:none;border:2px solid var(--primary);transition:all .2s;cursor:pointer}
    .btn-cta-outline:hover{background:var(--primary-lt)}
    /* FORM CARD */
    .form-card{background:#fff;border-radius:20px;padding:32px;box-shadow:0 20px 60px rgba(37,99,235,.12);border:1px solid #DBEAFE}
    .form-head{display:flex;align-items:center;gap:12px;margin-bottom:24px}
    .form-head-icon{width:44px;height:44px;background:var(--primary);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0}
    .form-head-title{font-family:var(--display);font-size:19px;font-weight:800;color:var(--dark)}
    .form-head-sub{font-size:12px;color:var(--muted)}
    .form-group{margin-bottom:14px}
    .form-label{display:block;font-size:13px;font-weight:600;color:var(--dark);margin-bottom:5px}
    .input-wrap{position:relative}
    .input-wrap i.ico{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14px;pointer-events:none}
    .input-wrap input{width:100%;padding:10px 12px 10px 34px;border:1.5px solid var(--border);border-radius:9px;font-family:var(--font);font-size:13.5px;color:var(--dark);outline:none;transition:border-color .15s}
    .input-wrap input:focus{border-color:var(--primary)}
    .pw-toggle{position:absolute;right:11px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:14px;padding:0}
    .btn-submit{width:100%;padding:12px;background:var(--primary);color:#fff;border:none;border-radius:9px;font-family:var(--font);font-size:14px;font-weight:700;cursor:pointer;box-shadow:0 3px 12px rgba(37,99,235,.3);transition:background .15s;display:flex;align-items:center;justify-content:center;gap:7px}
    .btn-submit:hover{background:var(--primary-dk)}
    .error-box{background:#FEF2F2;color:#DC2626;border-radius:8px;padding:10px 14px;font-size:13px;margin-bottom:14px;display:flex;align-items:center;gap:7px}
    .divider{text-align:center;font-size:12px;color:var(--muted);margin:12px 0;position:relative}
    .divider::before,.divider::after{content:'';position:absolute;top:50%;width:40%;height:1px;background:var(--border)}
    .divider::before{left:0}.divider::after{right:0}
    .demo-btns{display:flex;flex-direction:column;gap:6px}
    .demo-btn{padding:9px 12px;border-radius:8px;font-family:var(--font);font-size:12.5px;cursor:pointer;text-align:left;border:1.5px solid var(--border);background:#fff;transition:all .15s;color:var(--body)}
    .demo-btn:hover{border-color:var(--primary);color:var(--primary);background:var(--primary-lt)}
    .form-foot{text-align:center;font-size:12.5px;color:var(--muted);margin-top:14px}
    .form-foot a{color:var(--primary);font-weight:600;text-decoration:none}
    /* STATS BAR */
    .stats-bar{background:#fff;border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:18px 40px}
    .stats-inner{max-width:1140px;margin:0 auto;display:flex;justify-content:center;gap:60px;flex-wrap:wrap}
    .stat-num{font-family:var(--display);font-size:24px;font-weight:800;color:var(--primary)}
    .stat-lbl{font-size:12px;color:var(--muted)}
    /* FEATURES */
    .features{max-width:1140px;margin:0 auto;padding:52px 40px}
    .features-head{text-align:center;margin-bottom:36px}
    .features-head h2{font-family:var(--display);font-size:28px;font-weight:800;color:var(--dark);margin-bottom:8px}
    .features-head p{font-size:14px;color:var(--muted)}
    .features-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
    .feat-card{background:#fff;border-radius:14px;padding:22px;border:1px solid var(--border);transition:box-shadow .2s,transform .2s}
    .feat-card:hover{box-shadow:0 6px 24px rgba(37,99,235,.1);transform:translateY(-2px)}
    .feat-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:12px}
    .feat-card h3{font-size:14px;font-weight:700;color:var(--dark);margin-bottom:6px}
    .feat-card p{font-size:12.5px;color:var(--muted);line-height:1.6}
    /* FOOTER */
    .footer{background:var(--dark);color:rgba(255,255,255,.55);text-align:center;padding:20px 40px;font-size:12px}
    .footer span{color:#93C5FD;font-weight:600}
    @media(max-width:900px){.hero{grid-template-columns:1fr;padding:32px 20px;gap:32px}.hero-right{display:none}.features-grid{grid-template-columns:1fr 1fr}.nav{padding:0 20px}}
    @media(max-width:600px){.features-grid{grid-template-columns:1fr}.stats-inner{gap:28px}.hero-title{font-size:30px}}
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="nav">
  <a href="#" class="nav-brand">
    <div class="brand-ico"><i class="bi bi-mortarboard-fill"></i></div>
    ClassHub
  </a>
  <div class="nav-actions">
    <a href="<?= APP_URL ?>/register.php" class="btn-nav-ghost">Create Account</a>
    <a href="#" class="btn-nav-solid">Sign In</a>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <!-- LEFT -->
  <div>
    <div class="hero-badge"><i class="bi bi-mortarboard-fill"></i> PUP CCIS · COMP 018</div>
    <h1 class="hero-title">Your <em>Classroom</em>,<br>Organized &amp; Centralized</h1>
    <p class="hero-desc">ClassHub is a Google Classroom-inspired platform built for your class — join classrooms with a code, manage assignments, announcements, and groups all in one place.</p>
    <div class="feature-list">
      <?php foreach ([
        ['bi-key-fill',              'Join classrooms instantly with a classroom code'],
        ['bi-journal-text',          'Submit and track assignments in real time'],
        ['bi-megaphone-fill',        'Get instant announcements from admins'],
        ['bi-people-fill',           'View your group assignments per classroom'],
      ] as [$ico, $txt]): ?>
      <div class="feature-item">
        <div class="feature-icon"><i class="bi <?= $ico ?>"></i></div>
        <?= $txt ?>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="hero-cta">
      <a href="<?= APP_URL ?>/register.php" class="btn-cta-primary"><i class="bi bi-person-plus-fill"></i> Get Started</a>
      <a href="#features" class="btn-cta-outline"><i class="bi bi-info-circle"></i> Learn More</a>
    </div>
  </div>

  <!-- RIGHT: Login Form -->
  <div class="hero-right">
    <div class="form-card">
      <div class="form-head">
        <div class="form-head-icon"><i class="bi bi-mortarboard-fill"></i></div>
        <div>
          <div class="form-head-title">Welcome back 👋</div>
          <div class="form-head-sub">Sign in to your ClassHub account</div>
        </div>
      </div>

      <?php if ($error): ?>
      <div class="error-box"><i class="bi bi-exclamation-circle-fill"></i><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-wrap">
            <i class="bi bi-envelope ico"></i>
            <input type="email" name="email" placeholder="you@email.com" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-wrap">
            <i class="bi bi-lock ico"></i>
            <input type="password" name="password" id="pw" placeholder="••••••••" required>
            <button type="button" class="pw-toggle" id="pwToggle"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn-submit">Sign In <i class="bi bi-arrow-right"></i></button>
      </form>

      <div class="divider">or use a demo account</div>
      <div class="demo-btns">
        <button class="demo-btn" data-e="john@classhub.edu" data-p="Admin@123">
          👑 <strong>Admin</strong> — john@classhub.edu / Admin@123
        </button>
        <button class="demo-btn" data-e="angel@classhub.edu" data-p="Admin@123">
          🎓 <strong>Member</strong> — angel@classhub.edu / Admin@123
        </button>
      </div>
      <div class="form-foot">Don't have an account? <a href="<?= APP_URL ?>/register.php">Sign up here</a></div>
    </div>
  </div>
</section>

<!-- STATS -->
<div class="stats-bar">
  <div class="stats-inner">
    <?php foreach ([['5','Classrooms'],['7','Assignments'],['5','Groups'],['12','Members']] as [$n,$l]): ?>
    <div style="text-align:center"><div class="stat-num"><?= $n ?>+</div><div class="stat-lbl"><?= $l ?></div></div>
    <?php endforeach; ?>
  </div>
</div>

<!-- FEATURES -->
<section class="features" id="features">
  <div class="features-head">
    <h2>Everything Your Class Needs</h2>
    <p>A complete platform built exclusively for your section — no clutter, no distractions.</p>
  </div>
  <div class="features-grid">
    <?php foreach ([
      ['bi-key-fill',            '#DBEAFE','#1D4ED8', 'Classroom Codes',      'Join any classroom instantly with a unique code — no enrollment forms needed.'],
      ['bi-journal-text',        '#DCFCE7','#166534', 'Assignments',          'Create, submit, and track assignments with deadlines, file uploads, and grading.'],
      ['bi-megaphone-fill',      '#FEF3C7','#92400E', 'Announcements',        'Admins can post pinned or regular announcements visible to all classroom members.'],
      ['bi-people-fill',         '#F3E8FF','#6B21A8', 'Groups',               'Organize members into project groups per classroom and manage them easily.'],
      ['bi-bar-chart-line-fill', '#FEE2E2','#991B1B', 'Grades',               'Members see their scores and feedback. Admins get a full grade book per classroom.'],
      ['bi-shield-fill',         '#E0F2FE','#0C4A6E', 'Role Management',      'Admins can promote or demote members within the classroom — full control.'],
    ] as [$ico,$bg,$col,$title,$desc]): ?>
    <div class="feat-card">
      <div class="feat-icon" style="background:<?= $bg ?>;color:<?= $col ?>"><i class="bi <?= $ico ?>"></i></div>
      <h3><?= $title ?></h3>
      <p><?= $desc ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<footer class="footer">
  <p>© 2026 <span>ClassHub</span> · PUP CCIS · COMP 018 – Web Development · January 2026</p>
  <p style="margin-top:5px">Gumasing · Lapitan · Maratas · Melegrito · Ramiro</p>
</footer>

<script>
document.getElementById('pwToggle')?.addEventListener('click', function() {
  const f = document.getElementById('pw');
  f.type = f.type === 'password' ? 'text' : 'password';
  this.innerHTML = '<i class="bi bi-' + (f.type==='password'?'eye':'eye-slash') + '"></i>';
});
document.querySelectorAll('.demo-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelector('[name=email]').value = btn.dataset.e;
    document.getElementById('pw').value = btn.dataset.p;
  });
});
</script>
</body>
</html>
