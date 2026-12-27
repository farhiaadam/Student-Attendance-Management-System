<?php
require __DIR__ . "/config.php";

$conn = mysqli_connect("localhost", "root", $password, "student_attendance_management_system");

echo "Database connected successfully!";

