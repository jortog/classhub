<?php
// ============================================================
// src/models/ClassroomModel.php - ClassHub v2
// ============================================================

class ClassroomModel {

    private static function classroomSelectFields(): string {
        return '
            c.*,
            c.section_code AS subject_code,
            NULL AS schedule,
            NULL AS room,
            (SELECT term_name FROM classroom_semesters
             WHERE classroom_id=c.classroom_id AND is_current=1
             ORDER BY term_order LIMIT 1) AS current_semester,
            (SELECT semester_id FROM classroom_semesters
             WHERE classroom_id=c.classroom_id AND is_current=1
             ORDER BY term_order LIMIT 1) AS current_semester_id,
            (SELECT COUNT(*) FROM classroom_courses cc
             JOIN classroom_semesters cs ON cs.semester_id=cc.semester_id
             WHERE cs.classroom_id=c.classroom_id) AS course_count
        ';
    }

    /** All classrooms/sections the user belongs to */
    public static function getForUser(int $userId): array {
        $stmt = db()->prepare('
            SELECT ' . self::classroomSelectFields() . ',
                   cm.role AS my_role,
                   (SELECT COUNT(*) FROM classroom_members WHERE classroom_id=c.classroom_id) AS member_count,
                   (SELECT COUNT(*) FROM assignments WHERE classroom_id=c.classroom_id AND status="Published") AS assignment_count
            FROM classrooms c
            JOIN classroom_members cm ON cm.classroom_id=c.classroom_id AND cm.user_id=?
            WHERE c.is_active=1
            ORDER BY c.section_code, c.name
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Get one classroom/section (with user's role) */
    public static function getById(int $classroomId, int $userId = 0): array|false {
        $stmt = db()->prepare('
            SELECT ' . self::classroomSelectFields() . ',
                   COALESCE(cm.role, NULL) AS my_role,
                   (SELECT COUNT(*) FROM classroom_members WHERE classroom_id=c.classroom_id) AS member_count,
                   (SELECT COUNT(*) FROM assignments WHERE classroom_id=c.classroom_id AND status="Published") AS assignment_count
            FROM classrooms c
            LEFT JOIN classroom_members cm ON cm.classroom_id=c.classroom_id AND cm.user_id=?
            WHERE c.classroom_id=?
        ');
        $stmt->execute([$userId, $classroomId]);
        return $stmt->fetch();
    }

    /** Get classroom by section join code */
    public static function getByCode(string $code): array|false {
        $stmt = db()->prepare('SELECT * FROM classrooms WHERE code=? AND is_active=1 LIMIT 1');
        $stmt->execute([strtoupper(trim($code))]);
        return $stmt->fetch();
    }

    /** Check if user is a member */
    public static function isMember(int $classroomId, int $userId): bool {
        $stmt = db()->prepare('SELECT 1 FROM classroom_members WHERE classroom_id=? AND user_id=?');
        $stmt->execute([$classroomId, $userId]);
        return (bool)$stmt->fetch();
    }

    /** Get user's role in classroom */
    public static function getUserRole(int $classroomId, int $userId): string {
        $stmt = db()->prepare('SELECT role FROM classroom_members WHERE classroom_id=? AND user_id=?');
        $stmt->execute([$classroomId, $userId]);
        $row = $stmt->fetch();
        return $row ? $row['role'] : '';
    }

    /** Create a section classroom, auto-add creator as Admin, and add 1st/2nd semester containers. */
    public static function create(array $data): int {
        do {
            $code = generateClassCode();
            $check = db()->prepare('SELECT 1 FROM classrooms WHERE code=?');
            $check->execute([$code]);
        } while ($check->fetch());

        $sectionCode = trim((string)($data['section_code'] ?? ''));
        if ($sectionCode === '') {
            $sectionCode = $data['name'];
        }

        $stmt = db()->prepare('
            INSERT INTO classrooms
              (name,code,description,section_code,program_code,year_level,block,color,created_by)
            VALUES (?,?,?,?,?,?,?,?,?)
        ');
        $stmt->execute([
            $data['name'],
            $code,
            $data['description'] ?? null,
            $sectionCode,
            $data['program_code'] ?? null,
            $data['year_level'] ?? null,
            $data['block'] ?? null,
            $data['color'] ?? '#2563EB',
            $data['created_by'],
        ]);
        $id = (int)db()->lastInsertId();

        db()->prepare('INSERT INTO classroom_members (classroom_id,user_id,role) VALUES (?,?,?)')
            ->execute([$id, $data['created_by'], 'Admin']);

        $activeSemester = (int)($data['active_semester'] ?? 1);
        $semStmt = db()->prepare('
            INSERT INTO classroom_semesters (classroom_id,term_order,term_name,is_current)
            VALUES (?,?,?,?)
        ');
        $semStmt->execute([$id, 1, '1st Semester', $activeSemester === 1 ? 1 : 0]);
        $semStmt->execute([$id, 2, '2nd Semester', $activeSemester === 2 ? 1 : 0]);

        return $id;
    }

    /** Update classroom/section details */
    public static function update(int $id, array $data): bool {
        $fields = []; $params = [];
        foreach (['name','description','section_code','program_code','year_level','block','color','is_active'] as $f) {
            if (isset($data[$f])) {
                if ($f === 'section_code' && trim((string)$data[$f]) === '') {
                    continue;
                }
                $fields[] = "$f=?";
                $params[] = $data[$f] === '' ? null : $data[$f];
            }
        }
        if (empty($fields)) return false;
        $params[] = $id;
        return db()->prepare('UPDATE classrooms SET '.implode(',',$fields).' WHERE classroom_id=?')->execute($params);
    }

    /** Delete (soft) */
    public static function delete(int $id): bool {
        return db()->prepare('UPDATE classrooms SET is_active=0 WHERE classroom_id=?')->execute([$id]);
    }

    /** Join a section classroom with code */
    public static function join(int $classroomId, int $userId): bool {
        try {
            db()->prepare('INSERT IGNORE INTO classroom_members (classroom_id,user_id,role) VALUES (?,?,"Member")')
                ->execute([$classroomId, $userId]);
            return true;
        } catch (Exception) { return false; }
    }

    /** Leave a classroom */
    public static function leave(int $classroomId, int $userId): bool {
        return db()->prepare('DELETE FROM classroom_members WHERE classroom_id=? AND user_id=?')
                   ->execute([$classroomId, $userId]);
    }

    /** Get all members of a classroom */
    public static function getMembers(int $classroomId): array {
        $stmt = db()->prepare('
            SELECT u.user_id, u.first_name, u.last_name, u.email, u.avatar, cm.role, cm.joined_at
            FROM classroom_members cm
            JOIN users u ON u.user_id=cm.user_id
            WHERE cm.classroom_id=?
            ORDER BY FIELD(cm.role, "Admin", "Member"), u.last_name, u.first_name
        ');
        $stmt->execute([$classroomId]);
        return $stmt->fetchAll();
    }

    /** Get semesters for a section classroom */
    public static function getSemesters(int $classroomId): array {
        $stmt = db()->prepare('
            SELECT cs.*,
                   (SELECT COUNT(*) FROM classroom_courses WHERE semester_id=cs.semester_id) AS course_count,
                   (SELECT COUNT(*) FROM groups WHERE semester_id=cs.semester_id) AS group_count,
                   (SELECT COUNT(*) FROM assignments WHERE semester_id=cs.semester_id AND status="Published") AS assignment_count
            FROM classroom_semesters cs
            WHERE cs.classroom_id=?
            ORDER BY cs.term_order
        ');
        $stmt->execute([$classroomId]);
        return $stmt->fetchAll();
    }

    /** Get one semester and confirm it belongs to the classroom */
    public static function getSemester(int $classroomId, int $semesterId): array|false {
        $stmt = db()->prepare('SELECT * FROM classroom_semesters WHERE classroom_id=? AND semester_id=? LIMIT 1');
        $stmt->execute([$classroomId, $semesterId]);
        return $stmt->fetch();
    }

    /** Get the current/default semester for a classroom */
    public static function getCurrentSemester(int $classroomId): array|false {
        $stmt = db()->prepare('
            SELECT * FROM classroom_semesters
            WHERE classroom_id=?
            ORDER BY is_current DESC, term_order DESC
            LIMIT 1
        ');
        $stmt->execute([$classroomId]);
        return $stmt->fetch();
    }

    /** Get courses/subjects for one semester */
    public static function getCoursesForSemester(int $semesterId): array {
        $stmt = db()->prepare('
            SELECT *
            FROM classroom_courses
            WHERE semester_id=?
            ORDER BY subject_code
        ');
        $stmt->execute([$semesterId]);
        return $stmt->fetchAll();
    }

    /** Add a course/subject to a semester. Returns new course_id (0 on duplicate). */
    public static function addCourse(int $semesterId, array $data): int {
        try {
            $stmt = db()->prepare('
                INSERT INTO classroom_courses (semester_id, subject_code, description, faculty)
                VALUES (?,?,?,?)
            ');
            $stmt->execute([
                $semesterId,
                $data['subject_code'],
                $data['description'],
                $data['faculty'] !== '' ? $data['faculty'] : null,
            ]);
            return (int)db()->lastInsertId();
        } catch (PDOException) {
            return 0; // duplicate subject_code in this semester
        }
    }

    /** Delete a course (cascades its schedules; nulls assignment/announcement links) */
    public static function deleteCourse(int $courseId): bool {
        return db()->prepare('DELETE FROM classroom_courses WHERE course_id=?')->execute([$courseId]);
    }

    /** Class meeting times for a semester, joined with their course info */
    public static function getSchedulesForSemester(int $semesterId): array {
        $stmt = db()->prepare('
            SELECT sch.schedule_id, sch.course_id, sch.day_of_week, sch.start_time, sch.end_time,
                   cc.subject_code, cc.description, cc.faculty
            FROM course_schedules sch
            JOIN classroom_courses cc ON cc.course_id=sch.course_id
            WHERE cc.semester_id=?
            ORDER BY sch.start_time
        ');
        $stmt->execute([$semesterId]);
        return $stmt->fetchAll();
    }

    /** Add a meeting time to a course */
    public static function addSchedule(int $courseId, string $day, string $start, ?string $end): int {
        $stmt = db()->prepare('
            INSERT INTO course_schedules (course_id, day_of_week, start_time, end_time)
            VALUES (?,?,?,?)
        ');
        $stmt->execute([$courseId, $day, $start, $end]);
        return (int)db()->lastInsertId();
    }

    /** Delete a meeting time */
    public static function deleteSchedule(int $scheduleId): bool {
        return db()->prepare('DELETE FROM course_schedules WHERE schedule_id=?')->execute([$scheduleId]);
    }

    /** Verify a schedule row belongs to a classroom */
    public static function scheduleBelongsToClassroom(int $scheduleId, int $classroomId): bool {
        $stmt = db()->prepare('
            SELECT 1
            FROM course_schedules sch
            JOIN classroom_courses cc ON cc.course_id=sch.course_id
            JOIN classroom_semesters cs ON cs.semester_id=cc.semester_id
            WHERE sch.schedule_id=? AND cs.classroom_id=?
        ');
        $stmt->execute([$scheduleId, $classroomId]);
        return (bool)$stmt->fetch();
    }

    /** Verify a course belongs to a classroom and optionally to a semester */
    public static function courseBelongsToClassroom(int $courseId, int $classroomId, int $semesterId = 0): bool {
        $sql = '
            SELECT 1
            FROM classroom_courses cc
            JOIN classroom_semesters cs ON cs.semester_id=cc.semester_id
            WHERE cc.course_id=? AND cs.classroom_id=?
        ';
        $params = [$courseId, $classroomId];
        if ($semesterId > 0) {
            $sql .= ' AND cc.semester_id=?';
            $params[] = $semesterId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    /** Promote/demote member */
    public static function setRole(int $classroomId, int $userId, string $role): bool {
        return db()->prepare('UPDATE classroom_members SET role=? WHERE classroom_id=? AND user_id=?')
                   ->execute([$role, $classroomId, $userId]);
    }

    /** Regenerate join code */
    public static function regenerateCode(int $classroomId): string {
        do {
            $code = generateClassCode();
            $check = db()->prepare('SELECT 1 FROM classrooms WHERE code=?');
            $check->execute([$code]);
        } while ($check->fetch());
        db()->prepare('UPDATE classrooms SET code=? WHERE classroom_id=?')->execute([$code, $classroomId]);
        return $code;
    }

    /** Kick a member */
    public static function removeMember(int $classroomId, int $userId): bool {
        return db()->prepare('DELETE FROM classroom_members WHERE classroom_id=? AND user_id=?')
                   ->execute([$classroomId, $userId]);
    }
}
