<?php
// ============================================================
// classroom.php — Single Classroom View (Assignments, Announcements, Groups, Members)
// ============================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/ClassroomModel.php';
require_once __DIR__ . '/../src/models/AssignmentModel.php';
require_once __DIR__ . '/../src/models/AnnouncementModel.php';
require_once __DIR__ . '/../src/models/GroupModel.php';
AuthMiddleware::requireAuth();

$userId      = currentUserId();
$classroomId = (int)($_GET['id'] ?? 0);
$classroom   = ClassroomModel::getById($classroomId, $userId);

if (!$classroom || !$classroom['my_role']) {
    redirect(APP_URL . '/classrooms.php');
}

$isAdmin = $classroom['my_role'] === 'Admin';
$tab     = $_GET['tab'] ?? 'stream';

$getAssignmentInClassroom = function (int $assignmentId) use ($classroomId): array {
    $assignment = AssignmentModel::getById($assignmentId);
    if (!$assignment || (int)$assignment['classroom_id'] !== $classroomId) {
        jsonResponse(['success'=>false,'message'=>'Assignment not found or access denied.'], 403);
    }
    return $assignment;
};

$getAnnouncementInClassroom = function (int $announcementId) use ($classroomId): array {
    $announcement = AnnouncementModel::getById($announcementId);
    if (!$announcement || (int)$announcement['classroom_id'] !== $classroomId) {
        jsonResponse(['success'=>false,'message'=>'Announcement not found or access denied.'], 403);
    }
    return $announcement;
};

$getGroupInClassroom = function (int $groupId) use ($classroomId): array {
    $group = GroupModel::getById($groupId);
    if (!$group || (int)$group['classroom_id'] !== $classroomId) {
        jsonResponse(['success'=>false,'message'=>'Group not found or access denied.'], 403);
    }
    return $group;
};

// AJAX
if (isset($_GET['_ajax'])) {
    $body   = getJsonBody();
    $action = $body['action'] ?? '';

    // Assignments
    if ($action === 'create_assignment' && $isAdmin) {
        requireCsrf();
        $title = strip_tags(trim($body['title'] ?? ''));
        if (!$title) jsonResponse(['success'=>false,'message'=>'Title required.']);
        $id = AssignmentModel::create([
            'classroom_id' => $classroomId,
            'title'        => $title,
            'description'  => strip_tags($body['description'] ?? ''),
            'deadline'     => $body['deadline'] ?? date('Y-m-d H:i:s', strtotime('+7 days')),
            'max_points'   => (float)($body['max_points'] ?? 100),
            'status'       => $body['status'] ?? 'Published',
            'created_by'   => $userId,
        ]);
        // Notify members
        $memberIds = array_column(array_filter(ClassroomModel::getMembers($classroomId),fn($m)=>$m['role']==='Member'),'user_id');
        UserModel::pushNotification($memberIds,'assignment','New Assignment: '.$title,
            'A new assignment has been posted in '.$classroom['name'],
            APP_URL.'/classroom.php?id='.$classroomId.'&tab=assignments'
        );
        jsonResponse(['success'=>true,'id'=>$id,'message'=>'Assignment created!']);
    }

    if ($action === 'delete_assignment' && $isAdmin) {
        requireCsrf();
        $assignment = $getAssignmentInClassroom((int)($body['id']??0));
        AssignmentModel::delete((int)$assignment['assignment_id']);
        jsonResponse(['success'=>true,'message'=>'Assignment deleted.']);
    }

    if ($action === 'grade_submission' && $isAdmin) {
        requireCsrf();
        $assignment = $getAssignmentInClassroom((int)($body['assignment_id']??0));
        $targetUserId = (int)($body['user_id']??0);
        if (!ClassroomModel::isMember($classroomId, $targetUserId)) {
            jsonResponse(['success'=>false,'message'=>'Student is not a member of this classroom.'], 403);
        }
        if (!AssignmentModel::getSubmission((int)$assignment['assignment_id'], $targetUserId)) {
            jsonResponse(['success'=>false,'message'=>'Submission not found.'], 404);
        }
        AssignmentModel::gradeSubmission((int)$assignment['assignment_id'],$targetUserId,(float)($body['grade']??0),$body['feedback']??'');
        // Notify student
        UserModel::pushNotification([$targetUserId],'grade','Assignment Graded','Your submission has been graded.',APP_URL.'/grades.php');
        jsonResponse(['success'=>true,'message'=>'Graded!']);
    }

    // Announcements
    if ($action === 'create_announcement' && $isAdmin) {
        requireCsrf();
        $title = strip_tags(trim($body['title'] ?? ''));
        if (!$title) jsonResponse(['success'=>false,'message'=>'Title required.']);
        $id = AnnouncementModel::create([
            'classroom_id' => $classroomId,
            'title'        => $title,
            'content'      => strip_tags($body['content'] ?? ''),
            'is_pinned'    => !empty($body['is_pinned']) ? 1 : 0,
            'posted_by'    => $userId,
        ]);
        $memberIds = array_column(array_filter(ClassroomModel::getMembers($classroomId),fn($m)=>$m['role']==='Member'),'user_id');
        UserModel::pushNotification($memberIds,'announcement','New Announcement: '.$title,
            $classroom['name'].' posted a new announcement.',
            APP_URL.'/classroom.php?id='.$classroomId.'&tab=announcements'
        );
        jsonResponse(['success'=>true,'id'=>$id,'message'=>'Announcement posted!']);
    }

    if ($action === 'delete_announcement' && $isAdmin) {
        requireCsrf();
        $announcement = $getAnnouncementInClassroom((int)($body['id']??0));
        AnnouncementModel::delete((int)$announcement['announcement_id']);
        jsonResponse(['success'=>true,'message'=>'Deleted.']);
    }

    if ($action === 'update_announcement' && $isAdmin) {
        requireCsrf();
        $announcement = $getAnnouncementInClassroom((int)($body['id']??0));
        AnnouncementModel::update((int)$announcement['announcement_id'],[
            'title'     => strip_tags($body['title']??''),
            'content'   => strip_tags($body['content']??''),
            'is_pinned' => !empty($body['is_pinned'])?1:0,
        ]);
        jsonResponse(['success'=>true,'message'=>'Updated!']);
    }

    // Groups
    if ($action === 'create_group' && $isAdmin) {
        requireCsrf();
        $id = GroupModel::create(['classroom_id'=>$classroomId,'group_name'=>strip_tags($body['group_name']??''),'description'=>strip_tags($body['description']??''),'created_by'=>$userId]);
        jsonResponse(['success'=>true,'id'=>$id,'message'=>'Group created!']);
    }

    if ($action === 'delete_group' && $isAdmin) {
        requireCsrf();
        $group = $getGroupInClassroom((int)($body['id']??0));
        GroupModel::delete((int)$group['group_id']);
        jsonResponse(['success'=>true,'message'=>'Group deleted.']);
    }

    if ($action === 'add_group_member' && $isAdmin) {
        requireCsrf();
        $group = $getGroupInClassroom((int)($body['group_id']??0));
        $targetUserId = (int)($body['user_id']??0);
        if (!ClassroomModel::isMember($classroomId, $targetUserId)) {
            jsonResponse(['success'=>false,'message'=>'User is not a member of this classroom.'], 403);
        }
        GroupModel::addMember((int)$group['group_id'],$targetUserId);
        jsonResponse(['success'=>true,'message'=>'Member added!']);
    }

    if ($action === 'remove_group_member' && $isAdmin) {
        requireCsrf();
        $group = $getGroupInClassroom((int)($body['group_id']??0));
        GroupModel::removeMember((int)$group['group_id'],(int)($body['user_id']??0));
        jsonResponse(['success'=>true,'message'=>'Removed.']);
    }

    // Members
    if ($action === 'set_role' && $isAdmin) {
        requireCsrf();
        $targetId = (int)($body['user_id']??0);
        if ($targetId === $userId) jsonResponse(['success'=>false,'message'=>"You can't change your own role."]);
        if (!ClassroomModel::isMember($classroomId, $targetId)) {
            jsonResponse(['success'=>false,'message'=>'User is not a member of this classroom.'], 403);
        }
        $role = in_array($body['role'] ?? '', ['Admin','Member'], true) ? $body['role'] : 'Member';
        ClassroomModel::setRole($classroomId,$targetId,$role);
        jsonResponse(['success'=>true,'message'=>'Role updated!']);
    }

    if ($action === 'kick_member' && $isAdmin) {
        requireCsrf();
        $targetId = (int)($body['user_id']??0);
        if ($targetId === $userId) jsonResponse(['success'=>false,'message'=>"You can't remove yourself."]);
        if (!ClassroomModel::isMember($classroomId, $targetId)) {
            jsonResponse(['success'=>false,'message'=>'User is not a member of this classroom.'], 403);
        }
        ClassroomModel::removeMember($classroomId,$targetId);
        jsonResponse(['success'=>true,'message'=>'Member removed.']);
    }

    if ($action === 'regen_code' && $isAdmin) {
        requireCsrf();
        $code = ClassroomModel::regenerateCode($classroomId);
        jsonResponse(['success'=>true,'code'=>$code,'message'=>'Code regenerated!']);
    }

    if ($action === 'update_classroom' && $isAdmin) {
        requireCsrf();
        ClassroomModel::update($classroomId,[
            'name'        => strip_tags($body['name']??''),
            'description' => strip_tags($body['description']??''),
            'subject_code'=> strtoupper(strip_tags($body['subject_code']??'')),
            'schedule'    => strip_tags($body['schedule']??''),
            'room'        => strip_tags($body['room']??''),
        ]);
        jsonResponse(['success'=>true,'message'=>'Classroom updated!']);
    }

    jsonResponse(['success'=>false,'message'=>'Unknown action.']);
}

// File submission (multipart)
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='submit_assignment') {
    if (!isset($_SESSION['user_id'])) redirect(APP_URL.'/login.php');
    requireCsrf();
    $assignmentId = (int)($_POST['assignment_id']??0);
    $assignment   = AssignmentModel::getById($assignmentId);
    if (!$assignment || $assignment['classroom_id'] != $classroomId) {
        jsonResponse(['success'=>false,'message'=>'Assignment not found.']);
    }
    if ($assignment['status'] !== 'Published') {
        jsonResponse(['success'=>false,'message'=>'This assignment is not accepting submissions.']);
    }
    if (!empty($_FILES['file'])) {
        $uploaded = handleFileUpload($_FILES['file'], UPLOAD_ASSIGNMENTS, ALLOWED_EXTENSIONS);
        if ($uploaded) {
            AssignmentModel::upsertSubmission($assignmentId,$userId,['file_path'=>$uploaded,'original_name'=>$_FILES['file']['name']]);
            // Notify admins
            $admins = array_filter(ClassroomModel::getMembers($classroomId),fn($m)=>$m['role']==='Admin');
            $adminIds = array_column($admins,'user_id');
            $user = UserModel::findById($userId);
            UserModel::pushNotification($adminIds,'submission',($user['first_name'].' '.$user['last_name']).' submitted an assignment',
                $assignment['title'].' — '.$classroom['name'],
                APP_URL.'/classroom.php?id='.$classroomId.'&tab=assignments&view='.$assignmentId
            );
            jsonResponse(['success'=>true,'message'=>'Submitted successfully!']);
        }
    }
    jsonResponse(['success'=>false,'message'=>'Upload failed. Check file type and size.']);
}

// Load data for current tab
$assignments   = $isAdmin
    ? AssignmentModel::getAllForClassroom($classroomId)
    : AssignmentModel::getForClassroom($classroomId);
$announcements = AnnouncementModel::getForClassroom($classroomId);
$groups        = GroupModel::getByClassroom($classroomId);
$members       = ClassroomModel::getMembers($classroomId);

// Selected assignment detail
$viewAssignmentId = (int)($_GET['view'] ?? 0);
$viewAssignment   = $viewAssignmentId ? AssignmentModel::getById($viewAssignmentId) : null;
if ($viewAssignment && (
    (int)$viewAssignment['classroom_id'] !== $classroomId
    || (!$isAdmin && $viewAssignment['status'] === 'Draft')
)) {
    redirect(APP_URL . '/classroom.php?id=' . $classroomId . '&tab=assignments');
}
$viewSubmissions  = ($viewAssignment && $isAdmin) ? AssignmentModel::getSubmissions($viewAssignmentId) : [];
$mySubmission     = $viewAssignment ? AssignmentModel::getSubmission($viewAssignmentId, $userId) : null;

$pageTitle  = e($classroom['name']);
$activePage = 'classrooms';
ob_start();
?>

<!-- Classroom Banner -->
<div class="classroom-banner fade-in" style="background:<?= e($classroom['color']) ?>">
  <div class="classroom-banner-code"><?= e($classroom['subject_code'] ?? 'CLASSROOM') ?></div>
  <div class="classroom-banner-name"><?= e($classroom['name']) ?></div>
  <div class="classroom-banner-meta">
    <?php if ($classroom['schedule']): ?><span><i class="bi bi-clock"></i> <?= e($classroom['schedule']) ?></span><?php endif; ?>
    <?php if ($classroom['room']): ?><span><i class="bi bi-geo-alt"></i> <?= e($classroom['room']) ?></span><?php endif; ?>
    <span><i class="bi bi-people"></i> <?= $classroom['member_count'] ?> members</span>
    <span class="classroom-role-badge <?= $isAdmin?'role-admin':'role-member' ?>" style="background:rgba(255,255,255,.2);color:#fff"><?= $classroom['my_role'] ?></span>
  </div>
  <?php if ($isAdmin): ?>
  <div style="margin-top:12px;display:flex;gap:8px">
    <button class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)" onclick="editClassroom()"><i class="bi bi-pencil"></i> Edit</button>
    <button class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)" id="showCodeBtn"><i class="bi bi-key"></i> Join Code</button>
  </div>
  <?php endif; ?>
</div>

<!-- Tabs -->
<div class="tab-bar">
  <?php foreach (['stream'=>'Stream','assignments'=>'Assignments','announcements'=>'Announcements','groups'=>'Groups','members'=>'Members'] as $t=>$l): ?>
  <button class="tab-btn <?= $tab===$t?'active':'' ?>" onclick="switchTab('<?= $t ?>')"><?= $l ?></button>
  <?php endforeach; ?>
</div>

<!-- ── STREAM TAB ── -->
<div id="tab-stream" class="tab-content <?= $tab==='stream'?'':'hidden' ?>">
  <div class="content-with-aside">
    <div>
      <?php if ($isAdmin): ?>
      <div class="card" style="margin-bottom:16px">
        <div style="display:flex;gap:10px">
          <div class="user-avatar" style="flex-shrink:0">
            <?php if (!empty($_SESSION['user_avatar'])): ?>
            <img src="<?= APP_URL ?>/assets/uploads/avatars/<?= e($_SESSION['user_avatar']) ?>" alt="">
            <?php else: ?><?= e(getInitials($_SESSION['first_name']??'U',$_SESSION['last_name']??'')) ?><?php endif; ?>
          </div>
          <div style="flex:1;display:flex;gap:8px">
            <button class="btn btn-primary" onclick="document.getElementById('tab-assignments').click();openCreateAssignment()"><i class="bi bi-plus-lg"></i> New Assignment</button>
            <button class="btn btn-outline" onclick="document.getElementById('tab-announcements').click();openCreateAnnouncement()"><i class="bi bi-megaphone"></i> Announcement</button>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Recent announcements -->
      <?php foreach (array_slice($announcements, 0, 3) as $ann): ?>
      <div class="card" style="margin-bottom:12px">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">
          <div class="user-avatar" style="width:36px;height:36px;font-size:12px">
            <?= e(getInitials($ann['first_name'],$ann['last_name'])) ?>
          </div>
          <div>
            <div style="font-size:13px;font-weight:600;color:var(--clr-dark)"><?= e($ann['first_name'].' '.$ann['last_name']) ?></div>
            <div style="font-size:11px;color:var(--clr-muted)"><?= timeAgo($ann['created_at']) ?></div>
          </div>
          <?php if ($ann['is_pinned']): ?><i class="bi bi-pin-angle-fill" style="color:var(--clr-primary);margin-left:auto"></i><?php endif; ?>
        </div>
        <div class="announcement-title"><?= e($ann['title']) ?></div>
        <div class="announcement-content"><?= e($ann['content']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Right: info -->
    <div>
      <div class="card" style="margin-bottom:14px">
        <div class="card-title" style="margin-bottom:12px">Classroom Info</div>
        <div style="font-size:12px;color:var(--clr-muted);display:flex;flex-direction:column;gap:8px">
          <?php if ($classroom['description']): ?>
          <div><?= e($classroom['description']) ?></div>
          <?php endif; ?>
          <div><strong>Members:</strong> <?= $classroom['member_count'] ?></div>
          <div><strong>Assignments:</strong> <?= count($assignments) ?></div>
          <?php if ($isAdmin): ?>
          <div style="margin-top:8px">
            <div style="font-size:11px;font-weight:600;color:var(--clr-dark);margin-bottom:6px">JOIN CODE</div>
            <div class="join-code-box">
              <span class="join-code-value" id="codeDisplay"><?= e($classroom['code']) ?></span>
              <button class="btn btn-sm btn-ghost" onclick="copyCode('<?= e($classroom['code']) ?>')"><i class="bi bi-copy"></i></button>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ── ASSIGNMENTS TAB ── -->
<div id="tab-assignments" class="tab-content <?= $tab==='assignments'?'':'hidden' ?>">
  <?php if ($viewAssignment): ?>
  <!-- Assignment Detail -->
  <a href="<?= APP_URL ?>/classroom.php?id=<?= $classroomId ?>&tab=assignments" class="back-link"><i class="bi bi-arrow-left"></i> Back to Assignments</a>
  <div class="card fade-in">
    <div style="display:flex;align-items:flex-start;gap:14px;margin-bottom:20px">
      <div class="assignment-item-icon" style="width:46px;height:46px;font-size:20px"><i class="bi bi-journal-text"></i></div>
      <div style="flex:1">
        <h2 style="font-size:19px;font-weight:700;color:var(--clr-dark);margin-bottom:6px"><?= e($viewAssignment['title']) ?></h2>
        <div style="font-size:12px;color:var(--clr-muted)">
          Due <?= formatDateTime($viewAssignment['deadline']) ?> · <?= $viewAssignment['max_points'] ?> points
          <?php if (isPastDeadline($viewAssignment['deadline'])): ?><span class="badge badge-late" style="margin-left:6px">Overdue</span><?php endif; ?>
        </div>
      </div>
    </div>
    <?php if ($viewAssignment['description']): ?>
    <p style="font-size:14px;line-height:1.7;color:var(--clr-body);margin-bottom:20px"><?= nl2br(e($viewAssignment['description'])) ?></p>
    <?php endif; ?>

    <?php if (!$isAdmin): ?>
    <!-- Student submission form -->
    <div style="border-top:1px solid var(--clr-border);padding-top:18px">
      <div class="section-header"><span class="section-title" style="font-size:14px">Your Submission</span></div>
      <?php if ($mySubmission && $mySubmission['status'] !== 'Pending'): ?>
      <div style="background:var(--clr-primary-lt);border-radius:var(--radius);padding:14px;margin-bottom:14px">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
          <span class="badge badge-<?= strtolower($mySubmission['status']) ?>"><?= $mySubmission['status'] ?></span>
          <?php if ($mySubmission['grade'] !== null): ?>
          <strong style="font-size:14px"><?= $mySubmission['grade'] ?>/<?= $viewAssignment['max_points'] ?></strong>
          <?php endif; ?>
        </div>
        <?php if ($mySubmission['feedback']): ?>
        <div style="font-size:13px;color:var(--clr-body)"><strong>Feedback:</strong> <?= e($mySubmission['feedback']) ?></div>
        <?php endif; ?>
        <div style="font-size:12px;color:var(--clr-muted);margin-top:4px">Submitted <?= formatDateTime($mySubmission['submission_date']) ?></div>
      </div>
      <?php endif; ?>
      <form id="submitForm" enctype="multipart/form-data">
        <input type="hidden" name="action" value="submit_assignment">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="assignment_id" value="<?= $viewAssignment['assignment_id'] ?>">
        <div class="drop-zone" id="dropZone">
          <i class="bi bi-cloud-upload"></i>
          <p class="drop-label">Drag & drop or click to upload your file</p>
          <p style="font-size:11px;margin-top:4px;color:var(--clr-faint)">PDF, DOC, DOCX, ZIP, PNG, JPG · Max 10MB</p>
          <input type="file" name="file" id="fileInput" style="display:none" accept=".pdf,.doc,.docx,.zip,.rar,.png,.jpg,.jpeg,.txt,.pptx,.xlsx">
        </div>
        <div style="margin-top:12px;text-align:right">
          <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Submit</button>
        </div>
      </form>
    </div>
    <?php else: ?>
    <!-- Admin: view all submissions -->
    <div style="border-top:1px solid var(--clr-border);padding-top:18px">
      <div class="section-header">
        <span class="section-title" style="font-size:14px">Submissions (<?= count($viewSubmissions) ?>)</span>
      </div>
      <?php if (empty($viewSubmissions)): ?>
      <div class="empty-state" style="padding:20px"><i class="bi bi-inbox"></i><p>No submissions yet.</p></div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Student</th><th>Submitted</th><th>Status</th><th>Grade</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($viewSubmissions as $sub): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div class="user-avatar" style="width:28px;height:28px;font-size:10px"><?= e(getInitials($sub['first_name'],$sub['last_name'])) ?></div>
                <?= e($sub['first_name'].' '.$sub['last_name']) ?>
              </div>
            </td>
            <td style="font-size:12px;color:var(--clr-muted)"><?= $sub['submission_date'] ? formatDateTime($sub['submission_date']) : '—' ?></td>
            <td><span class="badge badge-<?= strtolower($sub['status']) ?>"><?= $sub['status'] ?></span></td>
            <td><?= $sub['grade'] !== null ? $sub['grade'].'/'.$viewAssignment['max_points'] : '—' ?></td>
            <td>
              <button class="btn btn-sm btn-primary" onclick='openGradeModal(<?= json_encode(['assignment_id'=>$viewAssignment['assignment_id'],'user_id'=>$sub['user_id'],'name'=>$sub['first_name'].' '.$sub['last_name'],'grade'=>$sub['grade'],'feedback'=>$sub['feedback'],'max'=>$viewAssignment['max_points']]) ?>)'>
                <?= $sub['grade']!==null ? 'Edit Grade' : 'Grade' ?>
              </button>
              <?php if ($sub['file_path']): ?>
              <a href="<?= APP_URL ?>/assets/uploads/assignments/<?= e($sub['file_path']) ?>" target="_blank" class="btn btn-sm btn-ghost"><i class="bi bi-download"></i></a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php else: ?>
  <!-- Assignments List -->
  <div class="card fade-in">
    <div class="section-header">
      <span class="section-title">Assignments</span>
      <?php if ($isAdmin): ?><button class="btn btn-primary" id="createAssignmentBtn"><i class="bi bi-plus-lg"></i> New Assignment</button><?php endif; ?>
    </div>
    <?php if (empty($assignments)): ?>
    <div class="empty-state"><i class="bi bi-journal-x"></i><h5>No assignments yet</h5><?php if($isAdmin): ?><p>Create the first assignment for this classroom.</p><?php endif; ?></div>
    <?php else: ?>
    <div class="assignment-list">
      <?php foreach ($assignments as $asgn): ?>
      <?php $sub = AssignmentModel::getSubmission($asgn['assignment_id'],$userId); ?>
      <a href="<?= APP_URL ?>/classroom.php?id=<?= $classroomId ?>&tab=assignments&view=<?= $asgn['assignment_id'] ?>" class="assignment-item">
        <div class="assignment-item-icon"><i class="bi bi-journal-text"></i></div>
        <div style="flex:1;min-width:0">
          <div class="assignment-item-title"><?= e($asgn['title']) ?></div>
          <div class="assignment-item-meta">Due <?= formatDate($asgn['deadline']) ?> · <?= $asgn['max_points'] ?> pts</div>
        </div>
        <?php if (!$isAdmin && $sub): ?>
        <span class="badge badge-<?= strtolower($sub['status']) ?>"><?= $sub['status'] ?></span>
        <?php elseif (isPastDeadline($asgn['deadline'])): ?>
        <span class="badge badge-late">Overdue</span>
        <?php else: ?>
        <span class="badge badge-pending"><?= $asgn['status'] ?></span>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
        <button class="btn btn-sm btn-ghost btn-icon" onclick="event.preventDefault();deleteAssignment(<?= $asgn['assignment_id'] ?>)" title="Delete"><i class="bi bi-trash" style="color:var(--clr-danger)"></i></button>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<!-- ── ANNOUNCEMENTS TAB ── -->
<div id="tab-announcements" class="tab-content <?= $tab==='announcements'?'':'hidden' ?>">
  <div class="card fade-in">
    <div class="section-header">
      <span class="section-title">Announcements</span>
      <?php if ($isAdmin): ?><button class="btn btn-primary" id="createAnnBtn"><i class="bi bi-plus-lg"></i> New Announcement</button><?php endif; ?>
    </div>
    <?php if (empty($announcements)): ?>
    <div class="empty-state"><i class="bi bi-megaphone"></i><h5>No announcements yet</h5></div>
    <?php else: ?>
    <?php foreach ($announcements as $ann): ?>
    <div class="announcement-item">
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <?php if ($ann['is_pinned']): ?><i class="bi bi-pin-angle-fill" style="color:var(--clr-primary)"></i><?php endif; ?>
        <span class="announcement-title"><?= e($ann['title']) ?></span>
        <?php if ($isAdmin): ?>
        <div style="margin-left:auto;display:flex;gap:4px">
          <button class="btn btn-sm btn-ghost btn-icon" onclick='editAnnouncement(<?= json_encode(["id"=>$ann['announcement_id'],"title"=>$ann['title'],"content"=>$ann['content'],"is_pinned"=>$ann['is_pinned']]) ?>)'><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-ghost btn-icon" onclick="deleteAnnouncement(<?= $ann['announcement_id'] ?>)"><i class="bi bi-trash" style="color:var(--clr-danger)"></i></button>
        </div>
        <?php endif; ?>
      </div>
      <div class="announcement-meta"><?= timeAgo($ann['created_at']) ?> · <?= e($ann['first_name'].' '.$ann['last_name']) ?></div>
      <div class="announcement-content"><?= nl2br(e($ann['content'])) ?></div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- ── GROUPS TAB ── -->
<div id="tab-groups" class="tab-content <?= $tab==='groups'?'':'hidden' ?>">
  <div class="card fade-in">
    <div class="section-header">
      <span class="section-title">Groups</span>
      <?php if ($isAdmin): ?><button class="btn btn-primary" id="createGroupBtn"><i class="bi bi-plus-lg"></i> New Group</button><?php endif; ?>
    </div>
    <?php if (empty($groups)): ?>
    <div class="empty-state"><i class="bi bi-people"></i><h5>No groups yet</h5></div>
    <?php else: ?>
    <div class="group-grid">
      <?php foreach ($groups as $grp): ?>
      <div class="group-card">
        <div class="group-card-header">
          <div class="group-card-icon"><i class="bi bi-people-fill"></i></div>
          <div style="flex:1;min-width:0">
            <div class="group-card-name"><?= e($grp['group_name']) ?></div>
            <?php if ($grp['description']): ?><div style="font-size:12px;color:var(--clr-muted)"><?= e($grp['description']) ?></div><?php endif; ?>
          </div>
          <?php if ($isAdmin): ?>
          <div class="group-card-actions">
            <button class="btn btn-sm btn-ghost btn-icon" onclick="addGroupMember(<?= $grp['group_id'] ?>,'<?= e(addslashes($grp['group_name'])) ?>')"><i class="bi bi-person-plus"></i></button>
            <button class="btn btn-sm btn-ghost btn-icon" onclick="deleteGroup(<?= $grp['group_id'] ?>)"><i class="bi bi-trash" style="color:var(--clr-danger)"></i></button>
          </div>
          <?php endif; ?>
        </div>
        <div style="font-size:12px;font-weight:600;color:var(--clr-muted);margin-bottom:8px">Members (<?= count($grp['members']) ?>)</div>
        <div style="display:flex;flex-wrap:wrap">
          <?php foreach ($grp['members'] as $m): ?>
          <div class="member-chip">
            <div class="member-chip-avatar"><?= e(getInitials($m['first_name'],$m['last_name'])) ?></div>
            <?= e($m['first_name'].' '.$m['last_name']) ?>
            <?php if ($isAdmin): ?>
            <button onclick="removeGroupMember(<?= $grp['group_id'] ?>,<?= $m['user_id'] ?>,this)" style="background:none;border:none;cursor:pointer;color:var(--clr-muted);font-size:12px;padding:0 0 0 3px;line-height:1" title="Remove"><i class="bi bi-x"></i></button>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
          <?php if (empty($grp['members'])): ?><span style="font-size:12px;color:var(--clr-faint)">No members yet</span><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ── MEMBERS TAB ── -->
<div id="tab-members" class="tab-content <?= $tab==='members'?'':'hidden' ?>">
  <div class="card fade-in">
    <div class="section-header">
      <span class="section-title">Members (<?= count($members) ?>)</span>
      <?php if ($isAdmin): ?>
      <div style="display:flex;gap:8px">
        <button class="btn btn-outline" onclick="copyCode('<?= e($classroom['code']) ?>')"><i class="bi bi-copy"></i> Copy Code</button>
        <button class="btn btn-ghost" id="regenCodeBtn"><i class="bi bi-arrow-clockwise"></i> New Code</button>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($isAdmin): ?>
    <div class="join-code-box" style="margin-bottom:16px">
      <div>
        <div style="font-size:11px;font-weight:600;color:var(--clr-primary);margin-bottom:3px">CLASSROOM CODE — share this to invite members</div>
        <span class="join-code-value" id="codeDisplay2"><?= e($classroom['code']) ?></span>
      </div>
      <button class="btn btn-sm btn-primary" onclick="copyCode('<?= e($classroom['code']) ?>')"><i class="bi bi-copy"></i> Copy</button>
    </div>
    <?php endif; ?>

    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><?php if($isAdmin): ?><th>Actions</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <div class="user-avatar" style="width:30px;height:30px;font-size:11px">
                <?php if (!empty($m['avatar'])): ?><img src="<?= APP_URL ?>/assets/uploads/avatars/<?= e($m['avatar']) ?>" alt=""><?php else: ?><?= e(getInitials($m['first_name'],$m['last_name'])) ?><?php endif; ?>
              </div>
              <?= e($m['first_name'].' '.$m['last_name']) ?>
              <?php if ($m['user_id']===$userId): ?><span style="font-size:11px;color:var(--clr-muted)">(you)</span><?php endif; ?>
            </div>
          </td>
          <td style="font-size:12px;color:var(--clr-muted)"><?= e($m['email']) ?></td>
          <td><span class="badge badge-<?= strtolower($m['role']) ?>"><?= $m['role'] ?></span></td>
          <td style="font-size:12px;color:var(--clr-muted)"><?= formatDate($m['joined_at']) ?></td>
          <?php if ($isAdmin): ?>
          <td>
            <?php if ($m['user_id'] !== $userId): ?>
            <button class="btn btn-sm btn-outline" onclick="setRole(<?= $m['user_id'] ?>,'<?= $m['role']==='Admin'?'Member':'Admin' ?>')">
              <?= $m['role']==='Admin' ? 'Demote' : 'Make Admin' ?>
            </button>
            <button class="btn btn-sm btn-ghost" onclick="kickMember(<?= $m['user_id'] ?>,'<?= e(addslashes($m['first_name'].' '.$m['last_name'])) ?>')" style="color:var(--clr-danger)">Remove</button>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
.tab-content.hidden { display: none; }
</style>

<script>
const CID = <?= $classroomId ?>;
const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
const ALL_MEMBERS = <?= json_encode($members) ?>;

// Tab switching
function switchTab(t) {
  document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
  document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
  document.getElementById('tab-'+t)?.classList.remove('hidden');
  document.querySelectorAll('.tab-btn').forEach(btn => { if(btn.textContent.toLowerCase().includes(t)||btn.onclick?.toString().includes(t)) btn.classList.add('active'); });
  history.replaceState(null,'',`?id=${CID}&tab=${t}`);
}
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    this.classList.add('active');
  });
});

// Assignment submission
document.getElementById('submitForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  try {
    const res = await fetch(`${APP_URL}/classroom.php?id=${CID}`, { method:'POST', body: fd });
    const data = await res.json();
    if (data.success) { toast(data.message,'success'); setTimeout(()=>location.reload(),800); }
    else toast(data.message,'error');
  } catch(err) { toast('Upload failed.','error'); }
});

// Assignments
<?php if ($isAdmin): ?>
document.getElementById('createAssignmentBtn')?.addEventListener('click', openCreateAssignment);
function openCreateAssignment() {
  showModal('New Assignment', `
    <div class="form-group"><label class="form-label">Title *</label><input type="text" id="aTitle" class="form-control" placeholder="Assignment title"></div>
    <div class="form-group"><label class="form-label">Description</label><textarea id="aDesc" class="form-control" rows="3" placeholder="Instructions…"></textarea></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group"><label class="form-label">Deadline *</label><input type="datetime-local" id="aDead" class="form-control"></div>
      <div class="form-group"><label class="form-label">Max Points</label><input type="number" id="aPoints" class="form-control" value="100" min="1"></div>
    </div>
    <div class="form-group"><label class="form-label">Status</label>
      <select id="aStatus" class="form-control"><option value="Published">Published</option><option value="Draft">Draft</option></select>
    </div>
  `, `<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doCreateA">Create</button>`);
  document.getElementById('aDead').value = new Date(Date.now()+7*86400000).toISOString().slice(0,16);
  document.getElementById('doCreateA').onclick = async () => {
    const res = await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_assignment',title:document.getElementById('aTitle').value,description:document.getElementById('aDesc').value,deadline:document.getElementById('aDead').value,max_points:document.getElementById('aPoints').value,status:document.getElementById('aStatus').value});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
}

function deleteAssignment(id) {
  confirmDelete('This assignment and all submissions will be permanently deleted.', async()=>{
    const res = await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'delete_assignment',id});
    if(res.success){toast(res.message,'success');setTimeout(()=>location.reload(),600);}else toast(res.message,'error');
  });
}

function openGradeModal(data) {
  showModal(`Grade: ${data.name}`, `
    <div class="form-group"><label class="form-label">Score (out of ${escapeHtml(data.max)})</label><input type="number" id="gScore" class="form-control" value="${escapeHtml(data.grade || '')}" min="0" max="${escapeHtml(data.max)}" step="0.5"></div>
    <div class="form-group"><label class="form-label">Feedback</label><textarea id="gFeedback" class="form-control" rows="3">${escapeHtml(data.feedback || '')}</textarea></div>
  `, `<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doGrade">Save Grade</button>`);
  document.getElementById('doGrade').onclick = async () => {
    const res = await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'grade_submission',assignment_id:data.assignment_id,user_id:data.user_id,grade:document.getElementById('gScore').value,feedback:document.getElementById('gFeedback').value});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),600);}else toast(res.message,'error');
  };
}

// Announcements
document.getElementById('createAnnBtn')?.addEventListener('click', openCreateAnnouncement);
function openCreateAnnouncement() {
  showModal('New Announcement',`
    <div class="form-group"><label class="form-label">Title *</label><input type="text" id="anTitle" class="form-control" placeholder="Announcement title"></div>
    <div class="form-group"><label class="form-label">Content</label><textarea id="anContent" class="form-control" rows="4" placeholder="Write your announcement…"></textarea></div>
    <div class="form-group" style="display:flex;align-items:center;gap:8px"><input type="checkbox" id="anPin"><label for="anPin" style="font-size:13px;font-weight:500">Pin this announcement</label></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doCreateAnn">Post</button>`);
  document.getElementById('doCreateAnn').onclick = async()=>{
    const res = await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_announcement',title:document.getElementById('anTitle').value,content:document.getElementById('anContent').value,is_pinned:document.getElementById('anPin').checked?1:0});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
}

function editAnnouncement(data) {
  showModal('Edit Announcement',`
    <div class="form-group"><label class="form-label">Title</label><input type="text" id="eaTitle" class="form-control" value="${escapeHtml(data.title)}"></div>
    <div class="form-group"><label class="form-label">Content</label><textarea id="eaContent" class="form-control" rows="4">${escapeHtml(data.content)}</textarea></div>
    <div class="form-group" style="display:flex;align-items:center;gap:8px"><input type="checkbox" id="eaPin" ${data.is_pinned?'checked':''}><label for="eaPin" style="font-size:13px;font-weight:500">Pinned</label></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doEditAnn">Save</button>`);
  document.getElementById('doEditAnn').onclick = async()=>{
    const res = await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'update_announcement',id:data.id,title:document.getElementById('eaTitle').value,content:document.getElementById('eaContent').value,is_pinned:document.getElementById('eaPin').checked?1:0});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
}

function deleteAnnouncement(id){
  confirmDelete('Delete this announcement?',async()=>{const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'delete_announcement',id});if(res.success){toast(res.message,'success');setTimeout(()=>location.reload(),600);}});
}

// Groups
document.getElementById('createGroupBtn')?.addEventListener('click', ()=>{
  showModal('New Group',`
    <div class="form-group"><label class="form-label">Group Name *</label><input type="text" id="gName" class="form-control" placeholder="e.g. Team Alpha"></div>
    <div class="form-group"><label class="form-label">Description</label><textarea id="gDesc" class="form-control" rows="2" placeholder="Optional description…"></textarea></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doCreateG">Create</button>`);
  document.getElementById('doCreateG').onclick = async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_group',group_name:document.getElementById('gName').value,description:document.getElementById('gDesc').value});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
});

function addGroupMember(groupId, groupName) {
  const opts = ALL_MEMBERS.map(m=>`<option value="${Number(m.user_id)}">${escapeHtml(`${m.first_name} ${m.last_name}`)}</option>`).join('');
  showModal(`Add Member — ${groupName}`,`
    <div class="form-group"><label class="form-label">Select Member</label><select id="gMemberSel" class="form-control">${opts}</select></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doAddGM">Add</button>`);
  document.getElementById('doAddGM').onclick = async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'add_group_member',group_id:groupId,user_id:parseInt(document.getElementById('gMemberSel').value)});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
}

async function removeGroupMember(groupId, userId, btn) {
  if(!confirm('Remove this member from the group?')) return;
  const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'remove_group_member',group_id:groupId,user_id:userId});
  if(res.success){toast(res.message,'success');btn.closest('.member-chip').remove();}else toast(res.message,'error');
}

function deleteGroup(id){
  confirmDelete('Delete this group?',async()=>{const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'delete_group',id});if(res.success){toast(res.message,'success');setTimeout(()=>location.reload(),600);}});
}

// Members
async function setRole(userId, role) {
  const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'set_role',user_id:userId,role});
  if(res.success){toast(res.message,'success');setTimeout(()=>location.reload(),600);}else toast(res.message,'error');
}

function kickMember(userId,name){
  confirmDelete(`Remove ${name} from the classroom?`,async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'kick_member',user_id:userId});
    if(res.success){toast(res.message,'success');setTimeout(()=>location.reload(),600);}else toast(res.message,'error');
  });
}

document.getElementById('regenCodeBtn')?.addEventListener('click', async()=>{
  if(!confirm('Generate a new classroom code? The old code will stop working.')) return;
  const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'regen_code'});
  if(res.success){
    toast(res.message,'success');
    document.getElementById('codeDisplay') && (document.getElementById('codeDisplay').textContent=res.code);
    document.getElementById('codeDisplay2') && (document.getElementById('codeDisplay2').textContent=res.code);
  }
});

document.getElementById('showCodeBtn')?.addEventListener('click',()=>{
  showModal('Classroom Join Code',`
    <p style="font-size:13px;color:var(--clr-muted);margin-bottom:16px">Share this code with students to let them join your classroom.</p>
    <div class="join-code-box" style="margin-bottom:12px">
      <span class="join-code-value"><?= e($classroom['code']) ?></span>
      <button class="btn btn-sm btn-primary" onclick="copyCode('<?= e($classroom['code']) ?>')"><i class="bi bi-copy"></i> Copy</button>
    </div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Close</button>`);
});

function editClassroom() {
  showModal('Edit Classroom',`
    <div class="form-group"><label class="form-label">Name *</label><input type="text" id="ecName" class="form-control" value="<?= e(addslashes($classroom['name'])) ?>"></div>
    <div class="form-group"><label class="form-label">Subject Code</label><input type="text" id="ecCode" class="form-control" value="<?= e(addslashes($classroom['subject_code']??'')) ?>"></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group"><label class="form-label">Schedule</label><input type="text" id="ecSched" class="form-control" value="<?= e(addslashes($classroom['schedule']??'')) ?>"></div>
      <div class="form-group"><label class="form-label">Room</label><input type="text" id="ecRoom" class="form-control" value="<?= e(addslashes($classroom['room']??'')) ?>"></div>
    </div>
    <div class="form-group"><label class="form-label">Description</label><textarea id="ecDesc" class="form-control" rows="2"><?= e($classroom['description']??'') ?></textarea></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doEditC">Save</button>`);
  document.getElementById('doEditC').onclick=async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'update_classroom',name:document.getElementById('ecName').value,subject_code:document.getElementById('ecCode').value,schedule:document.getElementById('ecSched').value,room:document.getElementById('ecRoom').value,description:document.getElementById('ecDesc').value});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
}
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
