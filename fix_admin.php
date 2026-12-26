<?php
require_once __DIR__ . "/includes/connection.php";

mysqli_query($conn, "ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL");
$hash = password_hash("admin123", PASSWORD_DEFAULT);

mysqli_execute_query($conn,
    "INSERT INTO users (first_name, last_name, sex, username, password, phone, email, profile_picture, user_type, user_status)
     VALUES ('System', 'Admin', 'Female', 'admin', ?, '0610000000', 'admin@example.com', '', 'admin', 'active')",
    [$hash]);

echo "<br>Admin created";