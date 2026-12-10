<?php
// Copy this file to config/local.php or set environment variables in production.
return [
    'host' => getenv('ARSHA_DB_HOST') ?: 'localhost',
    'user' => getenv('ARSHA_DB_USER') ?: 'root',
    'pass' => getenv('ARSHA_DB_PASS') ?: '',
    'name' => getenv('ARSHA_DB_NAME') ?: 'arsha_school_db',
];
