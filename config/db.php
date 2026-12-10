<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$defaults = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'arsha_school_db',
];

$local_file = __DIR__ . '/local.php';
$local_cfg  = is_file($local_file) ? require $local_file : [];
if (!is_array($local_cfg)) {
    $local_cfg = [];
}

$host = getenv('ARSHA_DB_HOST') ?: ($local_cfg['host'] ?? $defaults['host']);
$user = getenv('ARSHA_DB_USER') ?: ($local_cfg['user'] ?? $defaults['user']);
$pass = getenv('ARSHA_DB_PASS') !== false ? getenv('ARSHA_DB_PASS') : ($local_cfg['pass'] ?? $defaults['pass']);
$dbname = getenv('ARSHA_DB_NAME') ?: ($local_cfg['name'] ?? $defaults['name']);

try {
    $conn = new mysqli($host, $user, $pass, $dbname);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log("DB Connection Error: " . $e->getMessage());
    http_response_code(500);
    die("Service temporarily unavailable. Please try again later.");
}
