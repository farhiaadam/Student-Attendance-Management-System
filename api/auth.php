<?php
// Authentication API: login, register, forgot password, logout, session check
require '../config/config.php';

// Check that the new password is long enough
function checkPassword() {
    if (strlen($_POST['password'] ?? '') < 6) respond(false, 'Password must be at least 6 characters');
}

// LOGIN: hubi username iyo password, kadib samee session
function login($conn) {
    $username = clean($conn, 'username');
    $password = clean($conn, 'password');
    if ($username == '' || $password == '') respond(false, 'All fields are required');

    $user = rows($conn, "SELECT id, status FROM users WHERE username = '$username' AND password = PASSWORD('$password')");
    if (!$user) respond(false, 'Invalid username or password');
    if ($user[0]['status'] !== 'active') respond(false, 'Your account is not active. Contact the admin');

    // ID cusub oo session ah (amni)
    session_regenerate_id(true); // new session id after login
    $_SESSION['user_id'] = $user[0]['id'];
    $_SESSION['last_activity'] = time();
    $conn->query("UPDATE users SET last_login = NOW(), last_activity = NOW() WHERE id = {$user[0]['id']}");

    // Remember me: username iyo password oo la qariyey, 30 maalmood / encrypted, 30 days
    $value = '';
    if (isset($_POST['remember'])) {
        global $secret;
        $iv = random_bytes(16);
        $data = json_encode([$_POST['username'], $_POST['password']]);
        $value = base64_encode($iv . openssl_encrypt($data, 'aes-256-cbc', $secret, OPENSSL_RAW_DATA, $iv));
    }
    setcookie('remember_login', $value, ['expires' => $value ? time() + 86400 * 30 : time() - 3600,
        'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
    setcookie('remember_user', '', time() - 3600, '/');   // cookie-gii hore tirtir
    respond(true, 'Welcome');
}

// REGISTER: hubi foomka (validation), sawirka geli, kadib INSERT
function register($conn) {
    $v = [];
    foreach (['first_name', 'last_name', 'sex', 'username', 'password', 'phone', 'email', 'user_type'] as $f) {
        $v[$f] = clean($conn, $f);
        if ($v[$f] == '') respond(false, 'All fields are required');
    }
    // Waaxda (arday + macallin) iyo semester (arday) / Department and semester
    $department = (int) ($_POST['department_id'] ?? 0);
    if (!rows($conn, "SELECT id FROM departments WHERE id = $department")) respond(false, 'Choose a department');
    $semester = (int) ($_POST['semester'] ?? 0);
    if (($_POST['user_type'] ?? '') === 'student' && ($semester < 1 || $semester > 8)) respond(false, 'Choose a semester');
    checkPassword();
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) respond(false, 'Invalid email');
    if (!preg_match('/^[0-9+]{7,15}$/', $_POST['phone'])) respond(false, 'Invalid phone number');
    if (!in_array($v['sex'], ['Male', 'Female'])) respond(false, 'Invalid sex');
    if (!in_array($v['user_type'], ['teacher', 'student'])) respond(false, 'Invalid user type');

    // Upload the profile picture (jpg or png, max 2MB)
    // Sawirka: JPG/PNG oo ka yar 2MB
    $file = $_FILES['picture'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) respond(false, 'Profile picture is required');
    $info = getimagesize($file['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!$info || !isset($types[$info['mime']]) || $file['size'] > 2000000) respond(false, 'Use a JPG or PNG under 2MB');
    $picture = uniqid('u', true) . '.' . $types[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], "../uploads/$picture")) respond(false, 'Upload failed');

    $conn->begin_transaction();
    // New accounts stay "not active" until the admin activates them
    $conn->query("INSERT INTO users (first_name,last_name,sex,username,password,phone,email,picture,user_type,status)
        VALUES ('{$v['first_name']}','{$v['last_name']}','{$v['sex']}','{$v['username']}',PASSWORD('{$v['password']}'),
        '{$v['phone']}','{$v['email']}','$picture','{$v['user_type']}','not active')");
    $id = $conn->insert_id;
    if ($v['user_type'] === 'student') {
        $conn->query("INSERT INTO students (user_id, department_id, semester) VALUES ($id, $department, $semester)");
    } else {
        $conn->query("INSERT INTO lecturers (user_id, department_id) VALUES ($id, $department)");
    }
    $conn->commit();
    respond(true, 'Account created. Wait for the admin to activate it');
}

// Simple reset for a class project: the username, email and phone must all match
// FORGOT: username, email iyo phone waa inay is waafaqaan
function forgot($conn) {
    checkPassword();
    $u = clean($conn, 'username');
    $e = clean($conn, 'email');
    $p = clean($conn, 'phone');
    $pass = clean($conn, 'password');
    $user = rows($conn, "SELECT id FROM users WHERE username='$u' AND email='$e' AND phone='$p' AND user_type<>'admin'");
    if (!$user) respond(false, 'Details do not match');
    $conn->query("UPDATE users SET password = PASSWORD('$pass') WHERE id = {$user[0]['id']}");
    respond(true, 'Password changed. You can login now');
}

// LOGOUT: tirtir session-ka iyo cookie-giisa
function logout() {
    session_unset();
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/'); // remove the session cookie
    respond(true, 'Logged out');
}

// action-ka AJAX soo diro ayaa doorta function-ka
switch ($_POST['action'] ?? '') {
    case 'remembered':   // soo celi xogta la xasuustay / give back the remembered login
        $raw = base64_decode($_COOKIE['remember_login'] ?? '');
        $plain = strlen($raw) > 16 ? openssl_decrypt(substr($raw, 16), 'aes-256-cbc', $secret, OPENSSL_RAW_DATA, substr($raw, 0, 16)) : false;
        respond(true, '', $plain ? json_decode($plain) : null);
    case 'departments': respond(true, '', rows($conn, "SELECT d.id, d.name, f.name AS faculty FROM departments d
                            JOIN faculties f ON f.id = d.faculty_id ORDER BY f.name, d.name"));
    case 'login':    login($conn);
    case 'register': register($conn);
    case 'forgot':   forgot($conn);
    case 'logout':   logout();
    case 'me':       respond(true, '', requireLogin($conn)); // does not extend the session
    default:         respond(false, 'Unknown action');
}