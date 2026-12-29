<?php
// Database connection, session settings and helper functions (used by the whole project)

// Session timeout: 300 seconds (5 minutes) without activity
$timeout = 300;

// Secret key used to encrypt the "Remember me" cookie
$secret = '126f348941fde36f169623daae32b878c953f6a946e06a1f';

// Set secure session cookie options, then start the session
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
session_start();

// Send responses as JSON by default
header('Content-Type: application/json');

// Send a JSON response to the browser and stop the script
function respond($status, $message = '', $data = null, $code = 200) {
    http_response_code($code);
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data]);
    exit;
}

// Turn any uncaught error into a friendly JSON message
set_exception_handler(function ($e) {
    $errors = [1062 => 'This record already exists', 1451 => 'Record is used by other data, delete that first'];
    // KU MEEL GAAR: tus error-ka dhabta ah / TEMPORARY: show the real error
    respond(false, $errors[$e->getCode()] ?? $e->getMessage());
});

// Connect to the MySQL database and use UTF-8
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli('localhost', 'root', 'salwa2005', 'university_attendance');
$conn->set_charset('utf8mb4');

// Read one POST value and escape it to prevent SQL injection
function clean($conn, $key) {
    return $conn->real_escape_string(trim($_POST[$key] ?? ''));
}

// Run a query and return all rows as an array
function rows($conn, $sql) {
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

// Allow only logged-in, active users and end expired sessions
function requireLogin($conn) {
    global $timeout;

    // Stop if the user is not logged in
    if (!isset($_SESSION['user_id'])) respond(false, 'Please login', null, 401);

    // Destroy the session if it has expired
    if (time() - $_SESSION['last_activity'] > $timeout) {
        session_unset();
        session_destroy();
        respond(false, 'Session expired', null, 401);
    }

    // Get the user from the database and check that the account is active
    $id = (int) $_SESSION['user_id'];
    $user = rows($conn, "SELECT id, first_name, username, user_type, picture, status FROM users WHERE id = $id");
    if (!$user || $user[0]['status'] !== 'active') respond(false, 'Account not active', null, 401);

    return $user[0];
}