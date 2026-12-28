<?php
// Xogta macallinka iyo ardayga / Teacher and student data (authorization by role)
require 'common.php';
/** @var string $role */
/** @var int $uid */

function allow($needed) {
    global $role;
    if ($role !== $needed) reply(false, 'Access denied', null, 403);
}

// Kaalay ardayga login-ka ah / The logged-in student
function student() {
    global $uid;
    allow('student');
    $me = select("SELECT s.id, s.semester, s.department_id, d.name AS department, f.name AS faculty FROM students s
        LEFT JOIN departments d ON d.id = s.department_id LEFT JOIN faculties f ON f.id = d.faculty_id
        WHERE s.user_id = ?", [$uid]);
    if (!$me) reply(false, 'Student record not found. Contact the admin');
    return $me[0];
}

// Fasalka waa inuu macallinkan leeyahay / The class must belong to this teacher
function myClass($class) {
    global $uid;
    allow('teacher');
    $found = select("SELECT c.id, c.name, co.name AS course FROM classes c JOIN courses co ON co.id = c.course_id
        JOIN lecturers l ON l.id = c.lecturer_id WHERE c.id = ? AND l.user_id = ?", [$class, $uid]);
    if (!$found) reply(false, 'Class not found', null, 404);
    return $found[0];
}

function classStudents($class) {
    return select("SELECT s.id, CONCAT(u.first_name,' ',u.last_name) AS name, u.picture, a.status FROM enrollments e
        JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id
        LEFT JOIN attendance_sessions x ON x.class_id = e.class_id AND x.session_date = CURDATE()
        LEFT JOIN attendance a ON a.session_id = x.id AND a.student_id = s.id
        WHERE e.class_id = ? ORDER BY u.first_name", [$class]);
}

// Koorsooyinka ardaygu arki karo / Courses this student may see
function studentCourses($me) {
    return select("SELECT co.id, co.name AS course, co.semester, d.name AS department, f.name AS faculty,
        (SELECT COUNT(*) FROM enrollments e JOIN classes c ON c.id = e.class_id WHERE c.course_id = co.id AND e.student_id = ?) AS enrolled
        FROM courses co JOIN departments d ON d.id = co.department_id JOIN faculties f ON f.id = d.faculty_id
        WHERE (co.department_id = ? AND co.semester = ?)
           OR co.id IN (SELECT c.course_id FROM classes c JOIN enrollments x ON x.class_id = c.id WHERE x.student_id = ?)
        ORDER BY co.semester, co.name", [$me['id'], $me['department_id'], $me['semester'], $me['id']]);
}

switch ($_POST['action'] ?? '') {
    case 'profile':
        $data = select("SELECT first_name, last_name, sex, username, phone, email, user_type FROM users WHERE id = ?", [$uid])[0];
        if ($role === 'student') {
            $me = student();
            $data += ['faculty' => $me['faculty'], 'department' => $me['department'], 'semester' => $me['semester']];
        }
        reply(true, '', $data);

    case 'courses':
        $me = student();
        reply(true, '', ['semester' => $me['semester'], 'department' => $me['department'], 'courses' => studentCourses($me)]);

    case 'course':
        $me = student();
        $id = (int) ($_POST['id'] ?? 0);
        $course = null;
        foreach (studentCourses($me) as $c) if ((int) $c['id'] === $id) $course = $c;
        if (!$course) reply(false, 'Course not found', null, 404);
        $classes = select("SELECT c.name, CONCAT(u.first_name,' ',u.last_name) AS lecturer, u.phone, u.email, u.picture,
            (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = c.id AND e.student_id = ?) AS mine
            FROM classes c JOIN lecturers l ON l.id = c.lecturer_id JOIN users u ON u.id = l.user_id
            WHERE c.course_id = ? ORDER BY c.name", [$me['id'], $id]);
        $records = select("SELECT se.session_date, se.topic, a.status FROM attendance a
            JOIN attendance_sessions se ON se.id = a.session_id JOIN classes c ON c.id = se.class_id
            WHERE c.course_id = ? AND a.student_id = ? ORDER BY se.session_date DESC", [$id, $me['id']]);
        reply(true, '', ['course' => $course, 'classes' => $classes, 'records' => $records]);

    case 'attendance':
        $me = student();
        reply(true, '', select("SELECT se.session_date, co.name AS course, se.topic, a.status FROM attendance a
            JOIN attendance_sessions se ON se.id = a.session_id JOIN classes c ON c.id = se.class_id
            JOIN courses co ON co.id = c.course_id WHERE a.student_id = ? ORDER BY se.session_date DESC", [$me['id']]));

    case 'teachers':
        allow('student');
        reply(true, '', select("SELECT CONCAT(first_name,' ',last_name) AS name, phone, picture FROM users
            WHERE user_type = 'teacher' AND status = 'active' ORDER BY first_name"));

    case 'classes':
        allow('teacher');
        reply(true, '', select("SELECT c.id, c.name, co.name AS course, co.semester, COUNT(e.id) AS total
            FROM classes c JOIN courses co ON co.id = c.course_id JOIN lecturers l ON l.id = c.lecturer_id
            LEFT JOIN enrollments e ON e.class_id = c.id WHERE l.user_id = ?
            GROUP BY c.id, c.name, co.name, co.semester", [$uid]));

    case 'students':
        $class = (int) ($_POST['class'] ?? 0);
        reply(true, '', ['class' => myClass($class), 'students' => classStudents($class)]);

    case 'take':
        $class = (int) ($_POST['class'] ?? 0);
        myClass($class);
        $students = classStudents($class);
        if (!$students) reply(false, 'No students in this class');
        $topic = trim($_POST['topic'] ?? '') ?: 'Lecture';
        $present = (array) ($_POST['present'] ?? []);
        $conn->begin_transaction();
        run("INSERT INTO attendance_sessions (class_id, session_date, topic) VALUES (?, CURDATE(), ?)
            ON DUPLICATE KEY UPDATE topic = VALUES(topic), id = LAST_INSERT_ID(id)", [$class, $topic]);
        $session = $conn->insert_id;
        foreach ($students as $s) {
            $status = in_array($s['id'], $present) ? 'Present' : 'Absent';
            run("INSERT INTO attendance (session_id, student_id, status) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status)", [$session, $s['id'], $status]);
        }
        $conn->commit();
        reply(true, 'Attendance saved');

    default:
        reply(false, 'Unknown action', null, 400);
}
