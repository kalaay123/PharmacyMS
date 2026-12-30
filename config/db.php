<?php
/**
 * config/db.php
 * Database connection page (PDO + MySQL).
 * Change the constants below to match your XAMPP / WAMP settings.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'pharmacy_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Session auto-expire time in seconds (300 = 5 minutes)
define('SESSION_TIMEOUT', 300);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    die('<h3 style="font-family:sans-serif;color:#b91c1c">Database connection failed.</h3>
         <p style="font-family:sans-serif">Import <b>database/pharmacy_db.sql</b> first and check <b>config/db.php</b>.</p>');
}
