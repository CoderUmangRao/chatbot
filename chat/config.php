<?php
// ═══════════════════════════════════════
// DATABASE CONFIG
// ═══════════════════════════════════════
date_default_timezone_set('Asia/Kolkata');
define('DB_HOST', 'localhost');
define('DB_NAME', 'u309611931_mdw_live_chatt');
define('DB_USER', 'u309611931_mdw_live_chatt');
define('DB_PASS', 'Landing_livechat1');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}