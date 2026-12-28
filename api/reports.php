<?php
// Warbixinta xaadirinta / Attendance report
require 'common.php';
if ($role !== 'admin') reply(false, 'Access denied', null, 403);

$rows = select("SELECT s.id, CONCAT(u.first_name,' ',u.last_name) AS student, co.name AS course,
    SUM(a.status='Present') AS present, SUM(a.status='Absent') AS absent, SUM(a.status='Late') AS late,
    CONCAT(ROUND(100 * SUM(a.status<>'Absent') / COUNT(*)), '%') AS attended
    FROM attendance a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id
    JOIN attendance_sessions x ON x.id = a.session_id JOIN classes c ON c.id = x.class_id
    JOIN courses co ON co.id = c.course_id GROUP BY s.id, student, co.id, co.name ORDER BY student");
$fields = array_fill_keys(['student', 'course', 'present', 'absent', 'late', 'attended'], 'text');
reply(true, '', ['fields' => $fields, 'rows' => $rows, 'options' => (object) [], 'canEdit' => false]);
