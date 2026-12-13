<?php
require_once __DIR__ . '/auth.php';
iniciarSesionAplicacion();

if (!obtenerUsuarioAutenticado($pdo)) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Método no permitido.');
}

$directorioProyecto = dirname(__DIR__);
$directorioActividades = $directorioProyecto . DIRECTORY_SEPARATOR . 'Actividades' . DIRECTORY_SEPARATOR;
$directorioImagenes = $directorioProyecto . DIRECTORY_SEPARATOR . 'Imagenes' . DIRECTORY_SEPARATOR;

$archivos = [
    'base-de-datos' => [
        'ruta' => $directorioActividades . 'base-de-datos.pdf',
        'nombre' => 'base-de-datos.pdf',
        'tipo' => 'application/pdf',
    ],
    'programacion' => [
        'ruta' => $directorioActividades . 'Programacion.pdf',
        'nombre' => 'Programacion.pdf',
        'tipo' => 'application/pdf',
    ],
    'aplicaciones-moviles' => [
        'ruta' => $directorioActividades . 'Aplicaciones moviles.pdf',
        'nombre' => 'Aplicaciones moviles.pdf',
        'tipo' => 'application/pdf',
    ],
    'aplicaciones-web' => [
        'ruta' => $directorioActividades . 'aplicaciones-web.pdf',
        'nombre' => 'aplicaciones-web.pdf',
        'tipo' => 'application/pdf',
    ],
    'curriculum' => [
        'ruta' => $directorioImagenes . 'curriculum.png',
        'nombre' => 'curriculum.png',
        'tipo' => 'image/png',
    ],
];

$clave = isset($_GET['archivo']) && is_string($_GET['archivo']) ? $_GET['archivo'] : '';
if (!isset($archivos[$clave])) {
    http_response_code(404);
    exit('Archivo no encontrado.');
}

$archivo = $archivos[$clave];
$ruta = realpath($archivo['ruta']);
if ($ruta === false || !is_file($ruta) || !is_readable($ruta)) {
    http_response_code(404);
    exit('Archivo no encontrado.');
}

header('Content-Type: ' . $archivo['tipo']);
header('Content-Disposition: attachment; filename="' . $archivo['nombre'] . '"');
header('Content-Length: ' . filesize($ruta));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($ruta);
exit;