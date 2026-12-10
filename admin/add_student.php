<?php
require_once '../config/security.php';
require_role('admin', '../login.php');
require_once '../config/db.php';
$base_path = '../';
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $class_id  = (int)($_POST['class_id'] ?? 0);

    if ($full_name === "" || $username === "" || $password === "" || $class_id <= 0) {
        $msg = "<div class='alert alert-danger py-2 small'>All fields are required.</div>";
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        $msg = "<div class='alert alert-danger py-2 small'>Username must be 3–60 characters (letters, numbers, _, ., -).</div>";
    } elseif (strlen($password) < 8) {
        $msg = "<div class='alert alert-danger py-2 small'>Password must be at least 8 characters long.</div>";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role, class_id) VALUES (?, ?, ?, 'student', ?)");
            $stmt->bind_param("sssi", $full_name, $username, $hashed_password, $class_id);
            $stmt->execute();
            $msg = "<div class='alert alert-success py-2 small'>Student login created for <strong>" . e($username) . "</strong>.</div>";
        } catch (mysqli_sql_exception $ex) {
            $msg = "<div class='alert alert-danger py-2 small'>Could not create student. Username may already exist.</div>";
        }
    }
}

$classes = $conn->query("SELECT * FROM classes ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Student Login — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include '../includes/navbar.php'; ?>

<main class="container flex-grow-1" style="max-width: 500px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">Create Student Login</h3>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Dashboard</a>
    </div>

    <div class="card arsha-card p-4">
        <?= $msg ?>
        <form method="POST" autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Student Name</label>
                <input type="text" name="full_name" class="form-control" maxlength="100" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Username</label>
                <input type="text" name="username" class="form-control" maxlength="60" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Password (min 8 chars)</label>
                <input type="password" name="password" class="form-control" minlength="8" maxlength="128" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Assigned Class</label>
                <select name="class_id" class="form-select" required>
                    <?php while ($c = $classes->fetch_assoc()): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['class_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-arsha w-100">Create Student Login</button>
        </form>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
</body>
</html>
