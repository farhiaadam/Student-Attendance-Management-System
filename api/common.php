<?php
// Function-nada CRUD-ka la wadaago / Shared CRUD functions
require '../config/config.php';

$user = requireLogin($conn);
$_SESSION['last_activity'] = time();   // shaqo kasta waqtiga dib ayay u bilaabaysaa
$uid  = (int) $user['id'];
$role = $user['user_type'];

// Qof walba oo student/teacher ah wuxuu helaa profile / Keep profiles in step with users
if ($role === 'admin') {
    $conn->query("INSERT IGNORE INTO students (user_id) SELECT id FROM users WHERE user_type='student'");
    $conn->query("INSERT IGNORE INTO lecturers (user_id) SELECT id FROM users WHERE user_type='teacher'");
}

function reply($status, $message = '', $data = null, $code = 200) {
    respond($status, $message, $data, $code);
}

// Prepared statement
function run($sql, $params = []) {
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt;
}

function select($sql, $params = []) {
    return run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Foomka dadka / Person form
$person = [
    'first_name' => 'text', 'last_name' => 'text', 'sex' => ['Male', 'Female'],
    'username' => 'text', 'password' => 'password', 'phone' => 'tel',
    'email' => 'email', 'status' => ['active', 'not active'], 'picture' => 'file',
];

// Kaydi sawirka (JPG/PNG, max 2MB). Haddii aan la dooran: '' / Save the uploaded picture
function savePicture() {
    $file = $_FILES['picture'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) reply(false, 'Upload failed', null, 422);
    $info = getimagesize($file['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!$info || !isset($types[$info['mime']]) || $file['size'] > 2000000) reply(false, 'Use a JPG or PNG under 2MB', null, 422);
    $name = uniqid('u', true) . '.' . $types[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) reply(false, 'Upload failed', null, 422);
    return $name;
}

// SELECT, INSERT, UPDATE, DELETE
function crud($table, $fields, $view, $edit, $where = [], $options = []) {
    global $role, $uid;
    if (!in_array($role, $view)) reply(false, 'Access denied', null, 403);
    $canEdit = in_array($role, $edit);
    $action = $_POST['action'] ?? '';
    $filter = '';
    foreach ($where as $col => $v) $filter .= " AND $col=?";
    $own = array_values($where);

    if ($action === 'list') {
        $cols = implode(',', array_diff(array_keys($fields), ['password']));
        $data = select("SELECT id,$cols FROM $table WHERE 1=1 $filter ORDER BY id DESC", $own);
        reply(true, '', ['fields' => $fields, 'rows' => $data,
            'options' => (object) $options, 'canEdit' => $canEdit]);
    }

    if (!$canEdit) reply(false, 'Access denied', null, 403);
    $id = (int) ($_POST['id'] ?? 0);
    if ($id && !select("SELECT id FROM $table WHERE id=? $filter", array_merge([$id], $own)))
        reply(false, 'Record not found', null, 404);

    if ($action === 'delete') {
        if ($table === 'users' && $id === $uid) reply(false, 'You cannot delete yourself', null, 422);
        run("DELETE FROM $table WHERE id=?", [$id]);
        reply(true, 'Deleted');
    }
    if ($action !== 'save') reply(false, 'Unknown action', null, 400);

    $set = [];
    $params = [];
    foreach ($fields as $name => $type) {
        if ($type === 'file') {   // sawirka waa ikhtiyaari / picture is optional
            $picture = savePicture();
            if ($picture !== '') { $set[] = "$name=?"; $params[] = $picture; }
            continue;
        }
        $value = trim($_POST[$name] ?? '');
        if ($name === 'password' && $value === '' && $id) continue;
        if ($value === '') reply(false, "$name is required", null, 422);
        if (is_array($type) && !in_array($value, $type)) reply(false, "Invalid $name", null, 422);
        if ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) reply(false, 'Invalid email', null, 422);
        if ($type === 'tel' && !preg_match('/^\+?[0-9]{7,15}$/', $value)) reply(false, 'Invalid phone', null, 422);
        if ($type === 'password' && strlen($value) < 6) reply(false, 'Password: 6+ characters', null, 422);
        $set[] = $type === 'password' ? "$name=PASSWORD(?)" : "$name=?";
        $params[] = $value;
    }
    if (!$id) foreach ($where as $col => $v) { $set[] = "$col=?"; $params[] = $v; }
    $set = implode(', ', $set);

    if ($id) {
        run("UPDATE $table SET $set WHERE id=?", array_merge($params, [$id]));
        reply(true, 'Updated');
    }
    run("INSERT INTO $table SET $set", $params);
    reply(true, 'Inserted');
}