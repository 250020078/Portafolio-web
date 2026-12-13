<?php
require_once __DIR__ . '/auth.php';
iniciarSesionAplicacion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

$token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : '';
if (!validarTokenCsrf($token)) {
    http_response_code(403);
    exit('La solicitud expiró. Recarga la página e inténtalo nuevamente.');
}

if (!destruirSesionAplicacion()) {
    http_response_code(500);
    exit('No se pudo cerrar la sesión.');
}
header('Location: ../index.php');
exit;