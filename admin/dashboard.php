<?php
require_once '../config/security.php';
require_role('admin', '../login.php');
require_once '../config/db.php';
$base_path = '../';
$msg = "";

if (isset($_GET['admin_deleted']) && $_GET['admin_deleted'] === '1') {
    $msg = "<div class='alert alert-success py-2 small'>Admin account deleted.</div>";
}
if (isset($_GET['student_deleted']) && $_GET['student_deleted'] === '1') {
    $msg = "<div class='alert alert-success py-2 small'>Student account deleted.</div>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_lesson_id'])) {
    verify_csrf();
    $id = (int)$_POST['delete_lesson_id'];
    $q = $conn->prepare("SELECT video_type, video_path FROM lessons WHERE id = ?");
    $q->bind_param("i", $id);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();

    if ($row && $row['video_type'] === 'upload') {
        $base_uploads = realpath(__DIR__ . '/../uploads/videos');
        $file_path    = realpath(__DIR__ . '/../' . $row['video_path']);
        if ($base_uploads && $file_path && strpos($file_path, $base_uploads) === 0 && is_file($file_path)) {
            unlink($file_path);
        }
    }

    $del = $conn->prepare("DELETE FROM lessons WHERE id = ?");
    $del->bind_param("i", $id);
    $del->execute();
    $msg = "<div class='alert alert-success py-2 small'>Chapter video deleted.</div>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student_id'])) {
    verify_csrf();
    $target_student_id = (int)$_POST['delete_student_id'];
    try {
        $del_st = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
        $del_st->bind_param("i", $target_student_id);
        $del_st->execute();
        $msg = "<div class='alert alert-success py-2 small'>Student account deleted.</div>";
    } catch (mysqli_sql_exception $ex) {
        error_log("Dashboard Delete Student Error: " . $ex->getMessage());
        $msg = "<div class='alert alert-danger py-2 small'>Could not delete student account.</div>";
    }
}


try {
    $conn->query("
        CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(150) NULL,
            phone VARCHAR(25) NULL,
            topic VARCHAR(100) NOT NULL DEFAULT 'General Inquiry',
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_contact_created (created_at)
        )
    ");
} catch (mysqli_sql_exception $ctEx) {
    error_log("Contact messages table check notice: " . $ctEx->getMessage());
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_inquiry_id'])) {
    verify_csrf();
    $inquiry_id = (int)$_POST['delete_inquiry_id'];
    try {
        $del_inq = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
        $del_inq->bind_param("i", $inquiry_id);
        $del_inq->execute();
        $msg = "<div class='alert alert-success py-2 small'>Submitted inquiry deleted.</div>";
    } catch (mysqli_sql_exception $ex) {
        error_log("Dashboard Delete Inquiry Error: " . $ex->getMessage());
        $msg = "<div class='alert alert-danger py-2 small'>Could not delete inquiry.</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin_id'])) {
    verify_csrf();
    $target_admin_id = (int)$_POST['delete_admin_id'];
    $current_user_id = (int)($_SESSION['user_id'] ?? 0);

$inquiries = $conn->query("
    SELECT id, full_name, email, phone, topic, message, created_at
    FROM contact_messages
    ORDER BY created_at DESC, id DESC
");
$inquiry_count = $inquiries ? (int)$inquiries->num_rows : 0;


    if ($target_admin_id === $current_user_id) {
        $msg = "<div class='alert alert-danger py-2 small'>You cannot delete the admin account you are currently logged into.</div>";
    } else {
        $cnt_res = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'admin'")->fetch_assoc();
        if ((int)$cnt_res['cnt'] <= 1) {
            $msg = "<div class='alert alert-danger py-2 small'>At least one admin account must remain active.</div>";
        } else {
            try {
                $del_ad = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'");
                $del_ad->bind_param("i", $target_admin_id);
                $del_ad->execute();
                $msg = "<div class='alert alert-success py-2 small'>Admin account deleted.</div>";
            } catch (mysqli_sql_exception $ex) {
                error_log("Dashboard Delete Admin Error: " . $ex->getMessage());
                $msg = "<div class='alert alert-danger py-2 small'>Could not delete admin account.</div>";
            }
        }
    }
}

$filter_class = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$search_q     = trim($_GET['q'] ?? '');
$vid_class    = isset($_GET['vid_class_id']) ? (int)$_GET['vid_class_id'] : 0;
$vid_subject  = isset($_GET['vid_subject_id']) ? (int)$_GET['vid_subject_id'] : 0;

$video_count   = (int)$conn->query("SELECT COUNT(*) AS cnt FROM lessons")->fetch_assoc()['cnt'];
$student_count = (int)$conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'student'")->fetch_assoc()['cnt'];
$admin_count   = (int)$conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'admin'")->fetch_assoc()['cnt'];

$classes_list = [];
$cls_res = $conn->query("SELECT id, class_name FROM classes ORDER BY id ASC");
while ($r = $cls_res->fetch_assoc()) {
    $classes_list[] = $r;
}

$subjects_list = [];
$sub_res = $conn->query("SELECT id, subject_name FROM subjects ORDER BY id ASC");
while ($r = $sub_res->fetch_assoc()) {
    $subjects_list[] = $r;
}

$hasCodeCol = false;
$colCheck = $conn->query("SHOW COLUMNS FROM lessons LIKE 'lesson_code'");
if ($colCheck && $colCheck->num_rows > 0) {
    $hasCodeCol = true;
}
$codeSelect = $hasCodeCol ? "l.lesson_code" : "CONCAT(l.chapter_number, '.1') AS lesson_code";
$codeOrder  = $hasCodeCol
    ? ", CAST(SUBSTRING_INDEX(l.lesson_code, '.', 1) AS UNSIGNED) ASC, CAST(SUBSTRING_INDEX(CONCAT(l.lesson_code, '.0'), '.', -1) AS UNSIGNED) ASC, l.id ASC"
    : ", l.id ASC";

$vid_sql = "
    SELECT l.id, l.chapter_number, {$codeSelect}, l.chapter_title, l.video_type, c.class_name, s.subject_name
    FROM lessons l
    JOIN classes c ON l.class_id = c.id
    JOIN subjects s ON l.subject_id = s.id
    WHERE 1=1
";
$vid_types = "";
$vid_params = [];
if ($vid_class > 0) {
    $vid_sql .= " AND l.class_id = ?";
    $vid_types .= "i";
    $vid_params[] = $vid_class;
}
if ($vid_subject > 0) {
    $vid_sql .= " AND l.subject_id = ?";
    $vid_types .= "i";
    $vid_params[] = $vid_subject;
}
$vid_sql .= " ORDER BY c.id ASC, s.id ASC, l.chapter_number ASC{$codeOrder}";

$vid_stmt = $conn->prepare($vid_sql);
if (!empty($vid_params)) {
    $vid_stmt->bind_param($vid_types, ...$vid_params);
}
$vid_stmt->execute();
$lessons = $vid_stmt->get_result();

$st_sql = "
    SELECT u.id, u.full_name, u.username, u.class_id, c.class_name
    FROM users u
    LEFT JOIN classes c ON u.class_id = c.id
    WHERE u.role = 'student'
";
$st_types = "";
$st_params = [];

if ($filter_class > 0) {
    $st_sql .= " AND u.class_id = ?";
    $st_types .= "i";
    $st_params[] = $filter_class;
}
if ($search_q !== '') {
    $st_sql .= " AND (LOWER(u.full_name) LIKE ? OR LOWER(u.username) LIKE ?)";
    $st_types .= "ss";
    $like = "%" . strtolower($search_q) . "%";
    $st_params[] = $like;
    $st_params[] = $like;
}
$st_sql .= " ORDER BY c.id ASC, u.full_name ASC";

$st_stmt = $conn->prepare($st_sql);
if (!empty($st_params)) {
    $st_stmt->bind_param($st_types, ...$st_params);
}
$st_stmt->execute();
$students = $st_stmt->get_result();

$admins = $conn->query("
    SELECT id, full_name, username, created_at
    FROM users
    WHERE role = 'admin'
    ORDER BY id ASC
");
$current_user_id = (int)($_SESSION['user_id'] ?? 0);

$inquiries = $conn->query("
    SELECT id, full_name, email, phone, topic, message, created_at
    FROM contact_messages
    ORDER BY created_at DESC, id DESC
");
$inquiry_count = $inquiries ? (int)$inquiries->num_rows : 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Arsha International Model School</title>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include '../includes/navbar.php'; ?>

<main class="container flex-grow-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <span class="section-badge mb-1">Administrator Module</span>
            <h3 class="fw-bold mb-0">Admin Dashboard</h3>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="upload_video.php" class="btn btn-arsha px-3">+ Upload Video</a>
            <a href="register_student.php" class="btn btn-arsha px-3">+ Register Student</a>
            <a href="register_admin.php" class="btn btn-arsha-dark px-3">+ Register Admin</a>
        </div>
    </div>

    <?= $msg ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card arsha-card p-3">
                <div class="text-muted small">Total Uploaded Chapter Videos</div>
                <h3 class="fw-bold mb-0" style="color:#00892a;"><?= $video_count ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card arsha-card p-3">
                <div class="text-muted small">Registered Students</div>
                <h3 class="fw-bold mb-0"><?= $student_count ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card arsha-card p-3">
                <div class="text-muted small">Registered Admins</div>
                <h3 class="fw-bold mb-0"><?= $admin_count ?></h3>
            </div>
        </div>
    </div>

    <div class="card arsha-card mb-4">
        <div class="card-header bg-white fw-bold">Uploaded Chapter Videos (Classes 1–8)</div>
        <div class="p-3 border-bottom bg-light">
            <form method="GET" class="row g-2 align-items-center">
                <?php if ($filter_class > 0): ?>
                    <input type="hidden" name="class_id" value="<?= (int)$filter_class ?>">
                <?php endif; ?>
                <?php if ($search_q !== ''): ?>
                    <input type="hidden" name="q" value="<?= e($search_q) ?>">
                <?php endif; ?>
                <div class="col-md-4">
                    <select name="vid_class_id" class="form-select form-select-sm">
                        <option value="0">All Classes (1–8)</option>
                        <?php foreach ($classes_list as $cl): ?>
                            <option value="<?= (int)$cl['id'] ?>" <?= $vid_class === (int)$cl['id'] ? 'selected' : '' ?>>
                                <?= e($cl['class_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <select name="vid_subject_id" class="form-select form-select-sm">
                        <option value="0">All Subjects</option>
                        <?php foreach ($subjects_list as $sb): ?>
                            <option value="<?= (int)$sb['id'] ?>" <?= $vid_subject === (int)$sb['id'] ? 'selected' : '' ?>>
                                <?= e($sb['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-arsha-dark flex-grow-1">Filter Videos</button>
                    <?php if ($vid_class > 0 || $vid_subject > 0): ?>
                        <a href="dashboard.php<?= ($filter_class > 0 || $search_q !== '') ? ('?class_id=' . (int)$filter_class . '&q=' . urlencode($search_q)) : '' ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Video / Chapter</th>
                        <th>Source</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($lessons->num_rows === 0): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No videos uploaded yet.</td></tr>
                <?php else: ?>
                    <?php while ($l = $lessons->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($l['class_name']) ?></td>
                            <td><?= e($l['subject_name']) ?></td>
                            <td>
                                <span class="badge me-1" style="background-color:#00892a;"><?= e($l['lesson_code']) ?></span>
                                (Ch. <?= (int)$l['chapter_number'] ?>) — <?= e($l['chapter_title']) ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e($l['video_type']) ?></span></td>
                            <td>
                                <a href="edit_video.php?id=<?= (int)$l['id'] ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3 me-1">Edit</a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this video?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_lesson_id" value="<?= (int)$l['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card arsha-card mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 fw-bold">
            <span>Registered Students</span>
            <a href="register_student.php" class="btn btn-sm btn-arsha px-3">+ Register Student</a>
        </div>
        <div class="p-3 border-bottom bg-light">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <select name="class_id" class="form-select form-select-sm">
                        <option value="0">All Classes (1–8)</option>
                        <?php foreach ($classes_list as $cl): ?>
                            <option value="<?= (int)$cl['id'] ?>" <?= $filter_class === (int)$cl['id'] ? 'selected' : '' ?>>
                                <?= e($cl['class_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <input type="text" name="q" class="form-control form-control-sm"
                           value="<?= e($search_q) ?>" placeholder="Search by student name or username...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-arsha-dark flex-grow-1">Filter</button>
                    <?php if ($filter_class > 0 || $search_q !== ''): ?>
                        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Username</th>
                        <th>Assigned Class</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($students->num_rows === 0): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">No matching students found.</td></tr>
                <?php else: ?>
                    <?php while ($st = $students->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($st['full_name']) ?></td>
                            <td><?= e($st['username']) ?></td>
                            <td><?= e($st['class_name'] ?? 'Unassigned') ?></td>
                            <td>
                                <a href="edit_student.php?id=<?= (int)$st['id'] ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                    Edit Class / Password
                                </a>
                                <form method="POST" class="d-inline ms-1" onsubmit="return confirm('Delete this student account?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_student_id" value="<?= (int)$st['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card arsha-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center fw-bold">
            <span>Registered Admins</span>
            <a href="register_admin.php" class="btn btn-sm btn-arsha-dark px-3">+ Register Admin</a>
        </div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Admin Name</th>
                        <th>Username</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($admins->num_rows === 0): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">No admins found.</td></tr>
                <?php else: ?>
                    <?php while ($ad = $admins->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($ad['full_name']) ?></td>
                            <td><?= e($ad['username']) ?></td>
                            <td><?= e($ad['created_at']) ?></td>
                            <td>
                                <a href="edit_admin.php?id=<?= (int)$ad['id'] ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                    Edit / Password
                                </a>
                                <?php if ((int)$ad['id'] !== $current_user_id && $admin_count > 1): ?>
                                    <form method="POST" class="d-inline ms-1" onsubmit="return confirm('Delete this admin account?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="delete_admin_id" value="<?= (int)$ad['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card arsha-card mt-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center fw-bold">
            <span>Submitted Contact Inquiries</span>
            <span class="badge rounded-pill text-bg-light border"><?= $inquiry_count ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Contact</th>
                        <th>Topic</th>
                        <th>Message</th>
                        <th>Received</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$inquiries || $inquiries->num_rows === 0): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No contact inquiries submitted yet.</td></tr>
                <?php else: ?>
                    <?php while ($inq = $inquiries->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($inq['full_name']) ?></td>
                            <td class="small">
                                <?php if (!empty($inq['phone'])): ?>
                                    <div><i class="bi bi-telephone me-1"></i><?= e($inq['phone']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($inq['email'])): ?>
                                    <div><i class="bi bi-envelope me-1"></i><?= e($inq['email']) ?></div>
                                <?php endif; ?>
                                <?php if (empty($inq['phone']) && empty($inq['email'])): ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= e($inq['topic']) ?></span></td>
                            <td class="small" style="max-width: 340px; white-space: pre-line;"><?= e($inq['message']) ?></td>
                            <td class="small text-nowrap"><?= e($inq['created_at']) ?></td>
                            <td>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this inquiry?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_inquiry_id" value="<?= (int)$inq['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3">Delete</button>
                                </form>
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
</body>
</html>
