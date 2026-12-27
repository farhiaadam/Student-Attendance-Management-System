<?php
header('Location: students.php?edit=' . (int) ($_GET['id'] ?? 0));
exit;