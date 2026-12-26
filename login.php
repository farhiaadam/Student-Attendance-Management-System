<?php
session_start();
require_once __DIR__ . "/includes/connection.php";

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }

$error = isset($_GET["expired"]) ? "Session expired. Please log in again." : "";
$username = $_COOKIE["remember_me"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $user = mysqli_execute_query($conn, "SELECT * FROM users WHERE username = ?", [$username])->fetch_assoc();

    if ($user && $user["user_status"] === "active" && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"]   = $user["user_id"];
        $_SESSION["username"]  = $user["username"];
        $_SESSION["user_type"] = $user["user_type"];
        $_SESSION["last_activity"] = time();

        // Remember me: username only / username oo keliya
        $expires = isset($_POST["remember"]) ? time() + 60*60*24*30 : time() - 3600;
        setcookie("remember_me", $username, $expires, "/");

        $home = ["admin" => "dashboard/index.php",
                 "teacher" => "dashboard/teacher/index.php",
                 "student" => "dashboard/student/index.php"];
        header("Location: " . $home[$user["user_type"]]);
        exit;
    }
    $error = "Wrong username or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="card">
        <h2>Login</h2>
        <p style="color:#b91c1c"><?= e($error) ?></p>
        <form method="post">
            <p><input name="username" placeholder="Username" required value="<?= e($username) ?>"></p>
            <p><input type="password" name="password" placeholder="Password" required></p>
            <p><label><input type="checkbox" name="remember" <?= isset($_COOKIE["remember_me"]) ? "checked" : "" ?>> Remember me</label></p>
            <p><button>Login</button></p>
        </form>
        <p><a href="register.php">Sign up</a> | <a href="forgot_password.php">Forgot password?</a></p>
        <p><a href="index.php">Home</a></p>
    </main>
</body>
</html>