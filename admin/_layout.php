```php
<?php

// Start session and authentication
require_once __DIR__ . '/../dashboard/auth.php';

// Database connection
require_once __DIR__ . '/../includes/connection.php';

// Admin only
if (
    empty($_SESSION['user_id']) ||
    ($_SESSION['user_type'] ?? '') !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

// Session timeout
if (time() - ($_SESSION['last_activity'] ?? time()) > 300) {
    session_unset();
    session_destroy();

    header('Location: ../login.php?expired=1');
    exit;
}

$_SESSION['last_activity'] = time();

// Admin information
$user = mysqli_execute_query(
    $conn,
    "SELECT first_name, username FROM users WHERE user_id = ?",
    [$_SESSION['user_id']]
)->fetch_assoc();

$adminName = $user['first_name'] ?? $_SESSION['username'];

// Escape output
function e($text) {
    return htmlspecialchars(
        (string)$text,
        ENT_QUOTES,
        'UTF-8'
    );
}

// CSRF token
function token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf_token" value="' .
        e($_SESSION['csrf_token']) . '">';
}

// Start page
function page_top($title = 'Admin Dashboard') {
    global $adminName;
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport"
              content="width=device-width, initial-scale=1.0">

        <title><?= e($title) ?> - Admin</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
              rel="stylesheet">

        <link rel="stylesheet"
              href="../assets/css/admin.css">
    </head>

    <body>

    <div class="main-wrapper">

        <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

        <div class="content">

            <div class="welcome-box">
                <h2><?= e($title) ?></h2>
                <p>Welcome, <?= e($adminName) ?> 👋</p>
            </div>

    <?php
}

// End page
function page_bottom() {
    ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    </body>
    </html>

    <?php
}
?>
```