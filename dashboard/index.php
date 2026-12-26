<?php
require __DIR__ . '/auth.php';
ob_start();
require __DIR__ . '/../includes/connection.php';
ob_end_clean();

// Admin only / Admin oo keliya
if (($_SESSION['user_type'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }

function countRows($conn, $table) {
    try {
        return mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM `$table`"))[0];
    } catch (mysqli_sql_exception $ex) {
        return '-';
    }
}

$_SESSION['token'] = $_SESSION['token'] ?? bin2hex(random_bytes(16));
$error = '';

// Insert, update, delete / Ku dar, beddel, tirtir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        die('Invalid request');
    }
    $id   = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    try {
        if (isset($_POST['delete'])) {
            mysqli_execute_query($conn, 'DELETE FROM departments WHERE department_id = ?', [$id]);
        } elseif ($name === '' || $code === '') {
            throw new InvalidArgumentException('Name and code are required.');
        } elseif ($id > 0) {
            mysqli_execute_query($conn, 'UPDATE departments SET department_name = ?, department_code = ? WHERE department_id = ?', [$name, $code, $id]);
        } else {
            mysqli_execute_query($conn, 'INSERT INTO departments (department_name, department_code) VALUES (?, ?)', [$name, $code]);
        }
        header('Location: index.php');
        exit;
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (mysqli_sql_exception $ex) {
        $error = 'Could not save. The code may already exist, or the department has classes.';
    }
}

// Row to edit / Safka la beddelayo
$edit = ['department_id' => 0, 'department_name' => '', 'department_code' => ''];
if (isset($_GET['edit'])) {
    $edit = mysqli_execute_query($conn, 'SELECT * FROM departments WHERE department_id = ?', [(int) $_GET['edit']])->fetch_assoc() ?: $edit;
}
$departments = mysqli_query($conn, 'SELECT * FROM departments ORDER BY department_id');
$icons = ['users' => '👥', 'departments' => '🏫', 'classes' => '📚', 'students' => '🎓'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
  body { display: flex; min-height: 100vh; background: #f4f3fb; color: #2d2a45; }
  nav { width: 220px; padding: 28px 18px; color: #fff; background: linear-gradient(180deg, #7c5cff, #ff6f9f); }
  nav strong { display: block; font-size: 20px; margin-bottom: 30px; }
  nav a { display: block; color: #fff; text-decoration: none; padding: 12px 14px; border-radius: 10px; margin-bottom: 6px; }
  nav a:hover { background: rgba(255,255,255,.2); }
  main { flex: 1; min-width: 0; padding: 30px; }
  main > p { color: #8a86a3; margin: 4px 0 22px; }
  .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 18px; }
  .box { background: #fff; padding: 22px; border-radius: 18px; box-shadow: 0 8px 24px rgba(80,60,160,.08); }
  .cards .box { color: #8a86a3; }
  .cards span { font-size: 28px; display: block; margin-bottom: 8px; }
  .cards b { display: block; font-size: 34px; color: #7c5cff; }
  section.box { margin-top: 22px; overflow-x: auto; }
  h2 { font-size: 19px; margin-bottom: 14px; }
  .error { color: #b91c1c; margin-bottom: 8px; }
  input { padding: 12px 14px; margin: 0 8px 8px 0; border: 1px solid #e2def5; border-radius: 10px; }
  input:focus { outline: 2px solid #7c5cff; }
  button { padding: 11px 22px; border: 0; border-radius: 10px; color: #fff; cursor: pointer;
           background: linear-gradient(90deg, #ff6f9f, #7c5cff); }
  button.delete { background: #ef4f6b; padding: 7px 13px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 13px; text-align: left; border-bottom: 1px solid #eeecf8; }
  th { background: #f0edff; color: #5b3fd6; }
  tr:hover td { background: #faf9ff; }
  td form { display: inline; }
  td a { color: #7c5cff; margin-right: 12px; text-decoration: none; }
  @media (max-width: 700px) {
    body { display: block; }
    nav { width: 100%; }
    main { padding: 18px; }
  }
</style>
</head>
<body>
<nav>
    <strong>Attendance System</strong>
    <a href="index.php">🏠 Dashboard</a>
    <a href="manage_users.php">👥 Users</a>
    <a href="logout.php">🚪 Logout</a>
</nav>
<main>
    <h1>Dashboard</h1>
    <p>Welcome, <?= e($_SESSION['username'] ?? 'User') ?></p>

    <div class="cards">
        <?php foreach ($icons as $table => $icon): ?>
            <div class="box"><span><?= $icon ?></span><?= ucfirst($table) ?><b><?= e(countRows($conn, $table)) ?></b></div>
        <?php endforeach; ?>
    </div>

    <section class="box">
        <h2><?= $edit['department_id'] ? 'Edit department' : 'Add department' ?></h2>
        <p class="error"><?= e($error) ?></p>
        <form method="post">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <input type="hidden" name="id" value="<?= e($edit['department_id']) ?>">
            <input name="name" placeholder="Department name" maxlength="100" required value="<?= e($edit['department_name']) ?>">
            <input name="code" placeholder="Code" maxlength="20" required value="<?= e($edit['department_code']) ?>">
            <button>Save</button>
        </form>
    </section>

    <section class="box">
        <h2>Departments</h2>
        <table>
            <tr><th>ID</th><th>Department</th><th>Code</th><th>Actions</th></tr>
            <?php while ($row = mysqli_fetch_assoc($departments)): ?>
            <tr>
                <td><?= e($row['department_id']) ?></td>
                <td><?= e($row['department_name']) ?></td>
                <td><?= e($row['department_code']) ?></td>
                <td>
                    <a href="index.php?edit=<?= (int) $row['department_id'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this department?')">
                        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                        <input type="hidden" name="id" value="<?= (int) $row['department_id'] ?>">
                        <button class="delete" name="delete">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </section>
</main>
</body>
</html>