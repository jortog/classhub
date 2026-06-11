<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/ClassroomModel.php';
require_once __DIR__ . '/../src/models/AnnouncementModel.php';
AuthMiddleware::requireAuth();

$userId      = currentUserId();
$classrooms  = ClassroomModel::getForUser($userId);
$recent      = AnnouncementModel::getRecent($userId, 50);

// Filter by classroom
$filterClassroom = (int)($_GET['classroom'] ?? 0);
if ($filterClassroom) {
    $recent = array_filter($recent, fn($a) => (int)$a['classroom_id'] === $filterClassroom);
}

$pageTitle  = 'Announcements';
$activePage = 'announcements';
ob_start();
?>

<div class="content-with-aside">
  <div>
    <div class="card fade-in">
      <div class="section-header">
        <span class="section-title">
          <?= $filterClassroom ? 'Filtered Announcements' : 'All Announcements' ?>
        </span>
        <span style="font-size:12px;color:var(--clr-muted)"><?= count($recent) ?> posts</span>
      </div>

      <?php if (empty($recent)): ?>
      <div class="empty-state">
        <i class="bi bi-megaphone"></i>
        <h5>No announcements yet</h5>
        <p>Announcements from all your classrooms will appear here.</p>
      </div>
      <?php else: ?>
      <?php foreach ($recent as $ann): ?>
      <div class="announcement-item">
        <div style="display:flex;align-items:flex-start;gap:10px">
          <div class="user-avatar" style="width:36px;height:36px;font-size:13px;flex-shrink:0">
            <?= e(getInitials($ann['classroom_name'][0] ?? 'C', $ann['classroom_name'][1] ?? 'L')) ?>
          </div>
          <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px">
              <a href="<?= APP_URL ?>/classroom.php?id=<?= $ann['classroom_id'] ?>&tab=announcements<?= !empty($ann['semester_id']) ? '&sem='.(int)$ann['semester_id'] : '' ?>"
                 class="subj-chip" style="background:<?= e($ann['color']) ?>;text-decoration:none">
                <?= e($ann['classroom_name']) ?>
              </a>
              <?php if (!empty($ann['subject_code'])): ?><span class="badge badge-default"><?= e($ann['subject_code']) ?></span><?php endif; ?>
              <?php if ($ann['is_pinned']): ?>
              <i class="bi bi-pin-angle-fill" style="color:var(--clr-primary);font-size:12px" title="Pinned"></i>
              <?php endif; ?>
            </div>
            <div class="announcement-title"><?= e($ann['title']) ?></div>
            <div class="announcement-meta"><?= timeAgo($ann['created_at']) ?></div>
            <div class="announcement-content"><?= nl2br(e(truncate($ann['content'], 200))) ?></div>
            <a href="<?= APP_URL ?>/classroom.php?id=<?= $ann['classroom_id'] ?>&tab=announcements<?= !empty($ann['semester_id']) ? '&sem='.(int)$ann['semester_id'] : '' ?>"
               style="display:inline-block;margin-top:8px;font-size:12px;font-weight:600;color:var(--clr-primary);text-decoration:none">
              View in Classroom →
            </a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- ASIDE -->
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:12px">Filter by Classroom</div>
      <a href="<?= APP_URL ?>/announcements.php"
         style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:var(--radius);text-decoration:none;background:<?= !$filterClassroom ? 'var(--clr-primary-lt)' : '' ?>;color:<?= !$filterClassroom ? 'var(--clr-primary)' : 'var(--clr-body)' ?>;font-size:13px;font-weight:<?= !$filterClassroom ? '600' : '400' ?>;transition:background .12s"
         onmouseover="this.style.background='var(--clr-bg)'" onmouseout="this.style.background='<?= !$filterClassroom ? 'var(--clr-primary-lt)' : '' ?>'">
        <i class="bi bi-grid" style="font-size:14px"></i> All Classrooms
      </a>
      <?php foreach ($classrooms as $c): ?>
      <a href="<?= APP_URL ?>/announcements.php?classroom=<?= $c['classroom_id'] ?>"
         style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:var(--radius);text-decoration:none;background:<?= $filterClassroom===$c['classroom_id'] ? 'var(--clr-primary-lt)' : '' ?>;color:<?= $filterClassroom===$c['classroom_id'] ? 'var(--clr-primary)' : 'var(--clr-body)' ?>;font-size:13px;font-weight:<?= $filterClassroom===$c['classroom_id'] ? '600' : '400' ?>;transition:background .12s"
         onmouseover="this.style.background='var(--clr-bg)'" onmouseout="this.style.background='<?= $filterClassroom===$c['classroom_id'] ? 'var(--clr-primary-lt)' : '' ?>'">
        <div style="width:8px;height:8px;border-radius:50%;background:<?= e($c['color']) ?>;flex-shrink:0"></div>
        <?= e(truncate($c['name'], 28)) ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
