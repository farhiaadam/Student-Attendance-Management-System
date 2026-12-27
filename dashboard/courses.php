<?php
require __DIR__ . '/auth.php';
ob_start();
require __DIR__ . '/../includes/connection.php';
ob_end_clean();

// Admin only
if (strtolower($_SESSION['user_type'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }

$_SESSION['token'] = $_SESSION['token'] ?? bin2hex(random_bytes(16));
$error = '';

// Insert, update, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) { die('Invalid request'); }
    $id   = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $dept = (int) ($_POST['department_id'] ?? 0);
    try {
        if (isset($_POST['delete'])) {
            mysqli_execute_query($conn, 'DELETE FROM courses WHERE course_id = ?', [$id]);
        } elseif ($name === '' || $code === '' || $dept === 0) {
            throw new InvalidArgumentException('Fill in all fields.');
        } elseif ($id > 0) {
            mysqli_execute_query($conn, 'UPDATE courses SET course_name = ?, course_code = ?, department_id = ? WHERE course_id = ?', [$name, $code, $dept, $id]);
        } else {
            mysqli_execute_query($conn, 'INSERT INTO courses (course_name, course_code, department_id) VALUES (?, ?, ?)', [$name, $code, $dept]);
        }
        header('Location: courses.php');
        exit;
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (mysqli_sql_exception $ex) {
        $error = 'Could not save. The code may already exist.';
    }
}

// Course being edited
$edit = ['course_id' => 0, 'course_name' => '', 'course_code' => '', 'department_id' => 0];
if (isset($_GET['edit'])) {
    $edit = mysqli_execute_query($conn, 'SELECT * FROM courses WHERE course_id = ?', [(int) $_GET['edit']])->fetch_assoc() ?: $edit;
}
$departments = mysqli_query($conn, 'SELECT * FROM departments ORDER BY department_name');
$courses = mysqli_query($conn, 'SELECT c.*, d.department_name FROM courses c JOIN departments d ON d.department_id = c.department_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Courses</title>
<style>
  body { font-family: "Segoe UI", sans-serif; background: #f4f3fb; padding: 30px; }
  .box { background: #fff; padding: 22px; border-radius: 18px; margin-bottom: 20px; }
  input, select, button { padding: 11px; margin: 4px; border-radius: 10px; border: 1px solid #e2def5; }
  button { background: #7c5cff; color: #fff; cursor: pointer; }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
  td form { display: inline; }
</style>
</head>
<body>
<a href="index.php">← Dashboard</a>
<div class="box">
    <h2><?= $edit['course_id'] ? 'Edit course' : 'Add course' ?></h2>
    <p style="color:#b91c1c"><?= e($error) ?></p>
    <form method="post">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <input type="hidden" name="id" value="<?= e($edit['course_id']) ?>">
        <input name="name" placeholder="Course name" required value="<?= e($edit['course_name']) ?>">
        <input name="code" placeholder="Code" required value="<?= e($edit['course_code']) ?>">
        <select name="department_id" required>
            <option value="">Choose department</option>
            <?php foreach ($departments as $d): ?>
                <option value="<?= (int) $d['department_id'] ?>" <?= $d['department_id'] == $edit['department_id'] ? 'selected' : '' ?>><?= e($d['department_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button>Save</button>
    </form>
</div>
<div class="box">
    <table>
        <tr><th>Course</th><th>Code</th><th>Department</th><th>Actions</th></tr>
        <?php foreach ($courses as $row): ?>
        <tr>
            <td><?= e($row['course_name']) ?></td>
            <td><?= e($row['course_code']) ?></td>
            <td><?= e($row['department_name']) ?></td>
            <td>
                <a href="courses.php?edit=<?= (int) $row['course_id'] ?>">Edit</a>
                <form method="post" onsubmit="return confirm('Delete this course?')">
                    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                    <input type="hidden" name="id" value="<?= (int) $row['course_id'] ?>">
                    <button name="delete">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>