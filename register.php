<?php
require_once 'config/security.php';
require_once 'config/db.php';

$base_path = '';
$error = "";
$success = "";

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? "admin/dashboard.php" : "student_dashboard.php"));
    exit;
}

$classes_res = $conn->query("SELECT id, class_name FROM classes ORDER BY id ASC");
$classes = [];
while ($row = $classes_res->fetch_assoc()) {
    $classes[] = $row;
}

$full_name = "";
$username  = "";
$role      = "student";
$class_id  = $classes[0]['id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name        = trim($_POST['full_name'] ?? '');
    $username         = strtolower(trim($_POST['username'] ?? ''));
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role_input       = $_POST['role'] ?? 'student';
    $role             = ($role_input === 'admin') ? 'admin' : 'student';
    $class_id         = (int)($_POST['class_id'] ?? 0);

    if ($full_name === '' || $username === '' || $password === '' || $confirm_password === '') {
        $error = "Please fill in all required fields.";
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        $error = "Username must be 3–60 characters using letters, numbers, underscores, dots, or hyphens.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!hash_equals($password, $confirm_password)) {
        $error = "Passwords do not match.";
    } elseif ($role === 'student' && $class_id <= 0) {
        $error = "Please select a class (Class 1 to Class 8) for the student account.";
    } else {
        $assigned_class = ($role === 'student') ? $class_id : null;

        try {
            $chk = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = ? LIMIT 1");
            $chk->bind_param("s", $username);
            $chk->execute();
            if ($chk->get_result()->fetch_assoc()) {
                $error = "That username is already taken. Please choose another.";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare(
                    "INSERT INTO users (full_name, username, password, role, class_id) VALUES (?, ?, ?, ?, ?)"
                );
                $ins->bind_param("ssssi", $full_name, $username, $hashed, $role, $assigned_class);
                $ins->execute();

                $success = "Account created for " . $username . " (" . ucfirst($role) . "). You can now sign in.";
                $full_name = "";
                $username  = "";
            }
        } catch (mysqli_sql_exception $e) {
            error_log("Register SQL Error: " . $e->getMessage());
            $error = "Unable to complete registration right now. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Arsha International Model School</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include 'includes/navbar.php'; ?>

<main class="container flex-grow-1 d-flex align-items-center justify-content-center py-4">
    <div class="card arsha-card shadow-sm w-100" style="max-width: 480px;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="section-badge mb-2">Student &amp; Admin Portal</span>
                <h3 class="fw-bold mb-1">Create Account</h3>
                <p class="text-muted small mb-0">Register a Student (Classes 1–8) or Administrator account</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success py-2 small" role="alert">
                    <?= e($success) ?>
                    <a href="login.php" class="alert-link ms-1">Go to Login</a>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="reg-role" class="form-label fw-semibold">Account Role</label>
                    <select id="reg-role" name="role" class="form-select rounded-pill px-3" onchange="toggleClassField()">
                        <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                </div>

                <div class="mb-3" id="classSelectGroup">
                    <label for="reg-class" class="form-label fw-semibold">Class (1 to 8)</label>
                    <select id="reg-class" name="class_id" class="form-select rounded-pill px-3">
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ((int)$class_id === (int)$c['id']) ? 'selected' : '' ?>>
                                <?= e($c['class_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="reg-fullname" class="form-label fw-semibold">Full Name</label>
                    <input type="text" id="reg-fullname" name="full_name" class="form-control rounded-pill px-3"
                           value="<?= e($full_name) ?>" maxlength="100" required>
                </div>

                <div class="mb-3">
                    <label for="reg-username" class="form-label fw-semibold">Username</label>
                    <input type="text" id="reg-username" name="username" class="form-control rounded-pill px-3"
                           value="<?= e($username) ?>" maxlength="60" required>
                </div>

                <div class="mb-3">
                    <label for="reg-password" class="form-label fw-semibold">Password (min 8 characters)</label>
                    <input type="password" id="reg-password" name="password" class="form-control rounded-pill px-3"
                           minlength="8" maxlength="128" required>
                </div>

                <div class="mb-4">
                    <label for="reg-confirm" class="form-label fw-semibold">Confirm Password</label>
                    <input type="password" id="reg-confirm" name="confirm_password" class="form-control rounded-pill px-3"
                           minlength="8" maxlength="128" required>
                </div>

                <button type="submit" class="btn btn-arsha w-100 py-2">Register Account</button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <span class="small text-muted">Already have an account?</span>
                <a href="login.php" class="small fw-semibold text-decoration-none ms-1" style="color:#FE5D37;">
                    Sign In Here
                </a>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
<script>
function toggleClassField() {
    const roleEl = document.getElementById('reg-role');
    const groupEl = document.getElementById('classSelectGroup');
    const classEl = document.getElementById('reg-class');
    const isStudent = roleEl.value === 'student';
    groupEl.classList.toggle('d-none', !isStudent);
    classEl.required = isStudent;
}
toggleClassField();
</script>
</body>
</html>
