<?php
require_once 'config/security.php';
require_role('student', 'login.php');
require_once 'config/db.php';
$base_path = '';

$assigned_class_id = (int)($_SESSION['class_id'] ?? 0);
if ($assigned_class_id <= 0) {
    header("Location: student_dashboard.php");
    exit;
}

$c_stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE id = ? LIMIT 1");
$c_stmt->bind_param("i", $assigned_class_id);
$c_stmt->execute();
$class = $c_stmt->get_result()->fetch_assoc();

if (!$class) {
    header("Location: student_dashboard.php");
    exit;
}

$subjects = $conn->query("SELECT * FROM subjects ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($class['class_name']) ?> — Subjects</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include 'includes/navbar.php'; ?>

<main class="container flex-grow-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <span class="section-badge mb-1"><?= e($class['class_name']) ?></span>
            <h3 class="fw-bold mb-0">Select Subject</h3>
        </div>
        <a href="student_dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; My Class</a>
    </div>

    <div class="row g-3">
        <?php while ($s = $subjects->fetch_assoc()):
            $cnt_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM lessons WHERE class_id = ? AND subject_id = ?");
            $cnt_stmt->bind_param("ii", $assigned_class_id, $s['id']);
            $cnt_stmt->execute();
            $vid_count = (int)$cnt_stmt->get_result()->fetch_assoc()['total'];
        ?>
        <div class="col-md-4">
            <div class="card arsha-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="section-badge"><?= e($s['subject_code']) ?></span>
                    <small class="text-muted"><?= $vid_count ?> Chapter(s)</small>
                </div>
                <h5 class="fw-bold mb-3"><?= e($s['subject_name']) ?></h5>
                <a href="chapters.php?subject_id=<?= (int)$s['id'] ?>"
                   class="btn btn-arsha btn-sm mt-auto align-self-start px-3">
                    View Chapters
                </a>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
