<?php
require_once 'config/security.php';
require_role('student', 'login.php');
require_once 'config/db.php';
$base_path = '';

$assigned_class_id = (int)($_SESSION['class_id'] ?? 0);

$stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $assigned_class_id);
$stmt->execute();
$class = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard — Arsha International Model School</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include 'includes/navbar.php'; ?>

<main class="container flex-grow-1">
    <span class="section-badge mb-1">Student Module</span>
    <h3 class="fw-bold mb-4">Student Dashboard — Your Class</h3>

    <?php if (!$class): ?>
        <div class="alert alert-warning">
            No class is assigned to your account yet. Please contact the school administrator.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-md-5 col-lg-4">
                <div class="card arsha-card text-center p-4 h-100">
                    <span class="section-badge align-self-center mb-3">Enrolled Class</span>
                    <h2 class="fw-bold mb-2" style="color:#FE5D37;"><?= e($class['class_name']) ?></h2>
                    <p class="text-muted small mb-4">
                        Access English, Malayalam, Hindi, General Science, Social Science, Mathematics &amp; Computer Science.
                    </p>
                    <a href="subjects.php" class="btn btn-arsha mt-auto">
                        View Subjects <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
