<?php
// ============================================================
// login.php – ClassHub Login Page (Landing Style)
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/models/UserModel.php';

AuthMiddleware::guestOnly();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token mismatch. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($email) || empty($password)) {
            $error = 'Please enter your email and password.';
        } else {
            $user = UserModel::authenticate($email, $password);
            if ($user) {
                UserModel::loginSession($user);
                $redirect = $_SESSION['redirect_after_login'] ?? APP_URL . '/dashboard.php';
                unset($_SESSION['redirect_after_login']);
                redirect($redirect);
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ClassHub — Classroom Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --primary: #8A70D6;
      --primary-dark: #6c55b5;
      --primary-light: #f0edfb;
      --dark: #1a1a2e;
      --text: #424040;
      --muted: #7a7a8c;
      --border: #e8e4f5;
      --white: #ffffff;
      --font: 'Open Sans', sans-serif;
    }
    body { font-family: var(--font); color: var(--text); background: #f7f5ff; min-height: 100vh; }

    /* ── NAVBAR ── */
    .navbar {
      background: var(--white);
      border-bottom: 1px solid var(--border);
      padding: 0 40px;
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky; top: 0; z-index: 100;
      box-shadow: 0 2px 12px rgba(138,112,214,.08);
    }
    .navbar-brand {
      display: flex; align-items: center; gap: 10px;
      font-size: 20px; font-weight: 800; color: var(--primary);
      text-decoration: none;
    }
    .navbar-brand .brand-icon {
      width: 36px; height: 36px; border-radius: 10px;
      background: var(--primary);
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 18px;
    }
    .navbar-links {
      display: flex; align-items: center; gap: 32px;
      list-style: none;
    }
    .navbar-links a {
      font-size: 14px; font-weight: 500; color: var(--muted);
      text-decoration: none; transition: color .15s;
    }
    .navbar-links a:hover { color: var(--primary); }
    .navbar-actions { display: flex; align-items: center; gap: 10px; }
    .btn-nav-outline {
      padding: 8px 20px; border-radius: 8px;
      border: 1.5px solid var(--primary); color: var(--primary);
      font-size: 13px; font-weight: 600; cursor: pointer;
      background: none; text-decoration: none;
      transition: all .15s;
    }
    .btn-nav-outline:hover { background: var(--primary-light); }
    .btn-nav-solid {
      padding: 8px 20px; border-radius: 8px;
      background: var(--primary); color: #fff;
      font-size: 13px; font-weight: 600; cursor: pointer;
      border: none; text-decoration: none;
      transition: background .15s;
    }
    .btn-nav-solid:hover { background: var(--primary-dark); }

    /* ── HERO ── */
    .hero {
      max-width: 1200px; margin: 0 auto;
      padding: 60px 40px;
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 60px; align-items: center;
    }
    .hero-left {}
    .hero-badge {
      display: inline-flex; align-items: center; gap: 6px;
      background: var(--primary-light); color: var(--primary);
      font-size: 12px; font-weight: 600; padding: 5px 12px;
      border-radius: 20px; margin-bottom: 20px;
      text-transform: uppercase; letter-spacing: .05em;
    }
    .hero-title {
      font-size: 42px; font-weight: 800; line-height: 1.15;
      color: var(--dark); margin-bottom: 18px;
    }
    .hero-title span { color: var(--primary); }
    .hero-desc {
      font-size: 15px; color: var(--muted); line-height: 1.7;
      margin-bottom: 32px; max-width: 440px;
    }
    .hero-features {
      display: flex; flex-direction: column; gap: 12px;
      margin-bottom: 36px;
    }
    .hero-feature {
      display: flex; align-items: center; gap: 10px;
      font-size: 14px; color: var(--text);
    }
    .hero-feature-icon {
      width: 30px; height: 30px; border-radius: 8px;
      background: var(--primary-light); color: var(--primary);
      display: flex; align-items: center; justify-content: center;
      font-size: 14px; flex-shrink: 0;
    }
    .hero-cta {
      display: flex; gap: 12px; flex-wrap: wrap;
    }
    .btn-hero-primary {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 13px 28px; border-radius: 10px;
      background: var(--primary); color: #fff;
      font-size: 15px; font-weight: 700; text-decoration: none;
      border: none; cursor: pointer;
      box-shadow: 0 4px 16px rgba(138,112,214,.35);
      transition: all .2s;
    }
    .btn-hero-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
    .btn-hero-secondary {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 13px 28px; border-radius: 10px;
      background: var(--white); color: var(--primary);
      font-size: 15px; font-weight: 700; text-decoration: none;
      border: 2px solid var(--primary); cursor: pointer;
      transition: all .2s;
    }
    .btn-hero-secondary:hover { background: var(--primary-light); }

    /* ── ILLUSTRATION (right side) ── */
    .hero-right {
      position: relative; display: flex; justify-content: center;
    }
    .hero-illustration {
      width: 100%; max-width: 480px;
      background: var(--white);
      border-radius: 24px;
      padding: 28px;
      box-shadow: 0 20px 60px rgba(138,112,214,.18);
      position: relative;
    }
    /* Floating login form inside illustration */
    .illus-header {
      display: flex; align-items: center; gap: 10px;
      margin-bottom: 24px;
    }
    .illus-avatar {
      width: 42px; height: 42px; border-radius: 50%;
      background: var(--primary); color: #fff;
      display: flex; align-items: center; justify-content: center;
      font-size: 20px;
    }
    .illus-title { font-size: 18px; font-weight: 700; color: var(--dark); }
    .illus-sub { font-size: 13px; color: var(--muted); }

    .form-group { margin-bottom: 16px; }
    .form-label { font-size: 13px; font-weight: 600; color: var(--dark); margin-bottom: 6px; display: block; }
    .input-wrap { position: relative; }
    .input-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 15px; }
    .input-wrap input {
      width: 100%; padding: 11px 12px 11px 38px;
      border: 1.5px solid var(--border); border-radius: 9px;
      font-family: var(--font); font-size: 14px; color: var(--dark);
      outline: none; transition: border-color .15s;
      background: #fdfcff;
    }
    .input-wrap input:focus { border-color: var(--primary); background: #fff; }
    .input-wrap .pw-toggle {
      position: absolute; right: 7px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; color: var(--muted);
      left: auto; font-size: 15px; padding: 0;
    }
    .btn-submit {
      width: 100%; padding: 12px;
      background: var(--primary); color: #fff;
      border: none; border-radius: 9px;
      font-family: var(--font); font-size: 15px; font-weight: 700;
      cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;
      box-shadow: 0 4px 14px rgba(138,112,214,.3);
      transition: background .15s;
    }
    .btn-submit:hover { background: var(--primary-dark); }
    .error-box {
      background: #FFEBEE; color: #C62828; border-radius: 8px;
      padding: 10px 14px; font-size: 13px; margin-bottom: 16px;
      display: flex; align-items: center; gap: 8px;
    }
    .divider {
      text-align: center; font-size: 12px; color: var(--muted);
      margin: 14px 0; position: relative;
    }
    .divider::before, .divider::after {
      content: ''; position: absolute; top: 50%; width: 42%;
      height: 1px; background: var(--border);
    }
    .divider::before { left: 0; }
    .divider::after { right: 0; }
    .demo-btns { display: flex; flex-direction: column; gap: 6px; }
    .demo-btn {
      padding: 9px 12px; border-radius: 8px;
      font-family: var(--font); font-size: 13px;
      cursor: pointer; text-align: left; border: none;
      transition: opacity .15s;
    }
    .demo-btn:hover { opacity: .85; }
    .demo-btn.instructor { background: var(--primary-light); color: var(--primary); }
    .demo-btn.student { background: #f0f0f0; color: var(--text); border: 1px solid var(--border); }
    .form-footer {
      text-align: center; font-size: 13px; color: var(--muted); margin-top: 14px;
    }
    .form-footer a { color: var(--primary); font-weight: 600; text-decoration: none; }

    /* Floating cards around illustration */
    .float-card {
      position: absolute;
      background: var(--white);
      border-radius: 12px;
      padding: 10px 14px;
      box-shadow: 0 8px 24px rgba(0,0,0,.1);
      display: flex; align-items: center; gap: 8px;
      font-size: 12px; font-weight: 600; color: var(--dark);
      animation: float 3s ease-in-out infinite;
    }
    .float-card:nth-child(2) { animation-delay: 1s; }
    .float-card:nth-child(3) { animation-delay: 2s; }
    .float-card .fc-icon {
      width: 28px; height: 28px; border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      font-size: 14px;
    }
    .fc-1 { top: -60px; right: -20px; }
    .fc-2 { bottom: 60px; left: -24px; }
    @keyframes float {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-6px); }
    }

    /* ── STATS BAR ── */
    .stats-bar {
      background: var(--white);
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
      padding: 20px 40px;
    }
    .stats-inner {
      max-width: 1200px; margin: 0 auto;
      display: flex; justify-content: center; gap: 60px; flex-wrap: wrap;
    }
    .stat-item { text-align: center; }
    .stat-num { font-size: 26px; font-weight: 800; color: var(--primary); }
    .stat-label { font-size: 12px; color: var(--muted); margin-top: 2px; }

    /* ── FEATURES SECTION ── */
    .features {
      max-width: 1200px; margin: 0 auto; padding: 60px 40px;
    }
    .features-heading { text-align: center; margin-bottom: 40px; }
    .features-heading h2 { font-size: 30px; font-weight: 800; color: var(--dark); margin-bottom: 10px; }
    .features-heading p { font-size: 15px; color: var(--muted); }
    .features-grid {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;
    }
    .feature-card {
      background: var(--white); border-radius: 16px;
      padding: 24px; border: 1px solid var(--border);
      transition: box-shadow .2s, transform .2s;
    }
    .feature-card:hover { box-shadow: 0 8px 28px rgba(138,112,214,.14); transform: translateY(-3px); }
    .feature-card-icon {
      width: 48px; height: 48px; border-radius: 14px;
      background: var(--primary-light); color: var(--primary);
      display: flex; align-items: center; justify-content: center;
      font-size: 22px; margin-bottom: 14px;
    }
    .feature-card h3 { font-size: 16px; font-weight: 700; color: var(--dark); margin-bottom: 8px; }
    .feature-card p { font-size: 13px; color: var(--muted); line-height: 1.6; }

    /* ── FOOTER ── */
    .footer {
      background: var(--dark); color: rgba(255,255,255,.6);
      text-align: center; padding: 24px 40px;
      font-size: 13px;
    }
    .footer span { color: var(--primary); font-weight: 600; }

    @media (max-width: 900px) {
      .hero { grid-template-columns: 1fr; gap: 40px; padding: 40px 20px; }
      .hero-right { display: none; }
      .features-grid { grid-template-columns: 1fr 1fr; }
      .navbar { padding: 0 20px; }
      .navbar-links { display: none; }
    }
    @media (max-width: 600px) {
      .features-grid { grid-template-columns: 1fr; }
      .stats-inner { gap: 30px; }
      .hero-title { font-size: 30px; }
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <a href="#" class="navbar-brand">
    <div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
    ClassHub
  </a>
  <ul class="navbar-links">
    <li><a href="#features">Features</a></li>
    <li><a href="#about">About</a></li>
    <li><a href="<?= APP_URL ?>/register.php">Sign Up</a></li>
  </ul>
  <div class="navbar-actions">
    <a href="<?= APP_URL ?>/register.php" class="btn-nav-outline">Register</a>
    <a href="#login-form" class="btn-nav-solid">Sign In</a>
  </div>
</nav>

<!-- HERO -->
<section class="hero" id="login-form">
  <!-- LEFT: Headline + CTA -->
  <div class="hero-left">
    <div class="hero-badge"><i class="bi bi-stars"></i> PUP CCIS · COMP 018</div>
    <h1 class="hero-title">Your <span>Classroom</span>,<br>Organized &amp; Centralized</h1>
    <p class="hero-desc">ClassHub is a web-based platform built exclusively for your class section — manage assignments, announcements, groups, and grades all in one place.</p>
    <div class="hero-features">
      <?php foreach ([
        ['bi-clipboard2-check-fill', 'Submit and track assignments in real time'],
        ['bi-megaphone-fill',        'Get instant announcements from instructors'],
        ['bi-people-fill',           'View your group assignments per subject'],
        ['bi-bar-chart-fill',        'Monitor your grades and submission status'],
      ] as [$icon, $text]): ?>
      <div class="hero-feature">
        <div class="hero-feature-icon"><i class="bi <?= $icon ?>"></i></div>
        <?= $text ?>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="hero-cta">
      <a href="<?= APP_URL ?>/register.php" class="btn-hero-primary">
        <i class="bi bi-person-plus-fill"></i> Get Started
      </a>
      <a href="#features" class="btn-hero-secondary">
        <i class="bi bi-info-circle"></i> Learn More
      </a>
    </div>
  </div>

  <!-- RIGHT: Login Form -->
  <div class="hero-right">
    <!-- Floating badges -->
    <div class="float-card fc-1">
      <div class="fc-icon" style="background:#e8f5e9;color:#2e7d32"><i class="bi bi-check-circle-fill"></i></div>
      Assignment submitted!
    </div>
    <div class="float-card fc-2">
      <div class="fc-icon" style="background:#fff3e0;color:#e65100"><i class="bi bi-bell-fill"></i></div>
      New announcement
    </div>

    <div class="hero-illustration">
      <div class="illus-header">
        <div class="illus-avatar"><i class="bi bi-mortarboard-fill"></i></div>
        <div>
          <div class="illus-title">Welcome back 👋</div>
          <div class="illus-sub">Sign in to your ClassHub account</div>
        </div>
      </div>

      <?php if ($error): ?>
      <div class="error-box"><i class="bi bi-exclamation-circle-fill"></i><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-wrap">
            <i class="bi bi-envelope"></i>
            <input type="email" name="email" placeholder="you@classhub.edu"
                   value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-wrap">
            <i class="bi bi-lock"></i>
            <input type="password" name="password" id="passField" placeholder="••••••••" required>
            <button type="button" class="pw-toggle" id="togglePass"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn-submit">
          Sign In <i class="bi bi-arrow-right"></i>
        </button>
      </form>

      <div class="divider">or use a demo account</div>

      <div class="demo-btns">
        <button class="demo-btn instructor" data-email="angel@classhub.edu" data-pass="Student@123">
          👑 <strong>Student (Admin)</strong> — angel@classhub.edu / Student@123
        </button>
        <button class="demo-btn student" data-email="angel@classhub.edu" data-pass="Student@123">
          🎓 <strong>Student</strong> — angel@classhub.edu / Student@123
        </button>
      </div>

      <div class="form-footer">
        Don't have an account? <a href="<?= APP_URL ?>/register.php">Register here</a>
      </div>
    </div>
  </div>
</section>

<!-- STATS BAR -->
<div class="stats-bar">
  <div class="stats-inner">
    <?php foreach ([
      ['5', 'Subjects'],
      ['7', 'Assignments'],
      ['5', 'Study Groups'],
      ['6', 'Active Users'],
    ] as [$num, $label]): ?>
    <div class="stat-item">
      <div class="stat-num"><?= $num ?>+</div>
      <div class="stat-label"><?= $label ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- FEATURES -->
<section class="features" id="features">
  <div class="features-heading">
    <h2>Everything Your Class Needs</h2>
    <p>A complete platform built exclusively for your section — no clutter, no distractions.</p>
  </div>
  <div class="features-grid">
    <?php foreach ([
      ['bi-shield-lock-fill',      '#e8f5e9', '#2e7d32', 'Secure Access',          'Role-based login for students and instructors with secure session management.'],
      ['bi-journal-text',          '#e3f2fd', '#1565c0', 'Assignment Management',  'Create, submit, and track assignments with file uploads and real-time deadlines.'],
      ['bi-megaphone-fill',        '#fff3e0', '#e65100', 'Announcements',          'Instructors can post pinned or regular announcements visible to all enrolled students.'],
      ['bi-people-fill',           '#f3e5f5', '#6a1b9a', 'Group Management',       'Organize students into project groups per subject and manage members easily.'],
      ['bi-bar-chart-line-fill',   '#fce4ec', '#880e4f', 'Grade Monitoring',       'Students see their scores and feedback. Instructors get a full grade book per subject.'],
      ['bi-bell-fill',             '#e8eaf6', '#283593', 'Notifications',          'Real-time bell notifications keep everyone updated on new assignments and grades.'],
    ] as [$icon, $bg, $color, $title, $desc]): ?>
    <div class="feature-card">
      <div class="feature-card-icon" style="background:<?= $bg ?>;color:<?= $color ?>">
        <i class="bi <?= $icon ?>"></i>
      </div>
      <h3><?= $title ?></h3>
      <p><?= $desc ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer" id="about">
  <p>© 2026 <span>ClassHub</span> · PUP CCIS · COMP 018 – Web Development · January 2026</p>
  <p style="margin-top:6px">Gumasing · Lapitan · Maratas · Melegrito · Ramiro</p>
</footer>

<script>
document.getElementById('togglePass').addEventListener('click', function() {
  const f = document.getElementById('passField');
  f.type = f.type === 'password' ? 'text' : 'password';
  this.innerHTML = '<i class="bi bi-' + (f.type === 'password' ? 'eye' : 'eye-slash') + '"></i>';
});
document.querySelectorAll('.demo-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelector('[name=email]').value = btn.dataset.email;
    document.getElementById('passField').value   = btn.dataset.pass;
  });
});
</script>
</body>
</html>