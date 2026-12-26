<?php
require_once "config/db.php";

$errors = [];
$success = "";

// Process form when Register is clicked
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Collect form values
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name  = trim($_POST["last_name"] ?? "");
    $gender     = $_POST["gender"] ?? "";
    $username   = trim($_POST["username"] ?? "");
    $password   = $_POST["password"] ?? "";
    $phone      = trim($_POST["phone"] ?? "");
    $email      = trim($_POST["email"] ?? "");

    // Validate required fields
    if ($first_name === "" || $last_name === "" ||
        $username === "" || $password === "" || $email === "") {
        $errors[] = "Please complete all required fields.";
    }

    if (!in_array($gender, ["Male", "Female"], true)) {
        $errors[] = "Please select a valid gender.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (strlen($username) < 3) {
        $errors[] = "Username must contain at least 3 characters.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    // Step 2: Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Step 3: Validate and upload profile picture
    $profile_picture = null;

    if (isset($_FILES["profile_picture"]) &&
        $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES["profile_picture"]["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "There was a problem uploading your picture.";
        } elseif ($_FILES["profile_picture"]["size"] > 2 * 1024 * 1024) {
            $errors[] = "Profile picture must be 2 MB or smaller.";
        } else {
            $allowed_types = [
                "image/jpeg" => "jpg",
                "image/png"  => "png",
                "image/webp" => "webp"
            ];

            $file_info = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = $file_info->file($_FILES["profile_picture"]["tmp_name"]);

            if (!isset($allowed_types[$mime_type])) {
                $errors[] = "Only JPG, PNG, and WEBP images are allowed.";
            } else {
                $upload_directory = "uploads/profiles/";

                if (!is_dir($upload_directory)) {
                    mkdir($upload_directory, 0755, true);
                }

                $file_name = bin2hex(random_bytes(16)) . "." . $allowed_types[$mime_type];
                $destination = $upload_directory . $file_name;

                if (!move_uploaded_file(
                    $_FILES["profile_picture"]["tmp_name"],
                    $destination
                )) {
                    $errors[] = "Could not save the profile picture.";
                } else {
                    $profile_picture = $destination;
                }
            }
        }
    }

    // Step 4: Insert user into database
    if (empty($errors)) {

        $user_type = "Student";
        $user_status = "active";

        $sql = "INSERT INTO users
                (first_name, last_name, gender, username, password,
                 phone, email, profile_picture, user_type, user_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param(
                "ssssssssss",
                $first_name,
                $last_name,
                $gender,
                $username,
                $hashed_password,
                $phone,
                $email,
                $profile_picture,
                $user_type,
                $user_status
            );

            try {
                if ($stmt->execute()) {
                    $success = "Registration successful! You can now log in.";
                }
            } catch (mysqli_sql_exception $e) {
                $errors[] = "That username or email may already be registered.";

                // Remove uploaded picture if database insertion failed
                if ($profile_picture && file_exists($profile_picture)) {
                    unlink($profile_picture);
                }
            }

            $stmt->close();
        } else {
            $errors[] = "Could not prepare the registration query.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<header>
    <h1>Student Management System</h1>
    <p>Create Your Account</p>
</header>

<main>
    <h2>User Registration</h2>
    <?php if (!empty($errors)): ?>
    <div class="error">
        <?php foreach ($errors as $error): ?>
            <p><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($success !== ""): ?>
    <div class="success">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

    <form action="register.php" method="POST" enctype="multipart/form-data">

        <label>First Name:</label>
        <input type="text" name="first_name" required>

        <label>Last Name:</label>
        <input type="text" name="last_name" required>

        <label>Gender:</label>
        <select name="gender" required>
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>

        <label>Username:</label>
        <input type="text" name="username" required>

        <label>Password:</label>
        <input type="password" name="password" required>

        <label>Phone:</label>
        <input type="text" name="phone">

        <label>Email:</label>
        <input type="email" name="email" required>

        <label>Profile Picture:</label>
        <input type="file" name="profile_picture"
               accept="image/jpeg,image/png,image/webp">

        <button type="submit" name="register">Register</button>
        <button type="reset">Reset</button>

    </form>

    <p>Already have an account? <a href="login.php">Login here</a></p>
</main>

</body>
</html>
