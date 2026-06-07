<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Dashboard') ?> — ClassHub</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= APP_URL ?>/assets/css/app.css" rel="stylesheet">
  <?= $extraHead ?? '' ?>
</head>
<body>
  <!-- ── SIDEBAR ── -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
      <span class="brand-text">ClassHub</span>
    </div>

    <nav class="sidebar-nav">
      <a href="<?= APP_URL ?>/dashboard.php"
         class="nav-link <?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-house-fill"></i><span>Home</span>
      </a>
      <a href="<?= APP_URL ?>/subjects.php"
         class="nav-link <?= ($activePage ?? '') === 'subjects' ? 'active' : '' ?>">
        <i class="bi bi-journal-bookmark-fill"></i><span>Courses</span>
      </a>
      <a href="<?= APP_URL ?>/assignments.php"
         class="nav-link <?= ($activePage ?? '') === 'assignments' ? 'active' : '' ?>">
        <i class="bi bi-clipboard2-check-fill"></i><span>Assignments</span>
      </a>
      <a href="<?= APP_URL ?>/announcements.php"
         class="nav-link <?= ($activePage ?? '') === 'announcements' ? 'active' : '' ?>">
        <i class="bi bi-megaphone-fill"></i><span>Announcements</span>
      </a>
      <a href="<?= APP_URL ?>/groups.php"
         class="nav-link <?= ($activePage ?? '') === 'groups' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i><span>Groups</span>
      </a>
      <?php if (isStudent()): ?>
      <a href="<?= APP_URL ?>/grades.php"
         class="nav-link <?= ($activePage ?? '') === 'grades' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-fill"></i><span>Grades</span>
      </a>
      <?php endif; ?>
    </nav>

    <div class="sidebar-bottom">
      <a href="<?= APP_URL ?>/settings.php"
         class="nav-link <?= ($activePage ?? '') === 'settings' ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i><span>Settings</span>
      </a>
      <a href="<?= APP_URL ?>/logout.php" class="nav-link nav-link-logout">
        <i class="bi bi-box-arrow-right"></i><span>Log Out</span>
      </a>
    </div>
  </aside>

  <!-- ── OVERLAY (mobile) ── -->
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- ── MAIN WRAPPER ── -->
  <div class="main-wrapper">
    <!-- ── TOP HEADER ── -->
    <header class="top-header">
      <div class="header-left">
        <button class="sidebar-toggle d-lg-none" id="sidebarToggle">
          <i class="bi bi-list"></i>
        </button>
        <h1 class="page-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
      </div>
      <div class="header-center">
        <div class="search-bar">
          <i class="bi bi-search"></i>
          <input type="text" id="globalSearch" placeholder="Search…" autocomplete="off">
          <div class="search-results" id="searchResults"></div>
        </div>
      </div>
      <div class="header-right">
        <div class="notif-wrapper">
          <button class="btn-icon" id="notifBtn" title="Notifications">
            <i class="bi bi-bell-fill"></i>
            <span class="badge-dot" id="notifBadge" style="display:none"></span>
          </button>
          <div class="notif-dropdown" id="notifDropdown">
            <div class="notif-header">
              <span>Notifications</span>
              <button class="mark-all-read" id="markAllRead">Mark all read</button>
            </div>
            <div class="notif-list" id="notifList">
              <div class="notif-empty"><i class="bi bi-bell-slash"></i><p>No notifications</p></div>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- ── PAGE CONTENT ── -->
    <main class="page-content">
      <div class="content-grid">
        <!-- LEFT: Main content -->
        <div class="content-main">
          <?= $content ?? '' ?>
        </div>
        <!-- RIGHT: Profile & widgets panel -->
        <?php if (!isset($hideRightPanel)): ?>
        <aside class="content-sidebar">
          <!-- Profile card -->
          <div class="profile-card">
            <div class="profile-card-header">
              <span>Profile</span>
              <a href="<?= APP_URL ?>/settings.php" class="btn-icon-sm"><i class="bi bi-pencil"></i></a>
            </div>
            <div class="profile-avatar-wrap">
              <?php if (!empty($_SESSION['user_avatar'])): ?>
                <img src="<?= e(APP_URL . '/assets/uploads/avatars/' . $_SESSION['user_avatar']) ?>" class="profile-avatar-img" alt="Avatar">
              <?php else: ?>
                <div class="profile-avatar-initials">
                  <?= getInitials($_SESSION['first_name'], $_SESSION['last_name']) ?>
                </div>
              <?php endif; ?>
            </div>
            <div class="profile-name"><?= e($_SESSION['full_name']) ?></div>
            <?php if (!empty($_SESSION['year_level'])): ?>
              <div class="profile-level"><?= e($_SESSION['year_level']) ?></div>
            <?php else: ?>
              <div class="profile-level"><?= e(userRole()) ?></div>
            <?php endif; ?>
          </div>

          <!-- Calendar widget -->
          <div class="widget-card">
            <div class="calendar-widget" id="calendarWidget"></div>
          </div>

          <!-- Quick task progress (assignments) -->
          <div class="widget-card">
            <div class="widget-header">
              <span>Upcoming</span>
              <a href="<?= APP_URL ?>/assignments.php" class="widget-link">View All</a>
            </div>
            <div id="upcomingWidget">
              <div class="spinner-sm"><div class="spinner-border spinner-border-sm text-primary" role="status"></div></div>
            </div>
          </div>
        </aside>
        <?php endif; ?>
      </div>
    </main>
  </div><!-- /.main-wrapper -->

  <!-- ── TOAST CONTAINER ── -->
  <div class="toast-container" id="toastContainer"></div>

  <!-- ── GLOBAL MODAL ── -->
  <div class="modal fade" id="globalModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="globalModalTitle">Title</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="globalModalBody"></div>
        <div class="modal-footer" id="globalModalFooter"></div>
      </div>
    </div>
  </div>

  <script>const APP_URL = '<?= APP_URL ?>', CSRF_TOKEN = '<?= csrfToken() ?>';</script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= APP_URL ?>/assets/js/app.js"></script>
  <?= $extraScripts ?? '' ?>
</body>
</html>
