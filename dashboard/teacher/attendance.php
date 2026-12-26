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

$class = $_GET['class'] ?? '';
$date = date('Y-m-d');
$_SESSION['token'] = $_SESSION['token'] ?? bin2hex(random_bytes(16));

// My class only / Class-kayga oo keliya
$mine = mysqli_execute_query($conn, 'SELECT 1 FROM class_members WHERE class_name = ? AND user_id = ?',
    [$class, $_SESSION['user_id']])->fetch_row();
if (!$mine) {
    header('Location: index.php');
    exit;
}

$students = mysqli_execute_query($conn,
    "SELECT u.user_id, u.first_name, u.last_name, a.status FROM class_members m
     JOIN users u ON u.user_id = m.user_id
     LEFT JOIN simple_attendance a ON a.student_id = u.user_id AND a.att_date = ?
     WHERE m.class_name = ? AND u.user_type = 'student' AND u.user_status = 'active'
     ORDER BY u.first_name", [$date, $class])->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
    foreach ($students as $s) {
        $status = isset($_POST['present'][$s['user_id']]) ? 'Present' : 'Absent';
        mysqli_execute_query($conn,
            'INSERT INTO simple_attendance (student_id, att_date, status) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status)', [$s['user_id'], $date, $status]);
    }
    header('Location: attendance.php?saved=1&class=' . urlencode($class));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Attendance</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
  body { background: #f5f5fb; color: #333; }
  header { background: linear-gradient(135deg, #ff6f9f, #7c5cff); color: #fff; padding: 25px; }
  header a { color: #fff; text-decoration: none; }
  form { max-width: 700px; margin: 25px auto; background: #fff; padding: 20px; border-radius: 18px;
         box-shadow: 0 3px 12px rgba(0,0,0,.07); }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 13px; border-bottom: 1px solid #eee; text-align: left; }
  input[type=checkbox] { width: 22px; height: 22px; accent-color: #22c55e; }
  button { margin-top: 18px; padding: 12px 28px; border: 0; border-radius: 10px; color: #fff; cursor: pointer;
           background: linear-gradient(90deg, #ff6f9f, #7c5cff); }
  .ok { color: green; margin-bottom: 10px; }
</style>
</head>
<body>
<header>
    <a href="index.php">← Back</a>
    <h1><?= e($class) ?></h1>
    <p><?= $date ?></p>
</header>
<form method="post">
    <?php if (isset($_GET['saved'])): ?><p class="ok">Attendance saved.</p><?php endif; ?>
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <table>
        <tr><th>#</th><th>Student</th><th>Present</th></tr>
        <?php foreach ($students as $i => $s): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
            <td><input type="checkbox" name="present[<?= (int) $s['user_id'] ?>]"
                <?= ($s['status'] ?? 'Present') === 'Present' ? 'checked' : '' ?>></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <button>Save Attendance</button>
</form>
</body>
</html>