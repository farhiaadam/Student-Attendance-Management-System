<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/../includes/connection.php';

// Escape output / Nadiifi qoraalka
function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }

// Count rows / Tiri safafka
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
            $stmt = mysqli_prepare($conn, 'DELETE FROM departments WHERE department_id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
        } elseif ($name === '' || $code === '') {
            throw new InvalidArgumentException('Name and code are required.');
        } elseif ($id > 0) {
            $stmt = mysqli_prepare($conn, 'UPDATE departments SET department_name = ?, department_code = ? WHERE department_id = ?');
            mysqli_stmt_bind_param($stmt, 'ssi', $name, $code, $id);
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO departments (department_name, department_code) VALUES (?, ?)');
            mysqli_stmt_bind_param($stmt, 'ss', $name, $code);
        }
        mysqli_stmt_execute($stmt);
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
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, 'SELECT * FROM departments WHERE department_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: $edit;
}
$departments = mysqli_query($conn, 'SELECT * FROM departments ORDER BY department_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<nav>
    <strong>Attendance System</strong>
    <a href="index.php">Dashboard</a>
    <a href="logout.php">Logout</a>
</nav>
<main>
    <h1>Dashboard</h1>
    <p>Welcome, <?= e($_SESSION['username'] ?? 'User') ?></p>

    <div class="cards">
        <?php foreach (['users', 'departments', 'classes', 'students'] as $table): ?>
            <div class="box"><?= ucfirst($table) ?><b><?= e(countRows($conn, $table)) ?></b></div>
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