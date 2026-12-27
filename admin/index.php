<?php

require_once __DIR__ . '/_layout.php';

$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE user_type='admin'"
);

$totalAdmins = mysqli_fetch_assoc($result)['total'] ?? 0;

page_top('Admin Dashboard');
?>

<div class="card p-4 shadow-sm">
    <h5>Total Admin Accounts</h5>
    <h2><?= (int)$totalAdmins ?></h2>
</div>

<?php page_bottom(); ?>