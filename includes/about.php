<?php
require __DIR__ . '/includes/site.php';
top();
$list = items('about');
$first = array_shift($list);   
?>
  <header class="page-hero">
    <h1><?= e(one('about_head') ?: 'About Us') ?></h1>
    <p><?= e(one('about_head', 'content')) ?></p>
    <div class="crumb"><a href="index.html">Home</a> &raquo; About Us</div>
  </header>
  <main class="about">
    <?php if ($first): ?>
      <section class="about-lead">
        <h2><?= e($first['title']) ?></h2>
        <p><?= nl2br(e($first['content'])) ?></p>
      </section>
    <?php endif; ?>
    <?php foreach ($list as $a): ?>
      <section class="about-row">
        <h3><?= e($a['title']) ?></h3>
        <p><?= nl2br(e($a['content'])) ?></p>
      </section>
    <?php endforeach; ?>
    <div class="about-end">
      <b>Have a question?</b>
      <a class="pill" href="contact.php">Contact Us</a>
    </div>
  </main>
<?php bottom();
