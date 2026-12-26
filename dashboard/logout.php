<?php
session_start();
$_SESSION = [];
setcookie(session_name(), '', time() - 3600, '/');
setcookie('remember_me', '', time() - 3600, '/');
session_destroy();
header('Location: ../login.php');
exit;