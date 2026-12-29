<?php
require __DIR__ . '/includes/site.php';
$note = '';

// Hubi foomka kadib kaydi / Validate, then insert
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $news = isset($_POST['news']);
    $v = $news
        ? ['first_name' => 'Newsletter', 'last_name' => 'Subscriber', 'email' => clean($conn, 'news'), 'phone' => '-', 'message' => 'Newsletter']
        : ['first_name' => clean($conn, 'first_name'), 'last_name' => clean($conn, 'last_name'), 'email' => clean($conn, 'email'),
           'phone' => clean($conn, 'phone'), 'message' => clean($conn, 'message')];
    if (in_array('', $v, true)) $note = 'All fields are required';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $note = 'Invalid email';
    elseif (!$news && !preg_match('/^\+?[0-9]{7,15}$/', $v['phone'])) $note = 'Invalid phone number';
    else {
        $conn->query("INSERT INTO messages (first_name,last_name,email,phone,message)
            VALUES ('{$v['first_name']}','{$v['last_name']}','{$v['email']}','{$v['phone']}','{$v['message']}')");
        $note = 'Thank you, we received it.';
    }
}
top();
?>
  <header class="page-hero">
    <h1><?= e(one('contact_head') ?: 'Contact Us') ?></h1>
    <p><?= e(one('contact_head', 'content')) ?></p>
    <div class="crumb"><a href="index.html">Home</a> &raquo; Contact Us</div>
  </header>
  <div class="wrap contact">
    <form method="post" class="card-form">
      <h2>Send us a message</h2>
      <?php if ($note): ?><p class="note"><?= e($note) ?></p><?php endif; ?>
      <div class="two">
        <label>First Name<input name="first_name" required maxlength="50"></label>
        <label>Last Name<input name="last_name" required maxlength="50"></label>
        <label>Email<input name="email" type="email" required maxlength="100"></label>
        <label>Phone<input name="phone" required pattern="\+?[0-9]{7,15}"></label>
      </div>
      <label>Message<textarea name="message" rows="4" required maxlength="500"></textarea></label>
      <button class="pill">Send a Message</button>
    </form>
    <div class="info">
      <h3>Reach us directly</h3>
      <?php foreach (items('info') as $i): ?><div><b><?= e($i['title']) ?></b><?= e($i['content']) ?></div><?php endforeach; ?>
      <p>Connect with us</p>
      <?php foreach (items('social') as $s): ?><a href="<?= e($s['content']) ?>"><?= e($s['title']) ?></a><?php endforeach; ?>
    </div>
  </div>
<?php bottom();
