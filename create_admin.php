<?php
require_once __DIR__ . "/includes/connection.php";

$count = $conn->query("SELECT COUNT(*) FROM users WHERE user_type='admin'")->fetch_row()[0];

if ($count == 0) {
    mysqli_execute_query($conn,
        "INSERT INTO users (first_name, last_name, sex, username, password, phone, email, user_type, user_status)
         VALUES ('System','Admin','female','admin',?, '0000000','admin@example.com','admin','active')",
        [password_hash("admin123", PASSWORD_DEFAULT)]);
    echo "Admin created / Admin waa la sameeyay: admin / admin123";
} else {
    echo "Admin already exists / Admin hore ayuu u jiray";
}