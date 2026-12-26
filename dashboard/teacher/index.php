<?php
require __DIR__ . '/../auth.php';
ob_start();
require __DIR__ . '/../../includes/connection.php';
ob_end_clean();

if (($_SESSION['user_type'] ?? '') !== 'teacher') {
    header('Location: ../../login.php');
    exit;
}
function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS simple_attendance (
    student_id INT NOT NULL, att_date DATE NOT NULL, status VARCHAR(10) NOT NULL,
    PRIMARY KEY (student_id, att_date))");

$me = $_SESSION['user_id'];

// Name and picture / Magaca iyo sawirka
$user = mysqli_execute_query($conn, 'SELECT first_name, profile_picture FROM users WHERE user_id = ?', [$me])->fetch_assoc();
$name = $user['first_name'] ?? $_SESSION['username'];
$file = basename($user['profile_picture'] ?? '');
$hasPicture = $file !== '' && is_file(__DIR__ . '/../../assets/uploads/' . $file);

// My classes / Classes-kayga
$classes = mysqli_execute_query($conn,
    "SELECT m.class_name, COUNT(u.user_id) AS total FROM class_members m
     LEFT JOIN class_members s ON s.class_name = m.class_name
     LEFT JOIN users u ON u.user_id = s.user_id AND u.user_type = 'student' AND u.user_status = 'active'
     WHERE m.user_id = ? GROUP BY m.class_name", [$me])->fetch_all(MYSQLI_ASSOC);

$colors = ['#6fd455', '#f26d6d', '#f7a052', '#f5c93f'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Teacher Portal</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
  body { background: #f5f5fb; color: #333; }
  header { background: linear-gradient(135deg, #ff6f9f, #7c5cff); color: #fff; padding: 30px 20px 45px;
           border-radius: 0 0 30px 30px; }
  .wrap { max-width: 800px; margin: auto; }
  .top { display: flex; align-items: center; gap: 16px; }
  .avatar { width: 75px; height: 75px; border-radius: 50%; border: 3px solid #fff; object-fit: cover;
            display: flex; align-items: center; justify-content: center; font-size: 32px;
            background: #fff; color: #7c5cff; flex-shrink: 0; }
  .top a { margin-left: auto; color: #fff; text-decoration: none; border: 1px solid #fff; padding: 8px 14px; border-radius: 8px; }
  main { padding: 0 20px 30px; }
  h3 { margin: 25px 0 15px; }
  .classes { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; }
  .class { display: block; padding: 20px; border-radius: 18px; text-decoration: none; color: #1f2340; }
  .class:hover { outline: 4px solid #7c5cff; }
  .class b { display: block; font-size: 22px; margin: 10px 0; }
</style>
</head>
<body>
<header>
    <div class="wrap top">
        <?php if ($hasPicture): ?>
            <img class="avatar" src="../../assets/uploads/<?= e($file) ?>" alt="Teacher picture">
        <?php else: ?>
            <div class="avatar"><?= e(strtoupper(substr($name, 0, 1))) ?></div>
        <?php endif; ?>
        <div>
            <h1>Teacher Portal</h1>
            <p>Hello, <?= e($name) ?> 👋</p>
        </div>
        <a href="../logout.php">Logout</a>
    </div>
</header>
<main class="wrap">
    <h3>My Classes</h3>
    <div class="classes">
        <?php foreach ($classes as $i => $c): ?>
            <a class="class" style="background:<?= $colors[$i % 4] ?>"
               href="attendance.php?class=<?= urlencode($c['class_name']) ?>">
                📘<b><?= e($c['class_name']) ?></b>👥 <?= (int) $c['total'] ?> students
            </a>
        <?php endforeach; ?>
        <?php if (!$classes): ?><p>No class assigned yet.</p><?php endif; ?>
    </div>
</main>
</body>
</html>