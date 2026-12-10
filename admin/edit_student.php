<?php
require_once '../config/security.php';
require_role('admin', '../login.php');
require_once '../config/db.php';
$base_path = '../';

$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($student_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? 'update';

    if ($action === 'delete') {
        try {
            $del = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
            $del->bind_param("i", $student_id);
            $del->execute();
            header("Location: dashboard.php?student_deleted=1");
            exit;
        } catch (mysqli_sql_exception $ex) {
            error_log("Delete Student SQL Error: " . $ex->getMessage());
            $msg = "<div class='alert alert-danger py-2 small'>Could not delete student account.</div>";
        }
    } else {
        $full_name    = trim($_POST['full_name'] ?? '');
        $username     = strtolower(trim($_POST['username'] ?? ''));
        $class_id     = (int)($_POST['class_id'] ?? 0);
        $new_password = $_POST['new_password'] ?? '';

        if ($full_name === "" || $username === "" || $class_id <= 0) {
            $msg = "<div class='alert alert-danger py-2 small'>Name, username, and class are required.</div>";
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
            $msg = "<div class='alert alert-danger py-2 small'>Username must be 3–60 valid characters.</div>";
        } elseif ($new_password !== "" && strlen($new_password) < 8) {
            $msg = "<div class='alert alert-danger py-2 small'>New password must be at least 8 characters.</div>";
        } else {
            try {
                if ($new_password !== "") {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare(
                        "UPDATE users SET full_name = ?, username = ?, class_id = ?, password = ? WHERE id = ? AND role = 'student'"
                    );
                    $stmt->bind_param("ssisi", $full_name, $username, $class_id, $hashed, $student_id);
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE users SET full_name = ?, username = ?, class_id = ? WHERE id = ? AND role = 'student'"
                    );
                    $stmt->bind_param("ssii", $full_name, $username, $class_id, $student_id);
                }
                $stmt->execute();
                $msg = "<div class='alert alert-success py-2 small'>Student updated" . ($new_password !== "" ? " and password reset." : ".") . "</div>";
            } catch (mysqli_sql_exception $ex) {
                $msg = "<div class='alert alert-danger py-2 small'>Could not update student. Username may already be in use.</div>";
            }
        }
    }
}

$st_stmt = $conn->prepare("SELECT id, full_name, username, class_id FROM users WHERE id = ? AND role = 'student' LIMIT 1");
$st_stmt->bind_param("i", $student_id);
$st_stmt->execute();
$student = $st_stmt->get_result()->fetch_assoc();

if (!$student) {
    header("Location: dashboard.php");
    exit;
}

$classes = $conn->query("SELECT * FROM classes ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include '../includes/navbar.php'; ?>

<main class="container flex-grow-1" style="max-width: 500px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">Edit Student</h3>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Dashboard</a>
    </div>

    <div class="card arsha-card p-4">
        <?= $msg ?>
        <form method="POST" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <div class="mb-3">
                <label class="form-label fw-semibold">Student Name</label>
                <input type="text" name="full_name" class="form-control"
                       value="<?= e($student['full_name']) ?>" maxlength="100" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Username</label>
                <input type="text" name="username" class="form-control"
                       value="<?= e($student['username']) ?>" maxlength="60" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Assigned Class</label>
                <select name="class_id" class="form-select" required>
                    <?php while ($c = $classes->fetch_assoc()): ?>
                        <option value="<?= (int)$c['id'] ?>"
                            <?= ((int)$student['class_id'] === (int)$c['id']) ? 'selected' : '' ?>>
                            <?= e($c['class_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">New Password (Reset)</label>
                <input type="password" name="new_password" class="form-control" minlength="8" maxlength="128"
                       placeholder="Leave blank to keep current password">
            </div>
            <button type="submit" class="btn btn-arsha w-100">Save Changes</button>
        </form>

        <hr class="my-4">
        <form method="POST" onsubmit="return confirm('Delete this student account permanently?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn btn-outline-danger w-100 rounded-pill">
                Delete Student Account
            </button>
        </form>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
</body>
</html>
