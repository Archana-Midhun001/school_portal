<?php
require_once '../config/security.php';
require_role('admin', '../login.php');
require_once '../config/db.php';
$base_path = '../';
$msg = "";

// Ensure `lesson_code` column and unique key exist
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
    error_log("Edit video schema check notice: " . $schemaEx->getMessage());
}

$lesson_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
if ($lesson_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM lessons WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $lesson_id);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();

if (!$lesson) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $class_id       = (int)($_POST['class_id'] ?? 0);
    $subject_id     = (int)($_POST['subject_id'] ?? 0);
    $chapter_number = (int)($_POST['chapter_number'] ?? 0);
    $raw_code       = trim($_POST['lesson_code'] ?? '');
    $chapter_title  = trim($_POST['chapter_title'] ?? '');
    $video_type     = ($_POST['video_type'] ?? $lesson['video_type']) === 'youtube' ? 'youtube' : 'upload';

    $lesson_code = $raw_code === ''
        ? ((string)($lesson['lesson_code'] ?? ($chapter_number . '.1')))
        : preg_replace('/\s+/', '', $raw_code);

    $new_video_path = $lesson['video_path'];
    $uploaded_abs   = null;
    $old_upload_abs = null;

    if ($class_id <= 0 || $subject_id <= 0 || $chapter_number <= 0 || $chapter_title === "") {
        $msg = "<div class='alert alert-danger py-2 small'>Class, subject, chapter number, and video title are required.</div>";
    } elseif ($lesson_code === '' || !preg_match('/^[0-9]+(?:\.[0-9]+)?$/', $lesson_code)) {
        $msg = "<div class='alert alert-danger py-2 small'>Video number must be a valid number or decimal like 1.1, 1.2, or 1.3.</div>";
    } else {
        // Check duplicate (class_id, subject_id, lesson_code) on other rows
        $dup = $conn->prepare(
            "SELECT id FROM lessons WHERE class_id = ? AND subject_id = ? AND lesson_code = ? AND id <> ? LIMIT 1"
        );
        $dup->bind_param("iisi", $class_id, $subject_id, $lesson_code, $lesson_id);
        $dup->execute();
        if ($dup->get_result()->fetch_assoc()) {
            $msg = "<div class='alert alert-danger py-2 small'>Video number <strong>" . e($lesson_code) . "</strong> is already used for this Class and Subject.</div>";
        } elseif ($video_type === 'upload') {
            $has_new_file = isset($_FILES['video_file']) && $_FILES['video_file']['error'] !== UPLOAD_ERR_NO_FILE;
            if ($has_new_file) {
                if ($_FILES['video_file']['error'] !== UPLOAD_ERR_OK) {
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
                            $new_video_path = "uploads/videos/" . $safe_name;
                            $uploaded_abs   = realpath($dest_path);
                            if (($lesson['video_type'] ?? '') === 'upload' && !empty($lesson['video_path'])) {
                                $base_uploads = realpath("../uploads/videos");
                                $cand_old = realpath("../" . $lesson['video_path']);
                                if ($base_uploads && $cand_old && strpos($cand_old, $base_uploads) === 0 && is_file($cand_old)) {
                                    $old_upload_abs = $cand_old;
                                }
                            }
                        } else {
                            $msg = "<div class='alert alert-danger py-2 small'>Failed to save replacement video file.</div>";
                        }
                    }
                }
            } elseif (($lesson['video_type'] ?? '') !== 'upload' || trim((string)$lesson['video_path']) === '') {
                $msg = "<div class='alert alert-danger py-2 small'>Please upload a video file or switch Video Source to YouTube Link.</div>";
            }
        } elseif ($video_type === 'youtube') {
            $url = trim($_POST['youtube_url'] ?? '');
            if ($url === '' && ($lesson['video_type'] ?? '') === 'youtube') {
                $new_video_path = (string)$lesson['video_path'];
            } elseif (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]{11})/', $url, $m)) {
                $new_video_path = "https://www.youtube.com/embed/" . $m[1];
                if (($lesson['video_type'] ?? '') === 'upload' && !empty($lesson['video_path'])) {
                    $base_uploads = realpath("../uploads/videos");
                    $cand_old = realpath("../" . $lesson['video_path']);
                    if ($base_uploads && $cand_old && strpos($cand_old, $base_uploads) === 0 && is_file($cand_old)) {
                        $old_upload_abs = $cand_old;
                    }
                }
            } else {
                $msg = "<div class='alert alert-danger py-2 small'>Please enter a valid YouTube video URL.</div>";
            }
        }

        if ($msg === "") {
            try {
                $upd = $conn->prepare(
                    "UPDATE lessons SET class_id = ?, subject_id = ?, chapter_number = ?, lesson_code = ?, chapter_title = ?, video_type = ?, video_path = ? WHERE id = ?"
                );
                $upd->bind_param("iiissssi", $class_id, $subject_id, $chapter_number, $lesson_code, $chapter_title, $video_type, $new_video_path, $lesson_id);
                $upd->execute();

                if ($old_upload_abs && $old_upload_abs !== $uploaded_abs && is_file($old_upload_abs)) {
                    @unlink($old_upload_abs);
                }

                $reload = $conn->prepare("SELECT * FROM lessons WHERE id = ? LIMIT 1");
                $reload->bind_param("i", $lesson_id);
                $reload->execute();
                $lesson = $reload->get_result()->fetch_assoc();

                $msg = "<div class='alert alert-success py-2 small'>Chapter video <strong>" . e($lesson_code) . "</strong> updated successfully.</div>";
            } catch (mysqli_sql_exception $ex) {
                error_log("Edit Video SQL Error: " . $ex->getMessage());
                $base_uploads = realpath("../uploads/videos");
                if ($uploaded_abs && $base_uploads && strpos($uploaded_abs, $base_uploads) === 0 && is_file($uploaded_abs)) {
                    @unlink($uploaded_abs);
                }
                if ((int)$ex->getCode() === 1062) {
                    $msg = "<div class='alert alert-danger py-2 small'>Duplicate video number detected for this Class and Subject.</div>";
                } else {
                    $msg = "<div class='alert alert-danger py-2 small'>Could not update lesson record.</div>";
                }
            }
        }
    }
}

$classes  = $conn->query("SELECT * FROM classes ORDER BY id ASC");
$subjects = $conn->query("SELECT * FROM subjects ORDER BY id ASC");
$current_type = $lesson['video_type'] ?? 'upload';
$current_yt_val = $current_type === 'youtube' ? (string)($lesson['video_path'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Chapter Video — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include '../includes/navbar.php'; ?>

<main class="container flex-grow-1" style="max-width: 820px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">Edit Chapter Video</h3>
        <div class="d-flex gap-2">
            <a href="upload_video.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">+ Upload New</a>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">&larr; Dashboard</a>
        </div>
    </div>

    <div class="card arsha-card p-4">
        <?= $msg ?>
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$lesson['id'] ?>">

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Class</label>
                    <select name="class_id" class="form-select" required>
                        <?php while ($c = $classes->fetch_assoc()): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)$lesson['class_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= e($c['class_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Subject</label>
                    <select name="subject_id" class="form-select" required>
                        <?php while ($s = $subjects->fetch_assoc()): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= (int)$lesson['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                                <?= e($s['subject_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Chapter No.</label>
                    <input type="number" name="chapter_number" class="form-control" min="1" max="100"
                           value="<?= (int)$lesson['chapter_number'] ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Video No.</label>
                    <input type="text" name="lesson_code" class="form-control"
                           value="<?= e((string)($lesson['lesson_code'] ?? ($lesson['chapter_number'] . '.1'))) ?>" placeholder="1.1">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Video / Topic Title (English / മലയാളം / हिंदी)</label>
                    <input type="text" name="chapter_title" class="form-control" maxlength="255"
                           value="<?= e((string)$lesson['chapter_title']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Video Source</label>
                    <select name="video_type" id="vType" class="form-select" onchange="toggleSrc()">
                        <option value="upload" <?= $current_type === 'upload' ? 'selected' : '' ?>>MP4 / Video File</option>
                        <option value="youtube" <?= $current_type === 'youtube' ? 'selected' : '' ?>>YouTube Link</option>
                    </select>
                </div>
            </div>

            <div class="mb-3 <?= $current_type !== 'upload' ? 'd-none' : '' ?>" id="fileBox">
                <label class="form-label fw-semibold">Replace Video File (.mp4 / .webm / .ogg)</label>
                <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/ogg">
                <?php if ($current_type === 'upload' && !empty($lesson['video_path'])): ?>
                    <div class="form-text">Current uploaded video is kept unless you select a new file above.</div>
                <?php endif; ?>
            </div>

            <div class="mb-3 <?= $current_type !== 'youtube' ? 'd-none' : '' ?>" id="ytBox">
                <label class="form-label fw-semibold">YouTube URL</label>
                <input type="url" name="youtube_url" class="form-control"
                       value="<?= e($current_yt_val) ?>" placeholder="https://www.youtube.com/watch?v=...">
            </div>

            <button type="submit" class="btn btn-arsha px-4">Save Video Changes</button>
        </form>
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
