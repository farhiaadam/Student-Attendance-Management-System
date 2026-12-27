<?php
// About page: the text comes from the pages table
ob_start();
require_once __DIR__ . "/includes/connection.php";
ob_end_clean();

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }

$rows = mysqli_execute_query($conn, "SELECT title, content FROM pages WHERE section = 'about' ORDER BY page_id")
    ->fetch_all(MYSQLI_ASSOC);
$intro = array_shift($rows) ?? ["title" => "About us", "content" => "No content yet."];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About us</title>
<style>
  * { box-sizing: border-box; margin: 0; }
  body { font-family: "Segoe UI", sans-serif; color: #2d2250; background: #fbf9ff; line-height: 1.6; }
  nav { display: flex; justify-content: flex-end; gap: 24px; padding: 16px 6%; background: #3b2a75; }
  nav a { color: #fff; text-decoration: none; }
  .hero { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 30px;
          padding: 60px 6%; color: #fff; background: linear-gradient(135deg, #e0487f, #6a49e8); }
  .hero div { flex: 1 1 300px; }
  .hero svg { flex: 1 1 260px; max-width: 420px; }
  h1 { font-size: 42px; line-height: 1.2; margin-bottom: 16px; }
  .button { display: inline-block; margin-top: 24px; padding: 12px 22px; border-radius: 8px;
            background: #fff; color: #3b2a75; font-weight: bold; text-decoration: none; }
  main { max-width: 820px; margin: 40px auto; padding: 0 20px; }
  section { padding: 22px 0; border-bottom: 2px solid #e5defb; }
  h2 { font-size: 22px; color: #3b2a75; }
  h2::before { content: "✓ "; color: #e0487f; }
  footer { text-align: center; padding: 22px; background: #3b2a75; color: #fff; }
</style>
</head>
<body>
<nav><a href="index.php">Home</a><a href="about.php">About</a><a href="login.php">Login</a></nav>

<header class="hero">
    <div>
        <h1><?= e($intro["title"]) ?></h1>
        <p><?= e($intro["content"]) ?></p>
        <a class="button" href="login.php">Log in to the system</a>
    </div>
    <svg viewBox="0 0 320 300" role="img" aria-label="Attendance register">
        <rect x="20" y="20" width="280" height="270" rx="20" fill="#fff"/>
        <rect x="110" y="5" width="100" height="36" rx="10" fill="#3b2a75"/>
        <?php foreach ([70, 125, 180, 235] as $i => $y): ?>
            <circle cx="65" cy="<?= $y + 10 ?>" r="18" fill="#8f7bf0"/>
            <rect x="100" y="<?= $y ?>" width="120" height="9" rx="4" fill="#cfc6f5"/>
            <rect x="100" y="<?= $y + 16 ?>" width="80" height="7" rx="3" fill="#e9e4fb"/>
            <circle cx="260" cy="<?= $y + 10 ?>" r="15" fill="<?= $i === 2 ? '#e0485f' : '#2fae72' ?>"/>
            <text x="260" y="<?= $y + 16 ?>" fill="#fff" font-size="17" text-anchor="middle"><?= $i === 2 ? '✗' : '✓' ?></text>
        <?php endforeach; ?>
    </svg>
</header>

<main>
    <?php foreach ($rows as $row): ?>
        <section>
            <h2><?= e($row["title"]) ?></h2>
            <p><?= e($row["content"]) ?></p>
        </section>
    <?php endforeach; ?>
</main>

<footer>CA237, Jamhuriya University of Science and Technology</footer>
</body>
</html>