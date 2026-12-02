<?php

// Devuelve configuración desde variables de entorno y ajustes locales fuera de public/.
$config = [
    'image_dir' => getenv('IMAGE_DIR') ?: dirname(__DIR__) . '/storage/property-images',
    'dsn' => getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=inmobiliaria_prog3;charset=utf8mb4',
    'db_user' => getenv('DB_USER') ?: 'root',
    'db_password' => getenv('DB_PASSWORD') ?: '',
    'secure_cookie' => getenv('SESSION_SECURE_COOKIE') === 'true',
    'laravel_url' => getenv('LARAVEL_URL') ?: 'http://localhost:8001',
];
$local = __DIR__ . '/local.php';
return is_file($local) ? array_replace($config, require $local) : $config;
