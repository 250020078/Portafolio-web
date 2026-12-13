<?php
require_once __DIR__ . '/conexion.php';

function iniciarSesionAplicacion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function destruirSesionAplicacion(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return true;
    }

    $_SESSION = [];
    $parametrosCookie = session_get_cookie_params();
    if (ini_get('session.use_cookies')) {
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametrosCookie['path'],
            $parametrosCookie['domain'],
            $parametrosCookie['secure'],
            $parametrosCookie['httponly']
        );
    }
    return session_destroy();
}

function obtenerUsuarioAutenticado(PDO $pdo): ?array
{
    $id = $_SESSION['usuario_id'] ?? null;
    if ((!is_int($id) && !is_string($id)) || !ctype_digit((string) $id) || (int) $id < 1) {
        return null;
    }

    $consulta = $pdo->prepare(
        'SELECT id, nombre, correo, rol, estado
         FROM usuarios
         WHERE id = :id'
    );
    $consulta->execute(['id' => (int) $id]);
    $usuario = $consulta->fetch();

    if (!$usuario || $usuario['estado'] !== 'activo') {
        if (!destruirSesionAplicacion()) {
            error_log('No se pudo invalidar la sesión de una cuenta inexistente o inactiva.');
            http_response_code(500);
            exit('No se pudo invalidar la sesión.');
        }
        return null;
    }

    return $usuario;
}

function validarTokenCsrf(string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
