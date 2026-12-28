<?php
// Maamulka ardayda iyo macallimiinta: users + profile hal meel / Students and lecturers in one place
require_once 'common.php';

function people($table, $type) {
    global $role, $conn, $person;
    if ($role !== 'admin') reply(false, 'Access denied', null, 403);

    $fields = $person;
    $fields['department_id'] = '@departments';
    if ($table === 'students') $fields['semester'] = ['1','2','3','4','5','6','7','8'];
    $userCols = array_keys($person);
    $extra = array_values(array_diff(array_keys($fields), $userCols));

    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'list') {
        $cols = [];
        foreach ($userCols as $c) if ($c !== 'password') $cols[] = "u.$c";
        foreach ($extra as $c) $cols[] = "p.$c";
        $data = select("SELECT p.id, " . implode(',', $cols) . " FROM $table p JOIN users u ON u.id = p.user_id ORDER BY p.id DESC");
        $departments = select("SELECT d.id, CONCAT(d.name,' (',f.name,')') AS label FROM departments d JOIN faculties f ON f.id = d.faculty_id");
        reply(true, '', ['fields' => $fields, 'rows' => $data,
            'options' => ['department_id' => $departments], 'canEdit' => true]);
    }

    $userId = 0;
    if ($id) {
        $found = select("SELECT user_id FROM $table WHERE id=?", [$id]);
        if (!$found) reply(false, 'Record not found', null, 404);
        $userId = $found[0]['user_id'];
    }

    if ($action === 'delete') {
        if (!$id) reply(false, 'Record not found', null, 404);
        run("DELETE FROM users WHERE id=?", [$userId]);   // profile-ka wuu raacayaa / cascade
        reply(true, 'Deleted');
    }
    if ($action !== 'save') reply(false, 'Unknown action', null, 400);

    // Hubinta / Validation
    $v = [];
    foreach ($fields as $name => $t) {
        if ($t === 'file') continue;
        $value = trim($_POST[$name] ?? '');
        if ($name === 'password' && $value === '' && $id) continue;
        if ($value === '') reply(false, "$name is required", null, 422);
        if (is_array($t) && !in_array($value, $t)) reply(false, "Invalid $name", null, 422);
        if ($t === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) reply(false, 'Invalid email', null, 422);
        if ($t === 'tel' && !preg_match('/^\+?[0-9]{7,15}$/', $value)) reply(false, 'Invalid phone', null, 422);
        if ($t === 'password' && strlen($value) < 6) reply(false, 'Password: 6+ characters', null, 422);
        $v[$name] = $value;
    }

    $picture = savePicture();
    if ($picture !== '') $v['picture'] = $picture;

    $set = [];
    $params = [];
    foreach ($userCols as $c) {
        if (!isset($v[$c])) continue;
        $set[] = $c === 'password' ? "$c=PASSWORD(?)" : "$c=?";
        $params[] = $v[$c];
    }
    $profile = implode(', ', array_map(fn($c) => "$c=?", $extra));
    $values = array_map(fn($c) => $v[$c], $extra);

    $conn->begin_transaction();
    if ($id) {
        run("UPDATE users SET " . implode(', ', $set) . " WHERE id=?", array_merge($params, [$userId]));
        run("UPDATE $table SET $profile WHERE id=?", array_merge($values, [$id]));
    } else {
        $set[] = 'user_type=?';
        $params[] = $type;
        run("INSERT INTO users SET " . implode(', ', $set), $params);
        $userId = $conn->insert_id;
        run("INSERT INTO $table SET user_id=?, $profile", array_merge([$userId], $values));
    }
    $conn->commit();
    reply(true, $id ? 'Updated' : 'Inserted');
}
