<?php

// Instalador CLI idempotente: crea esquema y, opcionalmente, datos académicos de demostración.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';
$schema = file_get_contents(__DIR__.'/../database/schema.sql');
foreach (explode(';', $schema) as $sql) {
    if (trim($sql) !== '') {
        $pdo->prepare($sql)->execute();
    }
}
$pdo->prepare(file_get_contents(__DIR__ . '/../database/002_property_images.sql'))->execute();
if (in_array('--demo', $argv, true)) {
    $pdo->beginTransaction();
    try {
        $accounts = [['Administrador','admin@inmobiliaria.test','AdminCMS2026!','admin'],['Editor','editor@inmobiliaria.test','EditorCMS2026!','editor']];
        foreach ($accounts as [$name,$email,$password,$role]) {
            $q = $pdo->prepare('SELECT id FROM users WHERE email=?');
            $q->execute([$email]);
            if (!$q->fetchColumn()) {
                $q = $pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES (?,?,?,?)');
                $q->execute([$name,$email,password_hash($password, PASSWORD_BCRYPT),$role]);
            }
        }
        foreach (['Casa','Apartamento'] as $name) {
            $q = $pdo->prepare('SELECT id FROM categories WHERE name=?');
            $q->execute([$name]);
            if (!$q->fetchColumn()) {
                $q = $pdo->prepare('INSERT INTO categories(name) VALUES (?)');
                $q->execute([$name]);
            }
        }
        $q = $pdo->prepare('SELECT COUNT(*) FROM properties');
        $q->execute();
        if ((int)$q->fetchColumn() === 0) {
            $q = $pdo->prepare('SELECT id FROM users WHERE email=?');
            $q->execute(['editor@inmobiliaria.test']);
            $owner = (int)$q->fetchColumn();
            $types = [];
            foreach (['Casa','Apartamento'] as $name) {
                $q = $pdo->prepare('SELECT id FROM categories WHERE name=?');
                $q->execute([$name]);
                $types[$name] = (int)$q->fetchColumn();
            }
            $items = [['Casa familiar con patio','Nagua',26000,'Casa'],['Apartamento cerca de la universidad','Santiago',18000,'Apartamento'],['Casa con terraza tropical','Samaná',32000,'Casa'],['Apartamento iluminado en Los Jardines','Santiago',22000,'Apartamento'],['Casa tranquila en San José de Matanzas','Nagua',21000,'Casa'],['Apartamento de dos habitaciones','Santo Domingo',28000,'Apartamento'],['Casa amplia para tu familia','La Vega',24000,'Casa'],['Apartamento cerca del malecón','Nagua',19000,'Apartamento'],['Casa con jardín y marquesina','San Francisco de Macorís',27000,'Casa'],['Apartamento con balcón','Samaná',23500,'Apartamento'],['Casa de esquina en zona residencial','Santiago',35000,'Casa'],['Apartamento práctico para estudiantes','La Vega',15000,'Apartamento']];
            $model = new App\Models\Property($pdo);
            foreach ($items as $i => [$title,$city,$price,$type]) {
                $model->save(['category_id' => $types[$type],'title' => $title,'description' => 'Espacio de demostración académica en '.$city.'. Cuenta con sala, cocina, buena ventilación y acceso a servicios. Los datos son ficticios y no representan una oferta comercial real.','city' => $city,'address' => 'Sector de demostración, calle '.$i,'price' => $price,'currency' => 'DOP','bedrooms' => 2 + ($i % 2),'bathrooms' => 1 + ($i % 2),'area' => 80 + $i * 8,'status' => 'published'], $owner);
            }
        }
        $pdo->commit();
        echo "Datos demo preparados.\n";
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
echo "Esquema instalado. Para datos de prueba usa --demo.\n";
