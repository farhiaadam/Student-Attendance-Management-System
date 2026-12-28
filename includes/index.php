<?php
// Home page: all content is read from the database (see includes/site.php)
require __DIR__ . '/includes/site.php';

// The sidebar item picked by the visitor, or the first one
$picked = (int) ($_GET['id'] ?? 0);
$current = items('sidebar')[0] ?? ['title' => '', 'content' => ''];
foreach (items('sidebar') as $s) if ((int) $s['id'] === $picked) $current = $s;

top();
?>
  <header class="hero2"><div>
    <span class="tag"><?= e(one('badge')) ?></span>
    <h1><?= e(one('header')) ?></h1>
    <p><?= e(one('header', 'content')) ?></p>
    <a class="pill" href="register.html">Get Started</a>
    <a class="pill light" href="contact.php">Contact Us</a>
  </div></header>
  <section class="wrap">
    <span class="tag dark">Features</span>
    <h2><?= e(one('heading')) ?></h2>
    <p><?= e(one('heading', 'content')) ?></p>
    <div class="features">
      <?php foreach (items('card') as $c): ?>
        <div><h3><?= e($c['title']) ?></h3><p><?= e($c['content']) ?></p><a href="about.php">Explore More ›</a></div>
      <?php endforeach; ?>
    </div>
  </section>
  <div class="wrap split" id="content">
    <aside>
      <?php foreach (items('sidebar') as $s): ?>
        <a href="index.php?id=<?= (int) $s['id'] ?>#content"><?= e($s['title']) ?></a>
      <?php endforeach; ?>
    </aside>
    <main><h2><?= e($current['title']) ?></h2><p><?= e($current['content']) ?></p></main>
  </div>
<?php bottom();
