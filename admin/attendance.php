<?php
// View and change attendance by date / Arag oo beddel xaadirinta
require __DIR__ . '/_layout.php';

$date = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $date = date('Y-m-d'); }
$statuses = ['Present', 'Absent', 'Excuse'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ((array) ($_POST['status'] ?? []) as $id => $status) {
        if (in_array($status, $statuses)) {
            mysqli_execute_query($conn, 'INSERT INTO simple_attendance (student_id, att_date, status) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status)', [(int) $id, $date, $status]);
        }
    }
    header('Location: attendance.php?saved=1&date=' . $date);
    exit;
}

$students = mysqli_execute_query($conn, "SELECT u.user_id, u.first_name, u.last_name, a.status FROM users u
    LEFT JOIN simple_attendance a ON a.student_id = u.user_id AND a.att_date = ?
    WHERE u.user_type = 'student' AND u.user_status = 'active' ORDER BY u.first_name", [$date]);

page_top('Attendance');
?>
<div class="box">
  <form>
    <input type="date" name="date" value="<?= e($date) ?>">
    <button>Show</button>
  </form>
  <?php if (isset($_GET['saved'])): ?><p class="msg">Saved. / Waa la kaydiyay.</p><?php endif; ?>
  <form method="post" action="attendance.php?date=<?= e($date) ?>">
    <?= token() ?>
    <table>
      <tr><th>Student</th><th>Status</th></tr>
      <?php foreach ($students as $s): ?>
      <tr>
        <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
        <td>
          <select name="status[<?= (int) $s['user_id'] ?>]">
            <option value="">-- not marked --</option>
            <?php foreach ($statuses as $st): ?>
              <option <?= $s['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
    <button>Save</button>
  </form>
</div>
<?php page_bottom();