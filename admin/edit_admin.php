<?php
require_once '../config/security.php';
require_role('admin', '../login.php');
require_once '../config/db.php';

$base_path = '../';
$admin_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($admin_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? 'update';

    if ($action === 'delete') {
        if ($admin_id === (int)($_SESSION['user_id'] ?? 0)) {
            $msg = "<div class='alert alert-danger py-2 small'>You cannot delete the admin account you are currently logged into.</div>";
        } else {
            $cnt_res = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'admin'")->fetch_assoc();
            if ((int)$cnt_res['cnt'] <= 1) {
                $msg = "<div class='alert alert-danger py-2 small'>At least one admin account must remain active.</div>";
            } else {
                try {
                    $del = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'");
                    $del->bind_param("i", $admin_id);
                    $del->execute();
                    header("Location: dashboard.php?admin_deleted=1");
                    exit;
                } catch (mysqli_sql_exception $ex) {
                    error_log("Delete Admin SQL Error: " . $ex->getMessage());
                    $msg = "<div class='alert alert-danger py-2 small'>Unable to delete admin account.</div>";
                }
            }
        }
    } else {
        $full_name    = trim($_POST['full_name'] ?? '');
        $username     = strtolower(trim($_POST['username'] ?? ''));
        $new_password = $_POST['new_password'] ?? '';

        if ($full_name === '' || $username === '') {
            $msg = "<div class='alert alert-danger py-2 small'>Full name and username are required.</div>";
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
            $msg = "<div class='alert alert-danger py-2 small'>Username must be 3–60 characters (letters, numbers, _, ., -).</div>";
        } elseif ($new_password !== '' && strlen($new_password) < 8) {
            $msg = "<div class='alert alert-danger py-2 small'>New password must be at least 8 characters.</div>";
        } else {
            try {
                if ($new_password !== '') {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare(
                        "UPDATE users SET full_name = ?, username = ?, password = ? WHERE id = ? AND role = 'admin'"
                    );
                    $stmt->bind_param("sssi", $full_name, $username, $hashed, $admin_id);
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE users SET full_name = ?, username = ? WHERE id = ? AND role = 'admin'"
                    );
                    $stmt->bind_param("ssi", $full_name, $username, $admin_id);
                }
                $stmt->execute();

                if ($admin_id === (int)($_SESSION['user_id'] ?? 0)) {
                    $_SESSION['full_name'] = $full_name;
                }

                $msg = "<div class='alert alert-success py-2 small'>Admin account updated" . ($new_password !== '' ? " and password reset." : ".") . "</div>";
            } catch (mysqli_sql_exception $ex) {
                error_log("Update Admin SQL Error: " . $ex->getMessage());
                $msg = "<div class='alert alert-danger py-2 small'>Could not update admin. Username may already be in use.</div>";
            }
        }
    }
}

$ad_stmt = $conn->prepare("SELECT id, full_name, username FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
$ad_stmt->bind_param("i", $admin_id);
$ad_stmt->execute();
$admin = $ad_stmt->get_result()->fetch_assoc();

if (!$admin) {
    header("Location: dashboard.php");
    exit;
}

$is_self = ($admin_id === (int)($_SESSION['user_id'] ?? 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Admin — Admin Dashboard</title>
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
            <span class="section-badge mb-1">Admin Account</span>
            <h3 class="fw-bold mb-0">Edit Admin</h3>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Dashboard</a>
    </div>

    <div class="card arsha-card p-4">
        <?= $msg ?>
        <form method="POST" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <div class="mb-3">
                <label class="form-label fw-semibold">Full Name</label>
                <input type="text" name="full_name" class="form-control"
                       value="<?= e($admin['full_name']) ?>" maxlength="100" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Admin Username</label>
                <input type="text" name="username" class="form-control"
                       value="<?= e($admin['username']) ?>" maxlength="60" required>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">New Password (Reset)</label>
                <input type="password" name="new_password" class="form-control" minlength="8" maxlength="128"
                       placeholder="Leave blank to keep current password">
            </div>
            <button type="submit" class="btn btn-arsha-dark w-100">Save Admin Changes</button>
        </form>

        <?php if (!$is_self): ?>
            <hr class="my-4">
            <form method="POST" onsubmit="return confirm('Delete this admin account permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-outline-danger w-100 rounded-pill">
                    Delete Admin Account
                </button>
            </form>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
</body>
</html>
