<?php
ini_set('display_errors', '0');
$config = __DIR__ . '/../config.php';
if (!is_file($config)) {
    http_response_code(503);
    exit('The portfolio is temporarily unavailable.');
}
require_once $config;

// Existing XAMPP installations may already start the session in config.php.
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => (defined('PORTFOLIO_SECURE_COOKIES') && PORTFOLIO_SECURE_COOKIES)
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
    ]);
    session_start();
}

// XAMPP applications on localhost can share a PHP session cookie and session files.
define('PORTFOLIO_ADMIN_KEY', 'portfolio_admin_' . hash('sha256', __DIR__ . '|' . DB_HOST . '|' . DB_NAME));

function getConnection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements
            ]);
        } catch (PDOException $e) {
            error_log('Portfolio database connection failed.');
            http_response_code(503);
            exit('The portfolio is temporarily unavailable.');
        }
    }
    return $pdo;
}
