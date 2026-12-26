<?php
session_start();
ob_start();
require_once __DIR__ . "/../../includes/connection.php";
ob_end_clean();

// Students only / Arday oo keliya
if (empty($_SESSION["user_id"]) || $_SESSION["user_type"] !== "student") {
    header("Location: ../../login.php");
    exit;
}

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }

$user = mysqli_execute_query($conn, "SELECT first_name, profile_picture FROM users WHERE user_id = ?", [$_SESSION["user_id"]])->fetch_assoc();
$name = $user["first_name"] ?? $_SESSION["username"];

// Picture / Sawirka
$file = basename($user["profile_picture"] ?? "");
$hasPicture = $file !== "" && is_file(__DIR__ . "/../../assets/uploads/download.jpeg" . $file);

$cards = [
    ["👤", "Profile", "View your profile"],
    ["📅", "Events", "School events"],
    ["👥", "Staff", "Teachers list"],
    ["✅", "Attendance", "Check attendance"],
    ["💬", "Messages", "Chat and support"],
    ["📊", "Grades", "View your grades"],
    ["🖼️", "Gallery", "Photos"],
    ["💲", "Fees", "Payments"],
    ["📢", "Notices", "Latest news"],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Portal</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
  body { background: #f5f5fb; color: #333; }
  header { background: linear-gradient(135deg, #ff6f9f, #7c5cff); color: #fff; padding: 30px 20px 60px;
           border-radius: 0 0 30px 30px; }
  .wrap { max-width: 800px; margin: auto; }
  .top { display: flex; align-items: center; gap: 16px; }
  .avatar { width: 75px; height: 75px; border-radius: 50%; border: 3px solid #fff; object-fit: cover;
            display: flex; align-items: center; justify-content: center; font-size: 32px;
            background: #fff; color: #7c5cff; flex-shrink: 0; }
  .top a { margin-left: auto; color: #fff; text-decoration: none; border: 1px solid #fff; padding: 8px 14px; border-radius: 8px; }
  #search { display: block; width: 100%; margin-top: -25px; padding: 15px 20px; border: 0; border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0,0,0,.12); font-size: 15px; }
  main { padding: 0 20px 30px; }
  h3 { margin: 25px 0 15px; }
  .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 14px; }
  .item { background: #fff; padding: 18px; border-radius: 16px; box-shadow: 0 3px 12px rgba(0,0,0,.07); }
  .item span { font-size: 30px; }
  .item b { display: block; margin-top: 10px; }
  .item small { color: #777; }
  .item[onclick] { cursor: pointer; }
  .item[onclick]:hover { outline: 2px solid #7c5cff; }
</style>
</head>
<body>
  <header>
    <div class="wrap top">
      <?php if ($hasPicture): ?>
        <img class="avatar" src="../../assets/uploads/<?= e($file) ?>" alt="Student picture">
      <?php else: ?>
        <div class="avatar"><?= e(strtoupper(substr($name, 0, 1))) ?></div>
      <?php endif; ?>
      <div>
        <h1>Student Portal</h1>
        <p>Hello, <?= e($name) ?> 👋</p>
      </div>
      <a href="../logout.php">Logout</a>
    </div>
  </header>
  <main class="wrap">
    <input id="search" placeholder="🔍 Search...">
    <h3>Quick Access</h3>
    <div class="grid">
      <?php foreach ($cards as [$icon, $title, $text]): ?>
        <div class="item" <?php if ($title === "Attendance"): ?>onclick="location.href='attendance.php'"<?php endif; ?>>
          <span><?= $icon ?></span><b><?= $title ?></b><small><?= $text ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </main>
<script>
  document.getElementById("search").addEventListener("input", function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll(".item").forEach(c => c.hidden = !c.textContent.toLowerCase().includes(q));
  });
</script>
</body>
</html>