<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'ClassHub') ?> — ClassHub</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= APP_URL ?>/assets/css/app.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/app.css') ?>" rel="stylesheet">
</head>
<body>

<div class="app-layout">

  <!-- ── SIDEBAR ── -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="sidebar-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
      <span class="sidebar-brand-name">ClassHub</span>
    </div>

    <nav class="sidebar-nav">
      <a href="<?= APP_URL ?>/dashboard.php" class="sidebar-link <?= ($activePage??'')==='dashboard' ? 'active' : '' ?>">
        <i class="bi bi-house-fill"></i> Dashboard
      </a>
      <a href="<?= APP_URL ?>/classrooms.php" class="sidebar-link <?= ($activePage??'')==='classrooms' ? 'active' : '' ?>">
        <i class="bi bi-grid-3x3-gap-fill"></i> My Classrooms
      </a>

      <div class="sidebar-divider"></div>
      <div class="sidebar-section-label">Academics</div>

      <a href="<?= APP_URL ?>/assignments.php" class="sidebar-link <?= ($activePage??'')==='assignments' ? 'active' : '' ?>">
        <i class="bi bi-journal-text"></i> Assignments
      </a>
      <a href="<?= APP_URL ?>/announcements.php" class="sidebar-link <?= ($activePage??'')==='announcements' ? 'active' : '' ?>">
        <i class="bi bi-megaphone-fill"></i> Announcements
      </a>
      <a href="<?= APP_URL ?>/groups.php" class="sidebar-link <?= ($activePage??'')==='groups' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i> Groups
      </a>
      <a href="<?= APP_URL ?>/grades.php" class="sidebar-link <?= ($activePage??'')==='grades' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-fill"></i> Grades
      </a>

      <div class="sidebar-divider"></div>
      <div class="sidebar-section-label">Account</div>

      <a href="<?= APP_URL ?>/settings.php" class="sidebar-link <?= ($activePage??'')==='settings' ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i> Settings
      </a>
    </nav>

    <div class="sidebar-footer">
      <a href="<?= APP_URL ?>/logout.php" class="sidebar-link" style="border-left:none;padding:8px 0">
        <i class="bi bi-box-arrow-right"></i> Log Out
      </a>
    </div>
  </aside>

  <!-- ── MAIN ── -->
  <div class="main-wrap">

    <!-- Topbar -->
    <header class="topbar">
      <button class="icon-btn" id="sidebarToggle" style="display:none"><i class="bi bi-list" style="font-size:20px"></i></button>
      <div class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></div>

      <!-- Search -->
      <div class="topbar-search" style="position:relative">
        <i class="bi bi-search"></i>
        <input type="text" id="globalSearch" placeholder="Search classrooms, assignments…">
        <div id="searchResults" class="search-results" style="display:none"></div>
      </div>

      <div class="topbar-actions">
        <!-- Notifications -->
        <div style="position:relative">
          <button class="icon-btn" id="notifBtn" title="Notifications">
            <i class="bi bi-bell-fill" style="font-size:16px"></i>
            <?php
            $unreadCount = UserModel::unreadNotifications($_SESSION['user_id']);
            ?>
            <?php if ($unreadCount > 0): ?>
            <span class="notif-badge" id="notifBadge"><?= $unreadCount ?></span>
            <?php else: ?>
            <span class="notif-badge" id="notifBadge" style="display:none"></span>
            <?php endif; ?>
          </button>
          <div class="notif-dropdown" id="notifDropdown">
            <div class="notif-header">
              Notifications
              <button class="btn btn-sm btn-ghost" onclick="ajaxPost('<?= APP_URL ?>/api/notifications.php',{action:'mark_read'});document.querySelectorAll('.notif-item').forEach(n=>n.classList.remove('unread'));document.getElementById('notifBadge').style.display='none'">Mark all read</button>
            </div>
            <div class="notif-list" id="notifList">
              <div class="notif-empty">Loading…</div>
            </div>
          </div>
        </div>

      </div>
    </header>

    <!-- Page Content -->
    <main class="page-content fade-in">
      <?= $content ?? '' ?>
    </main>

  </div><!-- /.main-wrap -->
</div><!-- /.app-layout -->

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Global Modal -->
<div class="modal-overlay" id="globalModal">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title"></span>
      <button class="icon-btn" onclick="hideModal()"><i class="bi bi-x-lg"></i></button>
    </div>
    <div id="modalBody"></div>
    <div class="modal-footer" id="modalFooter"></div>
  </div>
</div>

<meta name='csrf' content='<?= csrfToken() ?>'>
<script>
const APP_URL = '<?= APP_URL ?>';
const CSRF_TOKEN = '<?= csrfToken() ?>';
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
