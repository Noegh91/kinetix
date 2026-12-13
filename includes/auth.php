<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(mixed $value): string
{
    if (!is_string($value) && !is_numeric($value)) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        exit('Solicitud no válida. Recarga la página e inténtalo nuevamente.');
    }
}

function require_login(): void
{
    $validRole = isset($_SESSION['usuario_rol']) && in_array($_SESSION['usuario_rol'], ['dueno', 'trabajador'], true);
    if (
        empty($_SESSION['usuario_id'])
        || !filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT)
        || empty($_SESSION['cuenta_id'])
        || !filter_var($_SESSION['cuenta_id'], FILTER_VALIDATE_INT)
        || !$validRole
    ) {
        header('Location: login.php');
        exit;
    }

    static $identityValidated = false;
    if ($identityValidated) {
        return;
    }

    $stmt = db()->prepare(
        'SELECT id FROM usuarios
         WHERE id = :cuenta_id AND gym_id = :gym_id AND rol = :rol AND activo = 1
         LIMIT 1'
    );
    $stmt->execute([
        'cuenta_id' => (int) $_SESSION['cuenta_id'],
        'gym_id' => (int) $_SESSION['usuario_id'],
        'rol' => $_SESSION['usuario_rol'] === 'dueno' ? 'administrador' : 'empleado',
    ]);
    if (!$stmt->fetch()) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }
    $identityValidated = true;
}

function current_user_id(): int
{
    require_login();
    return (int) $_SESSION['usuario_id'];
}

function current_account_id(): int
{
    require_login();
    return (int) $_SESSION['cuenta_id'];
}

function is_owner(): bool
{
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'dueno';
}

function require_owner(): void
{
    require_login();
    if (!is_owner()) {
        http_response_code(403);
        exit('Esta sección requiere permisos de dueño.');
    }
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = dirname(__DIR__) . '/config/conexion.php';
    if (!is_file($config)) {
        throw new RuntimeException('Falta config/conexion.php. Copia config/conexion.ejemplo.php y configura la base de datos.');
    }
    require $config;
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException('config/conexion.php debe crear la conexión PDO en $pdo.');
    }
    $connection = $pdo;
    return $connection;
}

function post_string(string $key, int $maxLength = 255): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    return $length <= $maxLength ? $value : '';
}
