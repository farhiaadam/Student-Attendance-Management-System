
<?php
// Connect to the database
require_once "config/db.php";

// Get total number of students
$studentsQuery = "SELECT COUNT(*) AS total FROM students";
$studentsResult = $conn->query($studentsQuery);
$students = $studentsResult->fetch_assoc()['total'];

// Get total number of classes
$classesQuery = "SELECT COUNT(*) AS total FROM classes";
$classesResult = $conn->query($classesQuery);
$classes = $classesResult->fetch_assoc()['total'];

// Get total number of courses
$coursesQuery = "SELECT COUNT(*) AS total FROM courses";
$coursesResult = $conn->query($coursesQuery);
$courses = $coursesResult->fetch_assoc()['total'];

// Get total number of departments
$departmentsQuery = "SELECT COUNT(*) AS total FROM departments";
$departmentsResult = $conn->query($departmentsQuery);
$departments = $departmentsResult->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management System</title>

    <!-- External CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <!-- Header -->
    <header>
        <h1>Student Management System</h1>
        <p>Manage Students, Classes and Courses Easily</p>
    </header>

    <!-- Navigation -->
    <nav>
        <a href="index.php">Home</a>
        <a href="#">About</a>
        <a href="#">Contact</a>
        <a href="#">Login</a>
        <a href="#">Register</a>
    </nav>

    <!-- Main Layout -->
    <div class="container">

        <!-- Sidebar -->
        <aside>
            <h3>Quick Menu</h3>
            <a href="#">Dashboard</a>
            <a href="#">Students</a>
            <a href="#">Classes</a>
            <a href="#">Courses</a>
            <a href="#">Departments</a>
        </aside>

        <!-- Main Content -->
        <main>
            <h2>Welcome to Our Student Management System</h2>

            <p>
                This system helps manage student information,
                classes, courses and departments efficiently.
            </p>

            <h2>System Overview</h2>

            <div class="cards">

                <div class="card">
                    <h3>Total Students</h3>
                    <p><?php echo $students; ?></p>
                </div>

                <div class="card">
                    <h3>Total Classes</h3>
                    <p><?php echo $classes; ?></p>
                </div>

                <div class="card">
                    <h3>Total Courses</h3>
                    <p><?php echo $courses; ?></p>
                </div>

                <div class="card">
                    <h3>Departments</h3>
                    <p><?php echo $departments; ?></p>
                </div>

            </div>
        </main>

    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2026 Student Management System. All Rights Reserved.</p>
    </footer>

</body>
</html>
