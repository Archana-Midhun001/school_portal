<?php
require_once 'config/security.php';
require_once 'config/db.php';

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    http_response_code(403);
    exit("Access denied.");
}

$lesson_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($lesson_id <= 0) {
    http_response_code(400);
    exit("Invalid lesson.");
}

$stmt = $conn->prepare("SELECT class_id, video_type, video_path FROM lessons WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $lesson_id);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();

if (!$lesson || $lesson['video_type'] !== 'upload') {
    http_response_code(404);
    exit("Video not found.");
}

// Enforce class restriction for students
if ($_SESSION['role'] === 'student') {
    $assigned_class_id = (int)($_SESSION['class_id'] ?? 0);
    if ($assigned_class_id !== (int)$lesson['class_id']) {
        http_response_code(403);
        exit("You are not authorized to view this class video.");
    }
}

$base_uploads = realpath(__DIR__ . '/uploads/videos');
$full_path    = realpath(__DIR__ . '/' . $lesson['video_path']);

if (!$base_uploads || !$full_path || strpos($full_path, $base_uploads) !== 0 || !is_file($full_path)) {
    http_response_code(404);
    exit("File missing.");
}

$ext = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
$mime_map = [
    'mp4'  => 'video/mp4',
    'webm' => 'video/webm',
    'ogg'  => 'video/ogg',
];
$mime = $mime_map[$ext] ?? 'application/octet-stream';
$size = filesize($full_path);

header("Content-Type: " . $mime);
header("Accept-Ranges: bytes");
header("Cache-Control: private, max-age=3600");

$start = 0;
$end   = $size - 1;

if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $matches)) {
    $start = (int)$matches[1];
    if ($matches[2] !== '') {
        $end = min((int)$matches[2], $size - 1);
    }
    if ($start > $end || $start >= $size) {
        http_response_code(416);
        header("Content-Range: bytes */" . $size);
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes {$start}-{$end}/{$size}");
}

$length = $end - $start + 1;
header("Content-Length: " . $length);

$fp = fopen($full_path, 'rb');
fseek($fp, $start);
$buffer = 8192;
while (!feof($fp) && ($pos = ftell($fp)) <= $end) {
    if ($pos + $buffer > $end) {
        $buffer = $end - $pos + 1;
    }
    echo fread($fp, $buffer);
    flush();
}
fclose($fp);
exit;
