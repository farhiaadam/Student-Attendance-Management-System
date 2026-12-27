<?php
// Put teachers and students into classes / Macallin iyo arday ku dar class
require __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class = trim($_POST['class_name'] ?? '');
    $user = (int) ($_POST['user_id'] ?? 0);
    if (isset($_POST['remove'])) {
        mysqli_execute_query($conn, 'DELETE FROM class_members WHERE class_name = ? AND user_id = ?', [$class, $user]);
    } elseif ($class !== '' && $user > 0) {
        $exists = mysqli_execute_query($conn, 'SELECT 1 FROM class_members WHERE class_name = ? AND user_id = ?', [$class, $user])->fetch_row();
        if (!$exists) {
            mysqli_execute_query($conn, 'INSERT INTO class_members (class_name, user_id) VALUES (?, ?)', [$class, $user]);
        }
    }
    header('Location: classes.php');
    exit;
}

$people = mysqli_query($conn, "SELECT user_id, first_name, last_name, user_type FROM users
    WHERE user_type IN ('student','teacher') ORDER BY user_type DESC, first_name");
$members = mysqli_query($conn, "SELECT m.class_name, u.user_id, u.first_name, u.last_name, u.user_type
    FROM class_members m JOIN users u ON u.user_id = m.user_id
    ORDER BY m.class_name, u.user_type DESC, u.first_name");

page_top('Classes');
?>
<div class="box">
  <h3>Add to class</h3>
  <form method="post">
    <?= token() ?>
    <input name="class_name" placeholder="Class name, e.g. CA237" maxlength="50" required>
    <select name="user_id" required>
      <?php foreach ($people as $p): ?>
        <option value="<?= (int) $p['user_id'] ?>"><?= e($p['user_type'] . ': ' . $p['first_name'] . ' ' . $p['last_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button>Add</button>
  </form>
</div>
<div class="box">
  <table>
    <tr><th>Class</th><th>Name</th><th>Type</th><th></th></tr>
    <?php foreach ($members as $m): ?>
    <tr>
      <td><?= e($m['class_name']) ?></td>
      <td><?= e($m['first_name'] . ' ' . $m['last_name']) ?></td>
      <td><?= e($m['user_type']) ?></td>
      <td>
        <form method="post">
          <?= token() ?>
          <input type="hidden" name="class_name" value="<?= e($m['class_name']) ?>">
          <input type="hidden" name="user_id" value="<?= (int) $m['user_id'] ?>">
          <button name="remove" class="red">Remove</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php page_bottom();