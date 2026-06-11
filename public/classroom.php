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

$semesters = ClassroomModel::getSemesters($classroomId);
$selectedSemesterId = (int)($_GET['sem'] ?? 0);
$selectedSemester = null;
if ($selectedSemesterId > 0) {
    $selectedSemester = ClassroomModel::getSemester($classroomId, $selectedSemesterId);
}
if (!$selectedSemester) {
    $selectedSemester = ClassroomModel::getCurrentSemester($classroomId) ?: ($semesters[0] ?? null);
    $selectedSemesterId = $selectedSemester ? (int)$selectedSemester['semester_id'] : 0;
}
$courses = $selectedSemesterId ? ClassroomModel::getCoursesForSemester($selectedSemesterId) : [];
$semesterQuery = $selectedSemesterId ? '&sem=' . $selectedSemesterId : '';

$scheduleDays = [
    'SU' => 'Sunday',
    'M'  => 'Monday',
    'T'  => 'Tuesday',
    'W'  => 'Wednesday',
    'TH' => 'Thursday',
    'F'  => 'Friday',
    'S'  => 'Saturday',
];
$schedules = $selectedSemesterId ? ClassroomModel::getSchedulesForSemester($selectedSemesterId) : [];
$scheduleByDay = array_fill_keys(array_values($scheduleDays), []);
foreach ($schedules as $sch) {
    $dayName = $scheduleDays[$sch['day_of_week']] ?? null;
    if ($dayName === null) continue;

    $timeLabel = date('g:iA', strtotime($sch['start_time']));
    if (!empty($sch['end_time'])) {
        $timeLabel .= '-' . date('g:iA', strtotime($sch['end_time']));
    }
    $scheduleByDay[$dayName][] = [
        'schedule_id'  => (int)$sch['schedule_id'],
        'time'         => $timeLabel,
        'subject_code' => $sch['subject_code'],
        'description'  => $sch['description'],
        'faculty'      => $sch['faculty'] ?: 'TBA',
    ];
}
foreach ($scheduleByDay as &$dayItems) {
    usort($dayItems, function (array $a, array $b): int {
        $aStart = preg_match('/^\s*([0-9]{1,2}:[0-9]{2}[AP]M)/i', $a['time'], $aMatch) ? strtotime($aMatch[1]) : 0;
        $bStart = preg_match('/^\s*([0-9]{1,2}:[0-9]{2}[AP]M)/i', $b['time'], $bMatch) ? strtotime($bMatch[1]) : 0;
        return $aStart <=> $bStart;
    });
}
unset($dayItems);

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
        $assignmentSemesterId = (int)($body['semester_id'] ?? $selectedSemesterId);
        if ($assignmentSemesterId <= 0 || !ClassroomModel::getSemester($classroomId, $assignmentSemesterId)) {
            $assignmentSemesterId = $selectedSemesterId ?: null;
        }
        $courseId = (int)($body['course_id'] ?? 0);
        if ($courseId > 0 && !ClassroomModel::courseBelongsToClassroom($courseId, $classroomId, (int)$assignmentSemesterId)) {
            jsonResponse(['success'=>false,'message'=>'Selected subject does not belong to this classroom semester.'], 422);
        }
        $id = AssignmentModel::create([
            'classroom_id' => $classroomId,
            'semester_id'  => $assignmentSemesterId,
            'course_id'    => $courseId ?: null,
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
            APP_URL.'/classroom.php?id='.$classroomId.'&tab=assignments'.$semesterQuery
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
        $announcementSemesterId = (int)($body['semester_id'] ?? $selectedSemesterId);
        if ($announcementSemesterId <= 0 || !ClassroomModel::getSemester($classroomId, $announcementSemesterId)) {
            $announcementSemesterId = $selectedSemesterId ?: null;
        }
        $id = AnnouncementModel::create([
            'classroom_id' => $classroomId,
            'semester_id'  => $announcementSemesterId,
            'title'        => $title,
            'content'      => strip_tags($body['content'] ?? ''),
            'is_pinned'    => !empty($body['is_pinned']) ? 1 : 0,
            'posted_by'    => $userId,
        ]);
        $memberIds = array_column(array_filter(ClassroomModel::getMembers($classroomId),fn($m)=>$m['role']==='Member'),'user_id');
        UserModel::pushNotification($memberIds,'announcement','New Announcement: '.$title,
            $classroom['name'].' posted a new announcement.',
            APP_URL.'/classroom.php?id='.$classroomId.'&tab=announcements'.$semesterQuery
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
        $groupName = strip_tags(trim($body['group_name'] ?? ''));
        if ($groupName === '') jsonResponse(['success'=>false,'message'=>'Group name required.']);
        $groupSemesterId = (int)($body['semester_id'] ?? $selectedSemesterId);
        if ($groupSemesterId <= 0 || !ClassroomModel::getSemester($classroomId, $groupSemesterId)) {
            $groupSemesterId = $selectedSemesterId ?: null;
        }
        $courseId = (int)($body['course_id'] ?? 0);
        if ($courseId > 0 && !ClassroomModel::courseBelongsToClassroom($courseId, $classroomId, (int)$groupSemesterId)) {
            jsonResponse(['success'=>false,'message'=>'Selected course does not belong to this semester.'], 422);
        }
        $id = GroupModel::create([
            'classroom_id' => $classroomId,
            'semester_id'  => $groupSemesterId,
            'course_id'    => $courseId ?: null,
            'group_name'   => $groupName,
            'created_by'   => $userId,
        ]);
        // Add selected members (must belong to this classroom)
        $memberIds = is_array($body['member_ids'] ?? null) ? $body['member_ids'] : [];
        foreach ($memberIds as $mid) {
            $mid = (int)$mid;
            if ($mid > 0 && ClassroomModel::isMember($classroomId, $mid)) {
                GroupModel::addMember($id, $mid);
            }
        }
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
        $name = strip_tags(trim($body['name'] ?? ''));
        if ($name === '') jsonResponse(['success'=>false,'message'=>'Name required.']);
        ClassroomModel::update($classroomId,[
            'name'        => $name,
            'description' => strip_tags($body['description']??''),
        ]);
        jsonResponse(['success'=>true,'message'=>'Classroom updated!']);
    }

    // Courses
    if ($action === 'create_course' && $isAdmin) {
        requireCsrf();
        if ($selectedSemesterId <= 0) jsonResponse(['success'=>false,'message'=>'Select a semester first.']);
        $subjectCode = strtoupper(strip_tags(trim($body['subject_code'] ?? '')));
        $courseName  = strip_tags(trim($body['description'] ?? ''));
        if ($subjectCode === '' || $courseName === '') {
            jsonResponse(['success'=>false,'message'=>'Course code and name are required.']);
        }
        $id = ClassroomModel::addCourse($selectedSemesterId, [
            'subject_code' => $subjectCode,
            'description'  => $courseName,
            'faculty'      => strip_tags(trim($body['faculty'] ?? '')),
        ]);
        if (!$id) jsonResponse(['success'=>false,'message'=>'A course with that code already exists this semester.'], 422);
        jsonResponse(['success'=>true,'id'=>$id,'message'=>'Course added!']);
    }

    if ($action === 'delete_course' && $isAdmin) {
        requireCsrf();
        $courseId = (int)($body['id'] ?? 0);
        if (!ClassroomModel::courseBelongsToClassroom($courseId, $classroomId)) {
            jsonResponse(['success'=>false,'message'=>'Course not found or access denied.'], 403);
        }
        ClassroomModel::deleteCourse($courseId);
        jsonResponse(['success'=>true,'message'=>'Course removed.']);
    }

    // Schedule
    if ($action === 'create_schedule' && $isAdmin) {
        requireCsrf();
        $courseId = (int)($body['course_id'] ?? 0);
        if (!ClassroomModel::courseBelongsToClassroom($courseId, $classroomId, $selectedSemesterId)) {
            jsonResponse(['success'=>false,'message'=>'Selected course does not belong to this semester.'], 422);
        }
        $validDays = ['SU','M','T','W','TH','F','S'];
        $day = strtoupper(trim($body['day_of_week'] ?? ''));
        if (!in_array($day, $validDays, true)) jsonResponse(['success'=>false,'message'=>'Pick a valid day.']);
        $start = trim($body['start_time'] ?? '');
        $end   = trim($body['end_time'] ?? '');
        if ($start === '') jsonResponse(['success'=>false,'message'=>'Start time is required.']);
        $startTime = date('H:i:s', strtotime($start));
        $endTime   = $end !== '' ? date('H:i:s', strtotime($end)) : null;
        $id = ClassroomModel::addSchedule($courseId, $day, $startTime, $endTime);
        jsonResponse(['success'=>true,'id'=>$id,'message'=>'Schedule added!']);
    }

    if ($action === 'delete_schedule' && $isAdmin) {
        requireCsrf();
        $scheduleId = (int)($body['id'] ?? 0);
        if (!ClassroomModel::scheduleBelongsToClassroom($scheduleId, $classroomId)) {
            jsonResponse(['success'=>false,'message'=>'Schedule not found or access denied.'], 403);
        }
        ClassroomModel::deleteSchedule($scheduleId);
        jsonResponse(['success'=>true,'message'=>'Schedule removed.']);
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
                APP_URL.'/classroom.php?id='.$classroomId.'&tab=assignments'.$semesterQuery.'&view='.$assignmentId
            );
            jsonResponse(['success'=>true,'message'=>'Submitted successfully!']);
        }
    }
    jsonResponse(['success'=>false,'message'=>'Upload failed. Check file type and size.']);
}

// Load data for current tab
$assignments   = $isAdmin
    ? AssignmentModel::getAllForClassroom($classroomId, $selectedSemesterId)
    : AssignmentModel::getForClassroom($classroomId, $selectedSemesterId);
$announcements = AnnouncementModel::getForClassroom($classroomId, $selectedSemesterId);
$groups        = GroupModel::getByClassroom($classroomId, $selectedSemesterId);
$members       = ClassroomModel::getMembers($classroomId);

// Selected assignment detail
$viewAssignmentId = (int)($_GET['view'] ?? 0);
$viewAssignment   = $viewAssignmentId ? AssignmentModel::getById($viewAssignmentId) : null;
if ($viewAssignment && (
    (int)$viewAssignment['classroom_id'] !== $classroomId
    || (!$isAdmin && $viewAssignment['status'] === 'Draft')
)) {
    redirect(APP_URL . '/classroom.php?id=' . $classroomId . '&tab=assignments' . $semesterQuery);
}
$viewSubmissions  = ($viewAssignment && $isAdmin) ? AssignmentModel::getSubmissions($viewAssignmentId) : [];
$mySubmission     = $viewAssignment ? AssignmentModel::getSubmission($viewAssignmentId, $userId) : null;

$pageTitle  = e($classroom['name']);
$activePage = 'classrooms';
ob_start();
?>

<!-- Classroom Banner -->
<div class="classroom-banner fade-in" style="background:<?= e($classroom['color']) ?>">
  <div class="classroom-banner-code"><?= e($classroom['section_code'] ?? 'CLASSROOM') ?></div>
  <div class="classroom-banner-name"><?= e($classroom['name']) ?></div>
  <div class="classroom-banner-meta">
    <?php if ($selectedSemester): ?><span><i class="bi bi-calendar3"></i> <?= e($selectedSemester['term_name']) ?></span><?php endif; ?>
  </div>
  <?php if ($isAdmin): ?>
  <div style="margin-top:12px;display:flex;gap:8px">
    <button class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)" onclick="editClassroom()"><i class="bi bi-pencil"></i> Edit</button>
    <button class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)" id="showCodeBtn"><i class="bi bi-key"></i> Join Code</button>
  </div>
  <?php endif; ?>
</div>

<?php if (!empty($semesters)): ?>
<div class="card" style="margin:14px 0;padding:12px 14px">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
    <div style="font-size:12px;font-weight:700;color:var(--clr-dark)">Semester</div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <?php foreach ($semesters as $sem): ?>
      <?php $isSelectedSem = (int)$sem['semester_id'] === $selectedSemesterId; ?>
      <a href="<?= APP_URL ?>/classroom.php?id=<?= $classroomId ?>&tab=<?= e($tab) ?>&sem=<?= $sem['semester_id'] ?>"
         class="btn btn-sm <?= $isSelectedSem ? 'btn-primary' : 'btn-outline' ?>">
        <?= e($sem['term_name']) ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Tabs -->
<div class="tab-bar">
  <?php foreach (['stream'=>'Stream','courses'=>'Courses','schedule'=>'Schedule','assignments'=>'Assignments','announcements'=>'Announcements','groups'=>'Groups','members'=>'Members'] as $t=>$l): ?>
  <button class="tab-btn <?= $tab===$t?'active':'' ?>" onclick="switchTab('<?= $t ?>')"><?= $l ?></button>
  <?php endforeach; ?>
</div>

<!-- ── STREAM TAB ── -->
<div id="tab-stream" class="tab-content <?= $tab==='stream'?'':'hidden' ?>">
  <div class="content-with-aside">
    <div>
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
<!-- COURSES TAB -->
<div id="tab-courses" class="tab-content <?= $tab==='courses'?'':'hidden' ?>">
  <div class="card fade-in">
    <div class="section-header">
      <span class="section-title"><?= e($selectedSemester['term_name'] ?? 'Semester') ?> Courses</span>
      <?php if ($isAdmin && $selectedSemesterId): ?><button class="btn btn-primary" id="createCourseBtn"><i class="bi bi-plus-lg"></i> New Course</button><?php endif; ?>
    </div>
    <?php if (empty($courses)): ?>
    <div class="empty-state"><i class="bi bi-journals"></i><h5>No courses yet</h5><?php if($isAdmin): ?><p>Add the first course for this semester.</p><?php endif; ?></div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Course Code</th><th>Course Name</th><th>Faculty</th><?php if($isAdmin): ?><th></th><?php endif; ?></tr>
        </thead>
        <tbody>
        <?php foreach ($courses as $course): ?>
          <tr>
            <td style="font-weight:700;color:var(--clr-dark)"><?= e($course['subject_code']) ?></td>
            <td><?= e($course['description']) ?></td>
            <td style="font-size:12px;color:var(--clr-muted)"><?= e($course['faculty'] ?: 'TBA') ?></td>
            <?php if ($isAdmin): ?>
            <td style="text-align:right">
              <button class="btn btn-sm btn-ghost btn-icon" onclick="deleteCourse(<?= (int)$course['course_id'] ?>,'<?= e(addslashes($course['subject_code'])) ?>')" title="Remove course"><i class="bi bi-trash" style="color:var(--clr-danger)"></i></button>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- SCHEDULE TAB -->
<div id="tab-schedule" class="tab-content <?= $tab==='schedule'?'':'hidden' ?>">
  <div class="card fade-in">
    <div class="section-header">
      <span class="section-title"><?= e($selectedSemester['term_name'] ?? 'Semester') ?> Schedule</span>
      <?php if ($isAdmin && $selectedSemesterId): ?><button class="btn btn-primary" id="createScheduleBtn"<?= empty($courses) ? ' disabled title="Add a course first"' : '' ?>><i class="bi bi-plus-lg"></i> New Schedule</button><?php endif; ?>
    </div>
    <div style="display:flex;flex-direction:column;gap:12px">
      <?php foreach ($scheduleByDay as $dayName => $items): ?>
      <div style="border:1px solid var(--clr-border);border-radius:var(--radius);padding:14px">
        <div style="font-size:13px;font-weight:800;color:var(--clr-dark);margin-bottom:10px"><?= e($dayName) ?></div>
        <?php if (empty($items)): ?>
        <div style="font-size:12px;color:var(--clr-muted)">No classes</div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px">
          <?php foreach ($items as $item): ?>
          <div style="display:grid;grid-template-columns:150px 1fr auto;gap:12px;align-items:start">
            <div style="font-size:12px;font-weight:700;color:var(--clr-primary)"><?= e($item['time']) ?></div>
            <div>
              <div style="font-size:13px;font-weight:700;color:var(--clr-dark)"><?= e($item['subject_code']) ?> - <?= e($item['description']) ?></div>
              <div style="font-size:12px;color:var(--clr-muted);margin-top:2px"><?= e($item['faculty']) ?></div>
            </div>
            <?php if ($isAdmin): ?>
            <button class="btn btn-sm btn-ghost btn-icon" onclick="deleteSchedule(<?= (int)$item['schedule_id'] ?>)" title="Remove"><i class="bi bi-x" style="color:var(--clr-muted)"></i></button>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div id="tab-assignments" class="tab-content <?= $tab==='assignments'?'':'hidden' ?>">
  <?php if ($viewAssignment): ?>
  <!-- Assignment Detail -->
  <a href="<?= APP_URL ?>/classroom.php?id=<?= $classroomId ?>&tab=assignments<?= $semesterQuery ?>" class="back-link"><i class="bi bi-arrow-left"></i> Back to Assignments</a>
  <div class="card fade-in">
    <div style="display:flex;align-items:flex-start;gap:14px;margin-bottom:20px">
      <div class="assignment-item-icon" style="width:46px;height:46px;font-size:20px"><i class="bi bi-journal-text"></i></div>
      <div style="flex:1">
        <h2 style="font-size:19px;font-weight:700;color:var(--clr-dark);margin-bottom:6px"><?= e($viewAssignment['title']) ?></h2>
        <div style="font-size:12px;color:var(--clr-muted)">
          Due <?= formatDateTime($viewAssignment['deadline']) ?> · <?= $viewAssignment['max_points'] ?> points
          <?php if (!empty($viewAssignment['subject_code'])): ?> · <?= e($viewAssignment['subject_code']) ?><?php endif; ?>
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
      <a href="<?= APP_URL ?>/classroom.php?id=<?= $classroomId ?>&tab=assignments<?= $semesterQuery ?>&view=<?= $asgn['assignment_id'] ?>" class="assignment-item">
        <div class="assignment-item-icon"><i class="bi bi-journal-text"></i></div>
        <div style="flex:1;min-width:0">
          <div class="assignment-item-title"><?= e($asgn['title']) ?></div>
          <div class="assignment-item-meta">Due <?= formatDate($asgn['deadline']) ?> · <?= $asgn['max_points'] ?> pts<?php if (!empty($asgn['subject_code'])): ?> · <?= e($asgn['subject_code']) ?><?php endif; ?></div>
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
      <span class="section-title">Announcements<?= $selectedSemester ? ' - '.e($selectedSemester['term_name']) : '' ?></span>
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
        <?php if (!empty($ann['subject_code'])): ?><span class="badge badge-default"><?= e($ann['subject_code']) ?></span><?php endif; ?>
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
      <span class="section-title">Groups<?= $selectedSemester ? ' - '.e($selectedSemester['term_name']) : '' ?></span>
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
            <?php if (!empty($grp['subject_code'])): ?><div style="font-size:12px;color:var(--clr-muted)"><i class="bi bi-journal-text"></i> <?= e($grp['subject_code']) ?><?= !empty($grp['course_name']) ? ' - '.e($grp['course_name']) : '' ?></div><?php endif; ?>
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
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><?php if($isAdmin): ?><th>Actions</th><?php endif; ?></tr></thead>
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
const SELECTED_SEMESTER_ID = <?= $selectedSemesterId ?: 'null' ?>;
const COURSES = <?= json_encode($courses) ?>;

// Tab switching
function switchTab(t) {
  document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
  document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
  document.getElementById('tab-'+t)?.classList.remove('hidden');
  document.querySelectorAll('.tab-btn').forEach(btn => { if(btn.textContent.toLowerCase().includes(t)||btn.onclick?.toString().includes(t)) btn.classList.add('active'); });
  const sem = SELECTED_SEMESTER_ID ? `&sem=${SELECTED_SEMESTER_ID}` : '';
  history.replaceState(null,'',`?id=${CID}&tab=${t}${sem}`);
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
  const courseOptions = COURSES.map(c=>`<option value="${Number(c.course_id)}">${escapeHtml(c.subject_code)} - ${escapeHtml(c.description)}</option>`).join('');
  showModal('New Assignment', `
    <div class="form-group"><label class="form-label">Title *</label><input type="text" id="aTitle" class="form-control" placeholder="Assignment title"></div>
    <div class="form-group"><label class="form-label">Subject</label><select id="aCourse" class="form-control"><option value="">Semester-wide</option>${courseOptions}</select></div>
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
    const res = await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_assignment',semester_id:SELECTED_SEMESTER_ID,course_id:document.getElementById('aCourse').value,title:document.getElementById('aTitle').value,description:document.getElementById('aDesc').value,deadline:document.getElementById('aDead').value,max_points:document.getElementById('aPoints').value,status:document.getElementById('aStatus').value});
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
    const res = await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_announcement',semester_id:SELECTED_SEMESTER_ID,title:document.getElementById('anTitle').value,content:document.getElementById('anContent').value,is_pinned:document.getElementById('anPin').checked?1:0});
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
  const courseOptions = COURSES.map(c=>`<option value="${Number(c.course_id)}">${escapeHtml(c.subject_code)} - ${escapeHtml(c.description)}</option>`).join('');
  const memberOptions = ALL_MEMBERS.map(m=>`<option value="${Number(m.user_id)}">${escapeHtml(`${m.first_name} ${m.last_name}`)}</option>`).join('');
  showModal('New Group',`
    <div class="form-group"><label class="form-label">Group Name *</label><input type="text" id="gName" class="form-control" placeholder="e.g. Team Alpha"></div>
    <div class="form-group"><label class="form-label">Course</label><select id="gCourse" class="form-control"><option value="">No specific course</option>${courseOptions}</select></div>
    <div class="form-group"><label class="form-label">Members</label><select id="gMembers" class="form-control" multiple size="6">${memberOptions}</select><div style="font-size:11px;color:var(--clr-muted);margin-top:4px">Hold Ctrl (Cmd on Mac) to select multiple.</div></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doCreateG">Create</button>`);
  document.getElementById('doCreateG').onclick = async()=>{
    const memberIds = Array.from(document.getElementById('gMembers').selectedOptions).map(o=>parseInt(o.value));
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_group',semester_id:SELECTED_SEMESTER_ID,group_name:document.getElementById('gName').value,course_id:document.getElementById('gCourse').value,member_ids:memberIds});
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
    <div class="form-group"><label class="form-label">Description</label><textarea id="ecDesc" class="form-control" rows="3"><?= e($classroom['description']??'') ?></textarea></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doEditC">Save</button>`);
  document.getElementById('doEditC').onclick=async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'update_classroom',name:document.getElementById('ecName').value,description:document.getElementById('ecDesc').value});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
}

// Courses
document.getElementById('createCourseBtn')?.addEventListener('click', ()=>{
  showModal('New Course',`
    <div class="form-group"><label class="form-label">Course Code *</label><input type="text" id="cCode" class="form-control" placeholder="e.g. COMP 016"></div>
    <div class="form-group"><label class="form-label">Course Name *</label><input type="text" id="cName" class="form-control" placeholder="e.g. Web Development"></div>
    <div class="form-group"><label class="form-label">Faculty</label><input type="text" id="cFaculty" class="form-control" placeholder="Optional"></div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doCreateC">Add</button>`);
  document.getElementById('doCreateC').onclick=async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_course',subject_code:document.getElementById('cCode').value,description:document.getElementById('cName').value,faculty:document.getElementById('cFaculty').value});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
});

function deleteCourse(id,code){
  confirmDelete(`Remove ${code}? Its schedule entries will also be removed.`,async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'delete_course',id});
    if(res.success){toast(res.message,'success');setTimeout(()=>location.reload(),600);}else toast(res.message,'error');
  });
}

// Schedule
document.getElementById('createScheduleBtn')?.addEventListener('click', ()=>{
  const courseOptions = COURSES.map(c=>`<option value="${Number(c.course_id)}">${escapeHtml(c.subject_code)} - ${escapeHtml(c.description)}</option>`).join('');
  const dayOptions = [['M','Monday'],['T','Tuesday'],['W','Wednesday'],['TH','Thursday'],['F','Friday'],['S','Saturday'],['SU','Sunday']]
    .map(d=>`<option value="${d[0]}">${d[1]}</option>`).join('');
  showModal('New Schedule',`
    <div class="form-group"><label class="form-label">Course *</label><select id="sCourse" class="form-control">${courseOptions}</select></div>
    <div class="form-group"><label class="form-label">Day *</label><select id="sDay" class="form-control">${dayOptions}</select></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      <div class="form-group"><label class="form-label">Start Time *</label><input type="time" id="sStart" class="form-control"></div>
      <div class="form-group"><label class="form-label">End Time</label><input type="time" id="sEnd" class="form-control"></div>
    </div>
  `,`<button class="btn btn-ghost" onclick="hideModal()">Cancel</button><button class="btn btn-primary" id="doCreateS">Add</button>`);
  document.getElementById('doCreateS').onclick=async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'create_schedule',course_id:document.getElementById('sCourse').value,day_of_week:document.getElementById('sDay').value,start_time:document.getElementById('sStart').value,end_time:document.getElementById('sEnd').value});
    if(res.success){toast(res.message,'success');hideModal();setTimeout(()=>location.reload(),800);}else toast(res.message,'error');
  };
});

function deleteSchedule(id){
  confirmDelete('Remove this schedule entry?',async()=>{
    const res=await ajaxPost(`${APP_URL}/classroom.php?id=${CID}&_ajax=1`,{action:'delete_schedule',id});
    if(res.success){toast(res.message,'success');setTimeout(()=>location.reload(),600);}else toast(res.message,'error');
  });
}
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../src/views/layouts/main.php';
?>
