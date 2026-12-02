<?php

// Actualización CLI aditiva y repetible: solo crea la tabla de imágenes sin cambiar publicaciones existentes.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';
$sql = file_get_contents(__DIR__ . '/../database/002_property_images.sql');
$pdo->prepare($sql)->execute();
echo "Tabla de imágenes preparada. Las propiedades y categorías existentes se conservan.\n";
if (!extension_loaded('gd')) {
    echo "Reinicia con scripts/iniciar.ps1 para habilitar GD de XAMPP en el servidor de fotografias.\n";
}
