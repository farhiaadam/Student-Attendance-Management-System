<?php
require_once __DIR__ . "/includes/connection.php";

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
        try {
            mysqli_execute_query($conn,
                "INSERT INTO users (first_name,last_name,sex,username,phone,email,user_type,password,profile_picture,user_status)
                 VALUES (?,?,?,?,?,?,?,?,?,'not active')",
                array_merge(array_values($d), [password_hash($password, PASSWORD_DEFAULT), $picture]));
            move_uploaded_file($file["tmp_name"], __DIR__ . "/assets/uploads/" . $picture);
            $message = "Registered. Wait for the admin to activate your account.";
            $d = [];
        } catch (mysqli_sql_exception $ex) {
            $message = "Username or email already exists.";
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="card">
        <h2>Register</h2>
        <p><?= e($message) ?></p>
        <form method="post" enctype="multipart/form-data">
            <?php foreach (["first_name"=>"First name","last_name"=>"Last name","username"=>"Username","phone"=>"Phone","email"=>"Email"] as $f => $label): ?>
                <p><input name="<?= $f ?>" placeholder="<?= $label ?>" required value="<?= e($d[$f] ?? "") ?>"></p>
            <?php endforeach; ?>
            <p><input type="password" name="password" placeholder="Password" minlength="6" required></p>
            <p>Sex: <select name="sex"><option>female</option><option>male</option></select></p>
            <p>User type: <select name="user_type"><option>student</option><option>teacher</option></select></p>
            <p>Status: <input value="not active" disabled></p>
            <p>Picture: <input type="file" name="picture" accept=".jpg,.jpeg,.png" required></p>
            <p><button type="reset">Reset</button> <button type="submit">Submit</button></p>
        </form>
        <p><a href="login.php">Login</a></p>
    </main>
</body>
</html>