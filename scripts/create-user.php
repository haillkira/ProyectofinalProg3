<?php

// Crea cuentas por consola con contraseña tomada del entorno, sin exponerla en argumentos ni almacenarla en texto plano.
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__.'/../app/bootstrap.php';
[$script,$email,$name,$role] = array_pad($argv, 4, '');
$password = getenv('CMS_USER_PASSWORD') ?: '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) < 2 || mb_strlen($name) > 100 || !in_array($role, ['admin','editor'], true) || strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Uso: define CMS_USER_PASSWORD (12–72 bytes) y ejecuta php scripts/create-user.php correo nombre admin|editor\n");
    exit(1);
}
$q = $pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES (?,?,?,?)');
$q->execute([$name,strtolower($email),password_hash($password, PASSWORD_BCRYPT),$role]);
echo "Usuario creado.\n";
