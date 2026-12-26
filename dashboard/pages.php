<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/../includes/connection.php';

if (($_SESSION['user_type'] ?? '') !== 'admin') { die('Access denied'); }

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }

$sections = ['header', 'nav', 'sidebar', 'content', 'footer'];
$_SESSION['token'] = $_SESSION['token'] ?? bin2hex(random_bytes(16));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) { die('Invalid request'); }
    $id      = (int) ($_POST['id'] ?? 0);
    $section = $_POST['section'] ?? '';
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (isset($_POST['delete'])) {
        mysqli_execute_query($conn, 'DELETE FROM pages WHERE page_id=?', [$id]);
    } elseif (!in_array($section, $sections) || $title === '' || $content === '') {
        $error = 'Fill in all fields.';
    } elseif (in_array($section, ['nav', 'sidebar']) && !preg_match('/^[\w\-]+\.php$/', $content)) {
        $error = 'For links, write a file name like about.php';
    } elseif ($id > 0) {
        mysqli_execute_query($conn, 'UPDATE pages SET section=?, title=?, content=? WHERE page_id=?',
            [$section, $title, $content, $id]);
    } else {
        mysqli_execute_query($conn, 'INSERT INTO pages (section, title, content) VALUES (?,?,?)',
            [$section, $title, $content]);
    }
    if ($error === '') { header('Location: pages.php'); exit; }
}

$edit = [];
if (isset($_GET['edit'])) {
    $edit = mysqli_execute_query($conn, 'SELECT * FROM pages WHERE page_id=?', [(int) $_GET['edit']])->fetch_assoc() ?: [];
}
$rows = $conn->query('SELECT * FROM pages ORDER BY page_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Pages</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<nav>
    <strong>Attendance System</strong>
    <a href="index.php">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="pages.php">Pages</a>
    <a href="logout.php">Logout</a>
</nav>
<main>
    <section class="box">
        <h2><?= $edit ? 'Edit' : 'Add' ?></h2>
        <p class="error"><?= e($error) ?></p>
        <form method="post">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <input type="hidden" name="id" value="<?= e($edit['page_id'] ?? 0) ?>">
            <select name="section">
                <?php foreach ($sections as $s): ?>
                    <option <?= ($edit['section'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <input name="title" placeholder="Title" maxlength="100" required value="<?= e($edit['title'] ?? '') ?>">
            <input name="content" placeholder="Text or file name" required value="<?= e($edit['content'] ?? '') ?>">
            <button>Save</button>
        </form>
    </section>
    <section class="box">
        <table>
            <tr><th>Section</th><th>Title</th><th>Content</th><th>Actions</th></tr>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['section']) ?></td>
                <td><?= e($row['title']) ?></td>
                <td><?= e($row['content']) ?></td>
                <td>
                    <a href="pages.php?edit=<?= (int) $row['page_id'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete?')">
                        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                        <input type="hidden" name="id" value="<?= (int) $row['page_id'] ?>">
                        <button class="delete" name="delete">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </section>
</main>
</body>
</html>