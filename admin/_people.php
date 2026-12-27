```php
<?php

// Admin people management
require_once __DIR__ . '/_layout.php';

// User type: student, teacher or all
$type = $type ?? '';

if (!in_array($type, ['', 'student', 'teacher'], true)) {
    exit('Invalid user type.');
}

$self = basename($_SERVER['SCRIPT_NAME']);
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF security
    if (
        !hash_equals(
            $_SESSION['csrf_token'] ?? '',
            $_POST['csrf_token'] ?? ''
        )
    ) {
        $error = 'Invalid request. Please try again.';
    } else {

        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';

        try {

            // DELETE USER
            if ($action === 'delete') {

                $check = mysqli_execute_query(
                    $conn,
                    "SELECT user_type FROM users
                     WHERE user_id = ? AND user_type <> 'admin'",
                    [$id]
                )->fetch_assoc();

                if ($check) {

                    mysqli_begin_transaction($conn);

                    try {
                        // Delete related records
                        mysqli_execute_query(
                            $conn,
                            "DELETE FROM class_members WHERE user_id = ?",
                            [$id]
                        );

                        if ($check['user_type'] === 'student') {
                            mysqli_execute_query(
                                $conn,
                                "DELETE FROM simple_attendance
                                 WHERE student_id = ?",
                                [$id]
                            );
                        }

                        // Delete user
                        mysqli_execute_query(
                            $conn,
                            "DELETE FROM users
                             WHERE user_id = ? AND user_type <> 'admin'",
                            [$id]
                        );

                        mysqli_commit($conn);

                    } catch (Throwable $ex) {
                        mysqli_rollback($conn);
                        throw $ex;
                    }
                }

            }

            // ACTIVATE / DEACTIVATE
            elseif ($action === 'toggle') {

                mysqli_execute_query(
                    $conn,
                    "UPDATE users
                     SET user_status =
                     IF(user_status = 'active', 'not active', 'active')
                     WHERE user_id = ?
                     AND user_type <> 'admin'",
                    [$id]
                );

            }

            // ADD / EDIT USER
            elseif ($action === 'save') {

                $data = [];

                foreach ([
                    'first_name',
                    'last_name',
                    'sex',
                    'username',
                    'phone',
                    'email'
                ] as $field) {

                    $data[$field] = trim($_POST[$field] ?? '');
                }

                $password = $_POST['password'] ?? '';

                $newType = $type ?: ($_POST['user_type'] ?? '');

                if (
                    in_array('', $data, true) ||
                    !in_array($newType, ['student', 'teacher'], true)
                ) {

                    $error = 'Please fill in all fields correctly.';

                } elseif (
                    !in_array($data['sex'], ['male', 'female'], true)
                ) {

                    $error = 'Please select a valid gender.';

                } elseif (
                    !filter_var($data['email'], FILTER_VALIDATE_EMAIL)
                ) {

                    $error = 'Please enter a valid email address.';

                } elseif (
                    ($id === 0 || $password !== '') &&
                    strlen($password) < 6
                ) {

                    $error = 'Password must contain at least 6 characters.';

                } elseif ($id === 0) {

                    // ADD USER
                    mysqli_execute_query(
                        $conn,
                        "INSERT INTO users
                        (
                            first_name,
                            last_name,
                            sex,
                            username,
                            phone,
                            email,
                            user_type,
                            password,
                            profile_picture,
                            user_status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', 'active')",

                        [
                            $data['first_name'],
                            $data['last_name'],
                            $data['sex'],
                            $data['username'],
                            $data['phone'],
                            $data['email'],
                            $newType,
                            password_hash($password, PASSWORD_DEFAULT)
                        ]
                    );

                } else {

                    // CHECK USER EXISTS
                    $existing = mysqli_execute_query(
                        $conn,
                        "SELECT user_id FROM users
                         WHERE user_id = ? AND user_type <> 'admin'",
                        [$id]
                    )->fetch_assoc();

                    if (!$existing) {
                        throw new Exception('User not found.');
                    }

                    // EDIT USER
                    mysqli_execute_query(
                        $conn,
                        "UPDATE users SET
                            first_name = ?,
                            last_name = ?,
                            sex = ?,
                            username = ?,
                            phone = ?,
                            email = ?,
                            user_type = ?
                         WHERE user_id = ?
                         AND user_type <> 'admin'",

                        [
                            $data['first_name'],
                            $data['last_name'],
                            $data['sex'],
                            $data['username'],
                            $data['phone'],
                            $data['email'],
                            $newType,
                            $id
                        ]
                    );

                    // Update password only when entered
                    if ($password !== '') {

                        mysqli_execute_query(
                            $conn,
                            "UPDATE users SET password = ?
                             WHERE user_id = ?
                             AND user_type <> 'admin'",

                            [
                                password_hash(
                                    $password,
                                    PASSWORD_DEFAULT
                                ),
                                $id
                            ]
                        );
                    }
                }
            }

            else {
                $error = 'Invalid action.';
            }

            if ($error === '') {
                header("Location: $self?success=1");
                exit;
            }

        } catch (mysqli_sql_exception $ex) {

            if ($ex->getCode() === 1062) {
                $error = 'Username or email already exists.';
            } else {
                $error = 'Database error. Please check your database tables.';
            }

        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}

// Success message
if (isset($_GET['success'])) {
    $success = 'Operation completed successfully!';
}

// Get user being edited
$edit = [];

if (isset($_GET['edit'])) {

    $edit = mysqli_execute_query(
        $conn,
        "SELECT * FROM users
         WHERE user_id = ? AND user_type <> 'admin'",
        [(int)$_GET['edit']]
    )->fetch_assoc() ?: [];
}

// Preserve form values after errors
if ($error !== '' && ($_POST['action'] ?? '') === 'save') {

    $edit = array_merge(
        ['user_id' => (int)($_POST['id'] ?? 0)],
        $_POST
    );
}

// Get users
if ($type !== '') {

    $rows = mysqli_execute_query(
        $conn,
        "SELECT * FROM users
         WHERE user_type = ?
         ORDER BY first_name",
        [$type]
    );

} else {

    $rows = mysqli_query(
        $conn,
        "SELECT * FROM users
         ORDER BY first_name"
    );
}

// Page title
$title = $type !== ''
    ? ucfirst($type) . ' Management'
    : 'People Management';

page_top($title);

?>

<div class="container-fluid">

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>


    <!-- ADD / EDIT FORM -->

    <div class="card shadow-sm p-4 mb-4">

        <h4>
            <?= !empty($edit['user_id'])
                ? 'Edit User'
                : 'Add New User' ?>
        </h4>

        <form method="POST" action="<?= e($self) ?>">

            <?= token() ?>

            <input type="hidden" name="action" value="save">

            <input type="hidden"
                   name="id"
                   value="<?= (int)($edit['user_id'] ?? 0) ?>">

            <div class="row g-3">

                <div class="col-md-6">
                    <label>First Name</label>
                    <input
                        type="text"
                        name="first_name"
                        class="form-control"
                        required
                        value="<?= e($edit['first_name'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label>Last Name</label>
                    <input
                        type="text"
                        name="last_name"
                        class="form-control"
                        required
                        value="<?= e($edit['last_name'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label>Username</label>
                    <input
                        type="text"
                        name="username"
                        class="form-control"
                        required
                        value="<?= e($edit['username'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label>Phone</label>
                    <input
                        type="text"
                        name="phone"
                        class="form-control"
                        required
                        value="<?= e($edit['phone'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label>Email</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        required
                        value="<?= e($edit['email'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label>Gender</label>

                    <select name="sex" class="form-select" required>

                        <option value="male"
                            <?= ($edit['sex'] ?? '') === 'male'
                                ? 'selected' : '' ?>>
                            Male
                        </option>

                        <option value="female"
                            <?= ($edit['sex'] ?? '') === 'female'
                                ? 'selected' : '' ?>>
                            Female
                        </option>

                    </select>
                </div>

                <?php if ($type === ''): ?>

                    <div class="col-md-6">
                        <label>User Type</label>

                        <select name="user_type" class="form-select">

                            <option value="student"
                                <?= ($edit['user_type'] ?? '') === 'student'
                                    ? 'selected' : '' ?>>
                                Student
                            </option>

                            <option value="teacher"
                                <?= ($edit['user_type'] ?? '') === 'teacher'
                                    ? 'selected' : '' ?>>
                                Teacher
                            </option>

                        </select>
                    </div>

                <?php endif; ?>

                <div class="col-md-6">
                    <label>
                        Password
                        <?php if (!empty($edit['user_id'])): ?>
                            (Optional)
                        <?php endif; ?>
                    </label>

                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        <?= empty($edit['user_id']) ? 'required' : '' ?>
                        minlength="6"
                        placeholder="Enter password">
                </div>

            </div>

            <div class="mt-4">

                <button type="submit" class="btn btn-primary">
                    Save User
                </button>

                <?php if (!empty($edit['user_id'])): ?>

                    <a href="<?= e($self) ?>"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </div>


    <!-- USERS TABLE -->

    <div class="card shadow-sm p-4">

        <h4 class="mb-3">Users List</h4>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-dark">

                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($rows && mysqli_num_rows($rows) > 0): ?>

                    <?php while ($r = mysqli_fetch_assoc($rows)): ?>

                        <tr>

                            <td>
                                <?= e($r['first_name'] . ' ' . $r['last_name']) ?>
                            </td>

                            <td><?= e($r['username']) ?></td>

                            <td><?= e($r['email']) ?></td>

                            <td><?= e($r['user_type']) ?></td>

                            <td>
                                <span class="badge <?= $r['user_status'] === 'active'
                                    ? 'bg-success'
                                    : 'bg-secondary' ?>">
                                    <?= e($r['user_status']) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($r['user_type'] !== 'admin'): ?>

                                    <a
                                        href="<?= e($self) ?>?edit=<?= (int)$r['user_id'] ?>"
                                        class="btn btn-sm btn-primary">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="<?= e($self) ?>"
                                          class="d-inline">

                                        <?= token() ?>

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$r['user_id'] ?>">

                                        <button
                                            name="action"
                                            value="toggle"
                                            class="btn btn-sm btn-warning">
                                            <?= $r['user_status'] === 'active'
                                                ? 'Deactivate'
                                                : 'Activate' ?>
                                        </button>

                                    </form>

                                    <form method="POST"
                                          action="<?= e($self) ?>"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this user?')">

                                        <?= token() ?>

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$r['user_id'] ?>">

                                        <button
                                            name="action"
                                            value="delete"
                                            class="btn btn-sm btn-danger">
                                            Delete
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="badge bg-dark">
                                        Protected Admin
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center">
                            No users found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php page_bottom(); ?>
```