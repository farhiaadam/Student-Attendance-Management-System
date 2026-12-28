<?php
require 'common.php';
$person['user_type'] = ['admin', 'teacher', 'student'];

// Haddii user_type la beddelo / When the user type changes
$id = (int) ($_POST['id'] ?? 0);
if ($role === 'admin' && ($_POST['action'] ?? '') === 'save' && $id) {
    $old = select('SELECT user_type FROM users WHERE id=?', [$id]);
    $new = $_POST['user_type'] ?? '';
    if ($old && in_array($new, $person['user_type']) && $old[0]['user_type'] !== $new) {
        $used = select('SELECT s.id FROM students s LEFT JOIN enrollments e ON e.student_id = s.id
                LEFT JOIN attendance a ON a.student_id = s.id WHERE s.user_id=? AND (e.id IS NOT NULL OR a.id IS NOT NULL)
            UNION SELECT l.id FROM lecturers l JOIN classes c ON c.lecturer_id = l.id WHERE l.user_id=?', [$id, $id]);
        if ($used) reply(false, 'This person has classes or attendance. Remove them first', null, 422);
        run('DELETE FROM students WHERE user_id=?', [$id]);
        run('DELETE FROM lecturers WHERE user_id=?', [$id]);
    }
}
crud('users', $person, ['admin'], ['admin']);

