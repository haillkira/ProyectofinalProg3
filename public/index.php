<?php

// Punto de entrada HTTP. El enrutador usa una lista fija de acciones para evitar inclusión de archivos arbitrarios.
declare(strict_types=1);
try {
    require __DIR__ . '/../app/bootstrap.php';
    $propertyModel = new App\Models\Property($pdo);
    $imageModel = new App\Models\PropertyImage($pdo);
    $imageStorage = new App\Services\ImageStorage($config['image_dir']);
    $photos = new App\Controllers\PhotoController($propertyModel, $imageModel, $imageStorage);
    $properties = new App\Controllers\PropertyController($propertyModel, new App\Models\Category($pdo), $imageModel, $imageStorage);
    $auth = new App\Controllers\AuthController($pdo);
    $categories = new App\Controllers\CategoryController(new App\Models\Category($pdo));
    $route = is_string($_GET['r'] ?? null) ? $_GET['r'] : 'home';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($route, ['login','logout','password','edit','delete','categories','category-delete','photos','photo-delete','photo-cover'], true)) {
        abortRequest(405, 'Acción no permitida.');
    }
    switch ($route) {
        case 'home': view('home', ['title' => 'Tu próximo hogar']);
            break;
        case 'catalog': $properties->index();
            break;
        case 'api/properties': $properties->index(false, true);
            break;
        case 'photos': $photos->manage();
            break;
        case 'photo': $photos->show();
            break;
        case 'photo-delete': $photos->change(true);
            break;
        case 'photo-cover': $photos->change(false);
            break;
        case 'detail': $properties->detail();
            break;
        case 'login': $auth->login();
            break;
        case 'logout': $auth->logout();
            break;
        case 'password': $auth->password();
            break;
        case 'admin': $properties->index(true);
            break;
        case 'edit': $properties->edit();
            break;
        case 'delete': $properties->delete();
            break;
        case 'categories': $categories->index();
            break;
        case 'category-delete': $categories->delete();
            break;
        default: abortRequest(404, 'La página solicitada no existe.');
    }
} catch (Throwable $error) {
    error_log((string)$error);
    http_response_code(500);
    if (($_GET['r'] ?? '') === 'api/properties') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'No fue posible consultar las publicaciones.']);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Servicio no disponible</title><h1>No fue posible completar la solicitud</h1><p>Comprueba la conexión y que hayas ejecutado la instalación de la base de datos. Consulta el registro del servidor para el detalle técnico.</p></html>';
    }
}
