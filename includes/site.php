<?php
// Shared layout file: loads the content and builds the navigation and footer

// Load the database connection and session settings
require __DIR__ . '/../config/config.php';

// config.php sends JSON by default, so change the response to HTML
header('Content-Type: text/html; charset=UTF-8');

// Escape text before printing it, to prevent XSS attacks
function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }

// Read all website content from the database and group it by place
$p = [];
foreach (rows($conn, "SELECT id, title, content, place FROM pages ORDER BY id") as $row) $p[$row['place']][] = $row;

// Return all content rows for one place
function items($place) { global $p; return $p[$place] ?? []; }

// Return one value (title by default) from the first row of a place
function one($place, $key = 'title') { return items($place)[0][$key] ?? ''; }

// Print the top of the page: HTML head and navigation bar
function top() { ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(one('logo')) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="site">
  <!-- Navigation bar: logo, menu links, login and register buttons -->
  <nav class="bar-top">
    <b class="logo"><?= e(one('logo')) ?></b>
    <span><?php foreach (items('nav') as $n): ?><a<?= basename($_SERVER['SCRIPT_NAME']) === str_replace('index.html', 'index.php', $n['content']) ? ' class="here" aria-current="page"' : '' ?> href="<?= e($n['content']) ?>"><?= e($n['title']) ?></a><?php endforeach; ?></span>
    <span><a class="pill light" href="login.html">Login</a> <a class="pill" href="register.html">Register</a></span>
  </nav>
<?php }

// Print the bottom of the page: footer and closing HTML tags
function bottom() { ?>
  <footer class="foot2">
    <div class="foot2-grid">
      <!-- Website name, description and social media links -->
      <div>
        <b class="logo"><?= e(one('logo')) ?></b>
        <p><?= e(one('logo', 'content')) ?></p>
        <div class="foot2-social">
          <?php foreach (items('social') as $s): ?><a href="<?= e($s['content']) ?>"><?= e($s['title']) ?></a><?php endforeach; ?>
        </div>
      </div>
      <!-- Quick links -->
      <div>
        <h4>Quick Links</h4>
        <?php foreach (items('nav') as $n): ?><a href="<?= e($n['content']) ?>"><?= e($n['title']) ?></a><?php endforeach; ?>
        <a href="login.html">Login</a>
      </div>
      <!-- Contact details -->
      <div>
        <h4>Contact</h4>
        <?php foreach (items('info') as $i): ?><p><strong><?= e($i['title']) ?>:</strong> <?= e($i['content']) ?></p><?php endforeach; ?>
      </div>
      <!-- Newsletter form, handled by contact.php -->
      <form method="post" action="contact.php">
        <h4>Newsletter</h4>
        <p>Get university news by email.</p>
        <input type="email" name="news" placeholder="Enter your email" required maxlength="100">
        <button>Subscribe</button>
      </form>
    </div>
    <!-- Copyright line -->
    <p class="foot2-copy"><?= e(one('footer', 'content')) ?></p>
  </footer>
</body>
</html>
<?php }