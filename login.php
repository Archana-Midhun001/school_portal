<?php
require_once 'config/security.php';
require_once 'config/db.php';

$base_path = '';
$error = "";

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? "admin/dashboard.php" : "student_dashboard.php"));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } else {
        try {
            // Brute-force check: max 5 failed attempts in last 15 minutes
            $chk = $conn->prepare(
                "SELECT COUNT(*) AS attempts FROM login_attempts
                 WHERE ip_address = ? AND username = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)"
            );
            $chk->bind_param("ss", $ip, $username);
            $chk->execute();
            $attempts = (int)$chk->get_result()->fetch_assoc()['attempts'];

            if ($attempts >= 5) {
                $error = "Too many failed login attempts. Please wait 15 minutes and try again.";
            } else {
                $stmt = $conn->prepare(
                    "SELECT id, full_name, username, password, role, class_id
                     FROM users
                     WHERE LOWER(username) = ?
                     LIMIT 1"
                );
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();

                if ($user && is_string($user['password']) && password_verify($password, $user['password'])) {
                    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $upd->bind_param("si", $newHash, $user['id']);
                        $upd->execute();
                    }

                    $clr = $conn->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND username = ?");
                    $clr->bind_param("ss", $ip, $username);
                    $clr->execute();

                    session_regenerate_id(true);
                    $_SESSION['user_id']       = (int)$user['id'];
                    $_SESSION['full_name']     = $user['full_name'];
                    $_SESSION['role']          = $user['role'];
                    $_SESSION['class_id']      = $user['class_id'] !== null ? (int)$user['class_id'] : null;
                    $_SESSION['last_activity'] = time();
                    $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

                    $redirect = ($user['role'] === 'admin') ? "admin/dashboard.php" : "student_dashboard.php";
                    header("Location: " . $redirect);
                    exit;
                }

                $ins = $conn->prepare("INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)");
                $ins->bind_param("ss", $ip, $username);
                $ins->execute();

                $error = "Invalid username or password.";
            }
        } catch (mysqli_sql_exception $e) {
            error_log("Login SQL Error: " . $e->getMessage());
            $error = "Unable to process login right now. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Login — Arsha International Model School</title>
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
    <div class="card arsha-card shadow-sm w-100" style="max-width: 420px;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="section-badge mb-2">Student &amp; Admin Portal</span>
                <h3 class="fw-bold mb-1">Dashboard Login</h3>
                <p class="text-muted small mb-0">Enter your username and password to continue</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="login-username" class="form-label fw-semibold">Username</label>
                    <input type="text" id="login-username" name="username" class="form-control rounded-pill px-3" maxlength="60" required autofocus>
                </div>
                <div class="mb-4">
                    <label for="login-password" class="form-label fw-semibold">Password</label>
                    <input type="password" id="login-password" name="password" class="form-control rounded-pill px-3" maxlength="128" required>
                </div>
                <button type="submit" class="btn btn-arsha w-100 py-2">Sign In to Dashboard</button>
            </form>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
