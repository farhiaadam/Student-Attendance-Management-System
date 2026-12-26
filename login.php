<?php
if (session_status() === PHP_SESSION_NONE) session_start();
ob_start(); // hide messages from connection.php / qari fariimaha
require_once __DIR__ . "/includes/connection.php";
ob_end_clean();

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }

$error = "";
$username = $_COOKIE["remember_me"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
        $error = "Please try again.";
    } else {
        $user = mysqli_execute_query($conn, "SELECT * FROM users WHERE username = ?", [$username])->fetch_assoc();

        if ($user && $user["user_status"] === "active" && password_verify($password, $user["password"])) {
            session_regenerate_id(true);
            $_SESSION["user_id"]   = $user["user_id"];
            $_SESSION["username"]  = $user["username"];
            $_SESSION["user_type"] = $user["user_type"];
            $_SESSION["last_activity"] = time();

            $expires = isset($_POST["remember"]) ? time() + 60*60*24*30 : time() - 3600;
            setcookie("remember_me", $username, $expires, "/", "", false, true);

            $home = ["teacher" => "dashboard/teacher/index.php",
                     "student" => "dashboard/student/index.php"];
            header("Location: " . ($home[$user["user_type"]] ?? "dashboard/index.php"));
            exit;
        }
        $error = "Wrong username or password.";
    }
}
$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
  body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
         background: linear-gradient(135deg, #ff6f9f, #7c5cff); }
  .box { width: 100%; max-width: 380px; background: #fff; padding: 35px; border-radius: 18px;
         box-shadow: 0 15px 40px rgba(0,0,0,.2); }
  h2 { text-align: center; color: #333; }
  .sub { text-align: center; color: #777; margin: 5px 0 20px; }
  input[type=text], input[type=password] { width: 100%; padding: 13px; margin-bottom: 14px;
         border: 1px solid #ddd; border-radius: 10px; font-size: 15px; }
  input:focus { outline: 2px solid #7c5cff; }
  label { color: #555; font-size: 14px; }
  button { width: 100%; padding: 13px; margin: 18px 0; border: 0; border-radius: 10px; color: #fff;
         font-size: 16px; cursor: pointer; background: linear-gradient(90deg, #ff6f9f, #7c5cff); }
  .error { background: #fde8e8; color: #b91c1c; padding: 10px; border-radius: 8px; margin-bottom: 14px; }
  .links { text-align: center; font-size: 14px; }
  a { color: #7c5cff; text-decoration: none; }
</style>
</head>
<body>
  <div class="box">
    <h2>Welcome Back</h2>
    <p class="sub">Student Attendance System</p>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
      <input type="text" name="username" placeholder="Username" required value="<?= e($username) ?>">
      <input type="password" name="password" placeholder="Password" required>
      <label><input type="checkbox" name="remember" <?= isset($_COOKIE["remember_me"]) ? "checked" : "" ?>> Remember me</label>
      <button type="submit">Login</button>
    </form>
    <p class="links"><a href="register.php">Sign up</a> | <a href="forgot_password.php">Forgot password?</a> | <a href="index.php">Home</a></p>
  </div>
</body>
</html>