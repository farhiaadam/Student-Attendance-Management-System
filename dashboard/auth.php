<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /Student-Attendance-Management-System/login.php');
    exit;
}
if (time() - ($_SESSION['last_activity'] ?? 0) > 300) { // 5 minutes
    session_unset();
    session_destroy();
    header('Location: /Student-Attendance-Management-System/login.php?expired=1');
    exit;
}
$_SESSION['last_activity'] = time();