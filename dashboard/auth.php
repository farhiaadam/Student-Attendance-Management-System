<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/connection.php';

// Admin authentication
if (
    empty($_SESSION['user_id']) ||
    ($_SESSION['user_type'] ?? '') !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

// Session timeout: 5 minutes
if (time() - ($_SESSION['last_activity'] ?? time()) > 300) {
    session_unset();
    session_destroy();

    header('Location: ../login.php?expired=1');
    exit;
}

$_SESSION['last_activity'] = time();