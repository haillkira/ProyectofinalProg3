<?php

/** Recibe un valor de salida y devuelve texto escapado para HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
/** Recibe ruta y parámetros internos y devuelve URL compatible con subcarpetas de XAMPP. */
function url(string $route = 'home', array $params = []): string
{
    return 'index.php?' . http_build_query(['r' => $route] + $params);
}
/** Redirige a una ruta interna y termina la petición. */
function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params), true, 303);
    exit;
}
/** Genera un token aleatorio por sesión y devuelve un campo oculto escapado. */
function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
/** Verifica POST y token de sesión. Rechaza peticiones que intenten modificar datos sin autorización CSRF. */
function verifyCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        abortRequest(405, 'Esta acción requiere POST.');
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        abortRequest(419, 'El formulario expiró. Recarga la página y vuelve a intentarlo.');
    }
}
/** Recibe código HTTP y mensaje, muestra una página de error y termina. */
function abortRequest(int $status, string $message): never
{
    http_response_code($status);
    view('error', ['title' => 'No se pudo completar la solicitud', 'message' => $message]);
    exit;
}
/** Renderiza una vista interna con datos y el diseño Bootstrap compartido. */
function view(string $name, array $variables = []): void
{
    global $config;
    extract($variables, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/Views/' . $name . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/Views/layout.php';
}
/** Devuelve el usuario vigente consultando su rol real en la base de datos. */
function user(): ?array
{
    global $pdo;
    static $loaded = false, $current = null;
    if (!$loaded) {
        $loaded = true;
        if (isset($_SESSION['user_id'])) {
            $q = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
            $q->execute([$_SESSION['user_id']]);
            $current = $q->fetch() ?: null;
        }
    }
    return $current;
}
/** Exige sesión y, opcionalmente, rol administrador. Devuelve el usuario autorizado. */
function requireUser(bool $admin = false): array
{
    $current = user();
    if (!$current) {
        redirect('login');
    }
    if ($admin && $current['role'] !== 'admin') {
        abortRequest(403, 'Esta acción está reservada al administrador.');
    }
    return $current;
}
/** Guarda una notificación para la siguiente página. */
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}
/** Lee texto escalar de un formulario sin aceptar arreglos manipulados. */
function input(string $key, string $default = '', bool $trim = true): string
{
    $value = is_string($_POST[$key] ?? null) ? $_POST[$key] : $default;
    return $trim ? trim($value) : $value;
}
/** Lee entero no negativo de la URL o formulario, devolviendo cero para valores inválidos. */
function requestId(string $key = 'id'): int
{
    $value = $_POST[$key] ?? $_GET[$key] ?? 0;
    return is_scalar($value) ? max(0, (int) $value) : 0;
}
