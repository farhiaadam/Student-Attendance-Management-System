<?php
require __DIR__ . '/../auth.php';
ob_start();
require __DIR__ . '/../../includes/connection.php';
ob_end_clean();

if (($_SESSION['user_type'] ?? '') !== 'student') {
    header('Location: ../../login.php');
    exit;
}
function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }

// Only this student / Ardaygan oo keliya
$rows = mysqli_execute_query($conn,
    'SELECT att_date, status FROM simple_attendance WHERE student_id = ? ORDER BY att_date DESC',
    [$_SESSION['user_id']])->fetch_all(MYSQLI_ASSOC);

$count = ['Present' => 0, 'Absent' => 0, 'Excuse' => 0];
foreach ($rows as $r) {
    if (isset($count[$r['status']])) $count[$r['status']]++;
}
$total = array_sum($count);
$p = $total ? round($count['Present'] / $total * 100, 1) : 0;
$a = $total ? round($count['Absent'] / $total * 100, 1) : 0;
$pie = $total
    ? "conic-gradient(#4f9bd9 0 $p%, #ef4f6b $p% " . ($p + $a) . "%, #f59e0b " . ($p + $a) . "% 100%)"
    : "#333a55";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Attendance</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
  body { background: #151a2d; color: #fff; }
  header { background: #3f51a8; padding: 18px; font-size: 20px; }
  header a { color: #fff; text-decoration: none; margin-right: 15px; }
  main { max-width: 500px; margin: auto; padding: 18px; }
  .summary, .rate { background: #4256b3; border-radius: 16px; padding: 20px; }
  .box { background: #1f2540; border-radius: 16px; padding: 22px; margin: 18px 0; text-align: center; }
  .pie { width: 190px; height: 190px; border-radius: 50%; margin: 18px auto; background: <?= $pie ?>; }
  .legend span { margin: 0 8px; white-space: nowrap; }
  h3 { margin: 18px 0 12px; }
  .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
  .card { border-radius: 14px; padding: 18px; text-align: center; border: 1px solid; }
  .card b { display: block; font-size: 30px; }
  .rate { text-align: center; margin-top: 14px; }
  .rate b { display: block; font-size: 36px; }
  table { width: 100%; border-collapse: collapse; margin-top: 18px; }
  td { padding: 12px; border-bottom: 1px solid #2e3656; }
</style>
</head>
<body>
<header><a href="index.php">←</a>Attendance</header>
<main>
    <div class="summary"><h3 style="margin:0">📅 Attendance Summary</h3>Review your attendance records</div>

    <div class="box">
        <h3 style="margin:0">Attendance Distribution</h3>
        <div class="pie"></div>
        <p class="legend"><span>🔵 Present <?= $p ?>%</span><span>🔴 Absent <?= $a ?>%</span><span>🟠 Excuse <?= $total ? round(100 - $p - $a, 1) : 0 ?>%</span></p>
    </div>

    <h3>Attendance Details</h3>
    <div class="grid">
        <div class="card" style="color:#c56be0">🔖<b><?= $total ?></b>Total</div>
        <div class="card" style="color:#5fd068">✅<b><?= $count['Present'] ?></b>Present</div>
        <div class="card" style="color:#ef4f6b">❌<b><?= $count['Absent'] ?></b>Absent</div>
        <div class="card" style="color:#f59e0b">❗<b><?= $count['Excuse'] ?></b>Excuse</div>
    </div>
    <div class="rate">📊<b><?= $p ?>%</b>Attendance Rate</div>

    <table>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= e($r['att_date']) ?></td><td><?= e($r['status']) ?></td></tr>
        <?php endforeach; ?>
    </table>
</main>
<script>
  // Refresh when you return to the page / Cusbooneysii markaad ku soo noqoto
  document.addEventListener("visibilitychange", () => { if (!document.hidden) location.reload(); });
</script>
</body>
</html>