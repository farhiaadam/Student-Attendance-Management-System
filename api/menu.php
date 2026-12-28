<?php
// Menu-ga dashboard-ka: qof walba wuxuu arkaa waxa role-kiisu ogol yahay / Menu by role
require 'common.php';
/** @var string $role */

$menus = [
    'admin'   => ['users', 'faculties', 'departments', 'students', 'lecturers', 'courses',
                  'classes', 'enrollments', 'attendance_sessions', 'attendance', 'reports', 'about_page', 'contact_page', 'pages', 'messages'],
    'teacher' => ['my_classes', 'profile'],
    'student' => ['my_courses', 'my_attendance', 'teachers', 'profile'],
];
reply(true, '', $menus[$role] ?? []);
