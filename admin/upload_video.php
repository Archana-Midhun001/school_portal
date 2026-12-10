<?php
require_once '../config/security.php';
require_role('admin', '../login.php');
require_once '../config/db.php';
$base_path = '../';
$msg = "";

// Ensure `lesson_code` column exists and unique key allows multiple videos per chapter (e.g., 1.1, 1.2, 1.3)
try {
    $colRes = $conn->query("SHOW COLUMNS FROM lessons LIKE 'lesson_code'");
    if ($colRes && $colRes->num_rows === 0) {
        $conn->query("ALTER TABLE lessons ADD COLUMN lesson_code VARCHAR(20) NOT NULL DEFAULT '1.1' AFTER chapter_number");
        $conn->query("UPDATE lessons SET lesson_code = CONCAT(chapter_number, '.1') WHERE lesson_code = '' OR lesson_code = '1.1'");
    }
    $idxRes = $conn->query("SHOW INDEX FROM lessons WHERE Key_name = 'uq_class_subject_chapter'");
    if ($idxRes && $idxRes->num_rows > 0) {
        $conn->query("ALTER TABLE lessons DROP INDEX uq_class_subject_chapter");
    }
    $uqRes = $conn->query("SHOW INDEX FROM lessons WHERE Key_name = 'uq_class_subject_lesson_code'");
    if ($uqRes && $uqRes->num_rows === 0) {
        $conn->query("ALTER TABLE lessons ADD UNIQUE KEY uq_class_subject_lesson_code (class_id, subject_id, lesson_code)");
    }
} catch (mysqli_sql_exception $schemaEx) {
    error_log("Lesson schema check notice: " . $schemaEx->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $class_id       = (int)($_POST['class_id'] ?? 0);
    $subject_id     = (int)($_POST['subject_id'] ?? 0);
    $chapter_number = (int)($_POST['chapter_number'] ?? 0);
    $raw_code       = trim($_POST['lesson_code'] ?? '');
    $chapter_title  = trim($_POST['chapter_title'] ?? '');
    $video_type     = ($_POST['video_type'] ?? '') === 'youtube' ? 'youtube' : 'upload';
    $video_path     = "";
    $uploaded_abs   = null;

    // Normalize or default lesson_code (e.g., "1.1", "1.2", "1.3")
    if ($raw_code === '' && $chapter_number > 0) {
        $cntStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM lessons WHERE class_id = ? AND subject_id = ? AND chapter_number = ?");
        $cntStmt->bind_param("iii", $class_id, $subject_id, $chapter_number);
        $cntStmt->execute();
        $nextSub = ((int)($cntStmt->get_result()->fetch_assoc()['cnt'] ?? 0)) + 1;
        $lesson_code = $chapter_number . '.' . $nextSub;
    } else {
        $lesson_code = preg_replace('/\s+/', '', $raw_code);
    }

    if ($class_id <= 0 || $subject_id <= 0 || $chapter_number <= 0 || $chapter_title === "") {
        $msg = "<div class='alert alert-danger py-2 small'>Class, subject, chapter number, and video title are required.</div>";
    } elseif ($lesson_code === '' || !preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $lesson_code)) {
        $msg = "<div class='alert alert-danger py-2 small'>Lesson code must be a valid number or decimal like 1.1, 1.2, or 1.3.</div>";
    } else {
        // Check duplicate (class_id, subject_id, lesson_code)
        $dup = $conn->prepare(
            "SELECT id FROM lessons WHERE class_id = ? AND subject_id = ? AND lesson_code = ? LIMIT 1"
        );
        $dup->bind_param("iis", $class_id, $subject_id, $lesson_code);
        $dup->execute();
        if ($dup->get_result()->fetch_assoc()) {
            $msg = "<div class='alert alert-danger py-2 small'>Video/Lesson code <strong>" . e($lesson_code) . "</strong> already exists for this Class and Subject. Use another code like 1.2 or 1.3.</div>";
        } elseif ($video_type === 'upload') {
            if (!isset($_FILES['video_file']) || $_FILES['video_file']['error'] !== UPLOAD_ERR_OK) {
                $msg = "<div class='alert alert-danger py-2 small'>Please select a valid video file.</div>";
            } else {
                $tmp_name = $_FILES['video_file']['tmp_name'];
                $ext      = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime  = $finfo->file($tmp_name);
                $allowed_mimes = ['video/mp4', 'video/webm', 'video/ogg', 'application/ogg'];
                $allowed_exts  = ['mp4', 'webm', 'ogg'];

                if (!in_array($ext, $allowed_exts, true) || !in_array($mime, $allowed_mimes, true)) {
                    $msg = "<div class='alert alert-danger py-2 small'>Invalid video format. Only MP4, WebM, or OGG files are allowed.</div>";
                } else {
                    $dir = "../uploads/videos/";
                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    $safe_name = bin2hex(random_bytes(16)) . "." . $ext;
                    $dest_path = $dir . $safe_name;
                    if (move_uploaded_file($tmp_name, $dest_path)) {
                        $video_path   = "uploads/videos/" . $safe_name;
                        $uploaded_abs = realpath($dest_path);
                    } else {
                        $msg = "<div class='alert alert-danger py-2 small'>Failed to save uploaded video.</div>";
                    }
                }
            }
        } elseif ($video_type === 'youtube') {
            $url = trim($_POST['youtube_url'] ?? '');
            if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]{11})/', $url, $m)) {
                $video_path = "https://www.youtube.com/embed/" . $m[1];
            } else {
                $msg = "<div class='alert alert-danger py-2 small'>Please enter a valid YouTube video URL.</div>";
            }
        }

        if ($video_path !== "" && $msg === "") {
            try {
                $stmt = $conn->prepare(
                    "INSERT INTO lessons (class_id, subject_id, chapter_number, lesson_code, chapter_title, video_type, video_path) VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("iiissss", $class_id, $subject_id, $chapter_number, $lesson_code, $chapter_title, $video_type, $video_path);
                $stmt->execute();
                $msg = "<div class='alert alert-success py-2 small'>Video <strong>" . e($lesson_code) . "</strong> (Chapter " . (int)$chapter_number . ") uploaded successfully.</div>";
            } catch (mysqli_sql_exception $ex) {
                error_log("Upload Video SQL Error: " . $ex->getMessage());
                $base_uploads = realpath("../uploads/videos");
                if ($uploaded_abs && $base_uploads && strpos($uploaded_abs, $base_uploads) === 0 && is_file($uploaded_abs)) {
                    @unlink($uploaded_abs);
                }
                if ((int)$ex->getCode() === 1062) {
                    $msg = "<div class='alert alert-danger py-2 small'>Duplicate video code detected for this Class and Subject.</div>";
                } else {
                    $msg = "<div class='alert alert-danger py-2 small'>Could not save lesson record. Uploaded file was cleaned up.</div>";
                }
            }
        }
    }
}

$classes  = $conn->query("SELECT * FROM classes ORDER BY id ASC");
$subjects = $conn->query("SELECT * FROM subjects ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Chapter Video — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include '../includes/navbar.php'; ?>

<main class="container flex-grow-1" style="max-width: 820px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">Upload Class, Subject &amp; Chapter Video</h3>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Dashboard</a>
    </div>

    <div class="card arsha-card p-4">
        <?= $msg ?>
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Class</label>
                    <select name="class_id" class="form-select" required>
                        <?php while ($c = $classes->fetch_assoc()): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['class_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Subject</label>
                    <select name="subject_id" class="form-select" required>
                        <?php while ($s = $subjects->fetch_assoc()): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['subject_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Chapter No.</label>
                    <input type="number" id="chapNum" name="chapter_number" class="form-control" min="1" max="100" value="1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Video No.</label>
                    <input type="text" id="lessonCode" name="lesson_code" class="form-control" placeholder="1.1">
                </div>
            </div>
            <div class="form-text mb-3">
                Add multiple videos under Chapter 1 using codes like <code>1.1</code>, <code>1.2</code>, <code>1.3</code> (or leave Video No. blank to auto-assign).
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Video / Topic Title (English / മലയാളം / हिंदी)</label>
                    <input type="text" name="chapter_title" class="form-control" maxlength="255" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Video Source</label>
                    <select name="video_type" id="vType" class="form-select" onchange="toggleSrc()">
                        <option value="upload">MP4 / Video File</option>
                        <option value="youtube">YouTube Link</option>
                    </select>
                </div>
            </div>

            <div class="mb-3" id="fileBox">
                <label class="form-label fw-semibold">Video File (.mp4 / .webm / .ogg)</label>
                <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/ogg">
            </div>

            <div class="mb-3 d-none" id="ytBox">
                <label class="form-label fw-semibold">YouTube URL</label>
                <input type="url" name="youtube_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
            </div>

            <button type="submit" class="btn btn-arsha px-4">Publish Chapter Video</button>
        </form>
    </div>
<?php
$existing_lessons = $conn->query("
    SELECT l.id, l.chapter_number, l.lesson_code, l.chapter_title, l.video_type, c.class_name, s.subject_name
    FROM lessons l
    JOIN classes c ON l.class_id = c.id
    JOIN subjects s ON l.subject_id = s.id
    ORDER BY c.id ASC, s.id ASC, l.chapter_number ASC, l.id ASC
");
?>
    <div class="card arsha-card mt-4">
        <div class="card-header bg-white fw-bold">Manage / Edit Uploaded Videos</div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Video</th>
                        <th>Source</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$existing_lessons || $existing_lessons->num_rows === 0): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No videos uploaded yet.</td></tr>
                <?php else: ?>
                    <?php while ($exL = $existing_lessons->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($exL['class_name']) ?></td>
                            <td><?= e($exL['subject_name']) ?></td>
                            <td>
                                <span class="badge me-1" style="background-color:#00892a;"><?= e($exL['lesson_code'] ?? ($exL['chapter_number'] . '.1')) ?></span>
                                <?= e($exL['chapter_title']) ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e($exL['video_type']) ?></span></td>
                            <td>
                                <a href="edit_video.php?id=<?= (int)$exL['id'] ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">Edit</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php include '../includes/footer.php'; ?>
<script>
function toggleSrc() {
    const t = document.getElementById('vType').value;
    document.getElementById('fileBox').classList.toggle('d-none', t !== 'upload');
    document.getElementById('ytBox').classList.toggle('d-none', t !== 'youtube');
}
</script>
</body>
</html>
