<?php

// Comprueba el PHP CLI que utilizarán XAMPP y los scripts antes de modificar la base.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
$errors = [];
if (PHP_VERSION_ID < 80200) {
    $errors[] = 'Se requiere PHP 8.2 o superior.';
}
foreach (['pdo_mysql','mbstring','openssl','fileinfo','dom','tokenizer','xml','ctype','session'] as $extension) {
    if (!extension_loaded($extension)) {
        $errors[] = 'Activa la extensión '.$extension.' en php.ini.';
    }
}
if ($errors) {
    fwrite(STDERR, implode(PHP_EOL, $errors).PHP_EOL);
    exit(1);
}
echo 'Entorno PHP '.PHP_VERSION.' compatible.'.PHP_EOL;
