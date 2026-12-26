<?php
ob_start(); // hide messages from connection.php / qari fariimaha
require_once __DIR__ . "/includes/connection.php";
ob_end_clean();

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }

$message = "";
$d = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach (["first_name","last_name","sex","username","phone","email","user_type"] as $f) {
        $d[$f] = trim($_POST[$f] ?? "");
    }
    $password = $_POST["password"] ?? "";
    $file = $_FILES["picture"] ?? null;
    $ext = strtolower(pathinfo($file["name"] ?? "", PATHINFO_EXTENSION));

    if (in_array("", $d)) {
        $message = "Fill in all fields.";
    } elseif (!in_array($d["sex"], ["male","female"]) || !in_array($d["user_type"], ["student","teacher"])) {
        $message = "Invalid choice.";
    } elseif (!filter_var($d["email"], FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email.";
    } elseif (!preg_match('/^[0-9+ ]{7,20}$/', $d["phone"])) {
        $message = "Invalid phone.";
    } elseif (strlen($password) < 6) {
        $message = "Password needs 6+ characters.";
    } elseif (!$file || $file["error"] !== 0 || !in_array($ext, ["jpg","jpeg","png"]) || !getimagesize($file["tmp_name"])) {
        $message = "Choose a JPG or PNG picture.";
    } else {
        $picture = uniqid() . "." . $ext;
        $folder = __DIR__ . "/assets/uploads/";
        if (!is_dir($folder)) mkdir($folder, 0755, true);
        try {
            mysqli_execute_query($conn,
                "INSERT INTO users (first_name,last_name,sex,username,phone,email,user_type,password,profile_picture,user_status)
                 VALUES (?,?,?,?,?,?,?,?,?,'not active')",
                array_merge(array_values($d), [password_hash($password, PASSWORD_DEFAULT), $picture]));
            move_uploaded_file($file["tmp_name"], $folder . $picture);
            $message = "Registered. Wait for the admin to activate your account.";
            $d = [];
        } catch (mysqli_sql_exception $ex) {
            $message = $ex->getCode() === 1062 ? "Username or email already exists." : "Registration failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
  body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 25px;
         background: linear-gradient(135deg, #ff6f9f, #7c5cff); }
  .card { width: 100%; max-width: 430px; background: #fff; padding: 30px; border-radius: 18px;
          box-shadow: 0 15px 40px rgba(0,0,0,.2); }
  h2 { text-align: center; color: #333; margin-bottom: 12px; }
  p { margin-bottom: 12px; color: #555; }
  .msg, .link { text-align: center; }
  input, select { width: 100%; padding: 11px; border: 1px solid #ddd; border-radius: 10px; font-size: 14px; }
  input:focus, select:focus { outline: 2px solid #7c5cff; }
  input:disabled { background: #f3f3f3; }
  .buttons { display: flex; gap: 10px; }
  button { flex: 1; padding: 12px; border: 0; border-radius: 10px; font-size: 15px; cursor: pointer; }
  button[type=submit] { color: #fff; background: linear-gradient(90deg, #ff6f9f, #7c5cff); }
  button[type=reset] { background: #eee; color: #444; }
  a { color: #7c5cff; text-decoration: none; }
</style>
</head>
<body>
    <main class="card">
        <h2>Register</h2>
        <p class="msg"><?= e($message) ?></p>
        <form method="post" enctype="multipart/form-data">
            <?php foreach (["first_name"=>"First name","last_name"=>"Last name","username"=>"Username","phone"=>"Phone","email"=>"Email"] as $f => $label): ?>
                <p><input name="<?= $f ?>" placeholder="<?= $label ?>" required value="<?= e($d[$f] ?? "") ?>"></p>
            <?php endforeach; ?>
            <p><input type="password" name="password" placeholder="Password" minlength="6" required></p>
            <p>Sex: <select name="sex"><option>female</option><option>male</option></select></p>
            <p>User type: <select name="user_type"><option>student</option><option>teacher</option></select></p>
            <p>Status: <input value="not active" disabled></p>
            <p>Picture: <input type="file" name="picture" accept=".jpg,.jpeg,.png" required></p>
            <p class="buttons"><button type="reset">Reset</button><button type="submit">Submit</button></p>
        </form>
        <p class="link"><a href="login.php">Login</a></p>
    </main>
</body>
</html>