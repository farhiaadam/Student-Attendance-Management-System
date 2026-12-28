<?php
// Liisaska drop-down-ka / Drop-down lists
function options($name) {
    $person = "CONCAT(u.first_name,' ',u.last_name)";
    $sql = [
        'faculties'   => 'SELECT id, name AS label FROM faculties',
        'departments' => 'SELECT id, name AS label FROM departments',
        'courses'     => 'SELECT id, name AS label FROM courses',
        'students'    => "SELECT s.id, $person AS label FROM students s JOIN users u ON u.id = s.user_id",
        'lecturers'   => "SELECT l.id, $person AS label FROM lecturers l JOIN users u ON u.id = l.user_id",
        'people'      => "SELECT u.id, $person AS label FROM users u",
        'classes'     => "SELECT c.id, CONCAT(c.name,' - ',co.name) AS label FROM classes c JOIN courses co ON co.id = c.course_id",
        'sessions'    => "SELECT s.id, CONCAT(s.session_date,' - ',c.name,' - ',co.name) AS label FROM attendance_sessions s JOIN classes c ON c.id = s.class_id JOIN courses co ON co.id = c.course_id",
    ];
    return select($sql[$name]);
}

// CRUD admin: '@list' wuxuu noqonayaa drop-down
function manage($table, $fields) {
    $options = [];
    foreach ($fields as $name => $type) {
        if (is_string($type) && $type[0] === '@') $options[$name] = options(substr($type, 1));
    }
    crud($table, $fields, ['admin'], ['admin'], [], $options);
}
