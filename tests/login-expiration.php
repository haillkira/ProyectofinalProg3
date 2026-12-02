<?php

/** Prueba de regresión CLI: verifica UTC y que intentos expirados permitan volver a iniciar el proceso de login. */
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__.'/../app/bootstrap.php';
$base = getenv('CMS_TEST_URL') ?: 'http://localhost:8000';
$q = $pdo->prepare('SELECT @@session.time_zone');
$q->execute();
if ($q->fetchColumn() !== '+00:00') {
    throw new RuntimeException('La conexión debe normalizar timestamps a UTC.');
}
echo "OK Conexión PDO normalizada a UTC\n";
$email = 'expired-'.bin2hex(random_bytes(8)).'@example.test';
$key = hash('sha256', $email);
$cookie = tempnam(sys_get_temp_dir(), 'cms-test-');
try {
    $q = $pdo->prepare('INSERT INTO login_attempts(identity_key,attempted_at) VALUES (?,?)');
    for ($i = 0;$i < 5;$i++) {
        $q->execute([$key,gmdate('Y-m-d H:i:s', time() - 1200)]);
    }
    $curl = curl_init($base.'/index.php?r=login');
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true,CURLOPT_COOKIEJAR => $cookie,CURLOPT_COOKIEFILE => $cookie,CURLOPT_TIMEOUT => 15]);
    $body = curl_exec($curl);
    if (!is_string($body) || !preg_match('/name="csrf" value="([^"]+)"/', $body, $match)) {
        throw new RuntimeException('No se pudo obtener CSRF para la prueba.');
    }
    curl_setopt_array($curl, [CURLOPT_POST => true,CURLOPT_POSTFIELDS => http_build_query(['csrf' => $match[1],'email' => $email,'password' => 'ClaveIncorrectaCMS2026!'])]);
    $body = curl_exec($curl);
    if (curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200 || !str_contains((string)$body, 'Correo o contraseña incorrectos')) {
        throw new RuntimeException('Los intentos de hace 20 minutos deben haber expirado.');
    }
    echo "OK Intentos de login expirados quedan fuera del límite de 15 minutos\n";
    curl_close($curl);
} finally {
    $q = $pdo->prepare('DELETE FROM login_attempts WHERE identity_key=?');
    $q->execute([$key]);
    unlink($cookie);
}
