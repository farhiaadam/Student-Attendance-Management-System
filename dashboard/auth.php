<?php
session_start();
// $_SESSION['user_id'] = 1; // test only / tijaabo oo keliya (ka saar // si aad u tijaabiso)

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
// 5 minutes / 5 daqiiqo
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 300) {
    session_unset();
    session_destroy();
    header('Location: ../login.php?expired=1');
    exit;
}
$_SESSION['last_activity'] = time();