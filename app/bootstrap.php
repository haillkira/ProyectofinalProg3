<?php

// Inicializa configuración, PDO, sesión y carga automática para las peticiones del CMS.
declare(strict_types=1);
$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set('America/Santo_Domingo');
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . str_replace('App\\', '', $class);
    $file = str_replace('\\', '/', $file) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
require __DIR__ . '/helpers.php';
$pdo = new PDO($config['dsn'], $config['db_user'], $config['db_password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$pdo->prepare("SET time_zone = '+00:00'")->execute();
if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('inmobiliaria_cms');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $config['secure_cookie'], 'path' => '/']);
    session_start();
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; script-src 'self'; style-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store');
}
