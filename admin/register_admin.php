<?php
require_once '../config/security.php';
require_role('admin', '../login.php');
require_once '../config/db.php';

$base_path = '../';
$msg = "";
$full_name = "";
$username  = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name        = trim($_POST['full_name'] ?? '');
    $username         = strtolower(trim($_POST['username'] ?? ''));
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $username === '' || $password === '' || $confirm_password === '') {
        $msg = "<div class='alert alert-danger py-2 small'>All fields are required.</div>";
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        $msg = "<div class='alert alert-danger py-2 small'>Username must be 3–60 characters (letters, numbers, _, ., -).</div>";
    } elseif (strlen($password) < 8) {
        $msg = "<div class='alert alert-danger py-2 small'>Password must be at least 8 characters long.</div>";
    } elseif (!hash_equals($password, $confirm_password)) {
        $msg = "<div class='alert alert-danger py-2 small'>Passwords do not match.</div>";
    } else {
        try {
            $chk = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = ? LIMIT 1");
            $chk->bind_param("s", $username);
            $chk->execute();
            if ($chk->get_result()->fetch_assoc()) {
                $msg = "<div class='alert alert-danger py-2 small'>Username already exists. Please choose another.</div>";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare(
                    "INSERT INTO users (full_name, username, password, role, class_id) VALUES (?, ?, ?, 'admin', NULL)"
                );
                $stmt->bind_param("sss", $full_name, $username, $hashed);
                $stmt->execute();
                $msg = "<div class='alert alert-success py-2 small'>Admin account created for <strong>" . e($username) . "</strong>.</div>";
                $full_name = "";
                $username  = "";
            }
        } catch (mysqli_sql_exception $ex) {
            error_log("Admin Register SQL Error: " . $ex->getMessage());
            $msg = "<div class='alert alert-danger py-2 small'>Could not create admin account. Please try again.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Admin — Admin Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include '../includes/navbar.php'; ?>

<main class="container flex-grow-1" style="max-width: 520px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <span class="section-badge mb-1">Admin Registration</span>
            <h3 class="fw-bold mb-0">Register New Admin</h3>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Dashboard</a>
    </div>

    <div class="card arsha-card p-4">
        <?= $msg ?>
        <form method="POST" autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Full Name</label>
                <input type="text" name="full_name" class="form-control"
                       value="<?= e($full_name) ?>" maxlength="100" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Admin Username</label>
                <input type="text" name="username" class="form-control"
                       value="<?= e($username) ?>" maxlength="60" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Password (min 8 chars)</label>
                <input type="password" name="password" class="form-control" minlength="8" maxlength="128" required>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" minlength="8" maxlength="128" required>
            </div>
            <button type="submit" class="btn btn-arsha-dark w-100">Create Admin Account</button>
        </form>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
</body>
</html>
