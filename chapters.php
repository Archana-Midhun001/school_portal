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

$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 1;

$sub_stmt = $conn->prepare("SELECT subject_name FROM subjects WHERE id = ? LIMIT 1");
$sub_stmt->bind_param("i", $subject_id);
$sub_stmt->execute();
$subject = $sub_stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT * FROM lessons WHERE class_id = ? AND subject_id = ? ORDER BY chapter_number ASC");
$stmt->bind_param("ii", $assigned_class_id, $subject_id);
$stmt->execute();
$lessons = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($subject['subject_name'] ?? 'Subject') ?> — Chapter Videos</title>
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
            <span class="section-badge mb-1"><?= e($subject['subject_name'] ?? 'Subject') ?></span>
            <h3 class="fw-bold mb-0">Chapter-Wise Video Classes</h3>
        </div>
        <a href="subjects.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            &larr; Back to Subjects
        </a>
    </div>

    <?php if ($lessons->num_rows === 0): ?>
        <div class="alert alert-info">No videos uploaded for this subject yet.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php while ($row = $lessons->fetch_assoc()): ?>
            <div class="col-md-6">
                <div class="card arsha-card h-100 overflow-hidden">
                    <div class="card-header bg-white fw-bold py-3">
                        Chapter <?= (int)$row['chapter_number'] ?>: <?= e($row['chapter_title']) ?>
                    </div>
                    <div class="card-body">
                        <?php if ($row['video_type'] === 'upload'): ?>
                            <video width="100%" height="260" controls controlsList="nodownload" class="rounded bg-dark">
                                <source src="stream_video.php?id=<?= (int)$row['id'] ?>" type="video/mp4">
                            </video>
                        <?php else: ?>
                            <div class="ratio ratio-16x9">
                                <iframe src="<?= e($row['video_path']) ?>" allowfullscreen></iframe>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
