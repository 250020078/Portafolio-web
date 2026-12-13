<?php
require_once __DIR__ . '/Php/auth.php';
iniciarSesionAplicacion();

$usuarioActual = obtenerUsuarioAutenticado($pdo);
if (!$usuarioActual) {
    header('Location: Php/login.php');
    exit;
}
if ($usuarioActual['rol'] !== 'admin') {
    http_response_code(403);
    exit('No tienes permiso para acceder a esta página.');
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$tokenCsrf = $_SESSION['csrf_token'];
$mensajeAdmin = '';
$tipoMensajeAdmin = 'error';
$idActual = (int) $usuarioActual['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = isset($_POST['accion']) && is_string($_POST['accion']) ? $_POST['accion'] : '';
    $tokenPublicado = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';

    if (!validarTokenCsrf($tokenPublicado)) {
        http_response_code(403);
        $mensajeAdmin = 'La solicitud expiró. Recarga la página e inténtalo nuevamente.';
    } else {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        try {
            if ($accion === 'crear_usuario') {
                $nombre = trim((string) ($_POST['nombre'] ?? ''));
                $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
                $contrasena = (string) ($_POST['contrasena'] ?? '');
                $rol = (string) ($_POST['rol'] ?? '');
                $estado = (string) ($_POST['estado'] ?? '');

                if (preg_match('/\A.{1,60}\z/us', $nombre) !== 1) {
                    $mensajeAdmin = 'El nombre debe tener entre 1 y 60 caracteres.';
                } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 254) {
                    $mensajeAdmin = 'Escribe un correo electrónico válido.';
                } elseif (strlen($contrasena) < 8 || strlen($contrasena) > 72) {
                    $mensajeAdmin = 'La contraseña debe tener entre 8 y 72 bytes.';
                } elseif (!in_array($rol, ['admin', 'usuario'], true)) {
                    $mensajeAdmin = 'Selecciona un rol válido.';
                } elseif (!in_array($estado, ['activo', 'inactivo'], true)) {
                    $mensajeAdmin = 'Selecciona un estado válido.';
                } else {
                    $insertar = $pdo->prepare(
                        'INSERT INTO usuarios (nombre, correo, password_hash, rol, estado)
                         VALUES (:nombre, :correo, :password_hash, :rol, :estado)'
                    );
                    $insertar->execute([
                        'nombre' => $nombre,
                        'correo' => $correo,
                        'password_hash' => password_hash($contrasena, PASSWORD_BCRYPT),
                        'rol' => $rol,
                        'estado' => $estado,
                    ]);
                    header('Location: admin.php?resultado=creado');
                    exit;
                }
            } elseif ($accion === 'actualizar_usuario') {
                $nombre = trim((string) ($_POST['nombre'] ?? ''));
                $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
                $nuevaContrasena = (string) ($_POST['nueva_contrasena'] ?? '');
                $rol = (string) ($_POST['rol'] ?? '');

                if (!$id || $id < 1) {
                    $mensajeAdmin = 'Usuario no válido.';
                } elseif (preg_match('/\A.{1,60}\z/us', $nombre) !== 1) {
                    $mensajeAdmin = 'El nombre debe tener entre 1 y 60 caracteres.';
                } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 254) {
                    $mensajeAdmin = 'Escribe un correo electrónico válido.';
                } elseif (
                    $nuevaContrasena !== ''
                    && (strlen($nuevaContrasena) < 8 || strlen($nuevaContrasena) > 72)
                ) {
                    $mensajeAdmin = 'La nueva contraseña debe tener entre 8 y 72 bytes.';
                } elseif (!in_array($rol, ['admin', 'usuario'], true)) {
                    $mensajeAdmin = 'Selecciona un rol válido.';
                } elseif ((int) $id === $idActual && $rol !== 'admin') {
                    $mensajeAdmin = 'No puedes cambiar tu propio rol de administrador.';
                } else {
                    $buscar = $pdo->prepare('SELECT id, rol, estado FROM usuarios WHERE id = :id');
                    $buscar->execute(['id' => $id]);
                    $usuarioEditar = $buscar->fetch();
                    if (!$usuarioEditar) {
                        $mensajeAdmin = 'Usuario no encontrado.';
                    } else {
                        $rolGuardado = (int) $id === $idActual ? 'admin' : $rol;
                        if (
                            $usuarioEditar['rol'] === 'admin'
                            && $usuarioEditar['estado'] === 'activo'
                            && $rolGuardado !== 'admin'
                        ) {
                            $administradores = $pdo->prepare(
                                "SELECT COUNT(*) FROM usuarios
                                 WHERE rol = 'admin' AND estado = 'activo' AND id <> :id"
                            );
                            $administradores->execute(['id' => $id]);
                            if ((int) $administradores->fetchColumn() === 0) {
                                $mensajeAdmin = 'No puedes quitar el rol al último administrador activo.';
                            }
                        }

                        if ($mensajeAdmin === '') {
                            if ($nuevaContrasena !== '') {
                                $actualizar = $pdo->prepare(
                                    'UPDATE usuarios
                                     SET nombre = :nombre, correo = :correo, rol = :rol,
                                         password_hash = :password_hash
                                     WHERE id = :id'
                                );
                                $datos = [
                                    'nombre' => $nombre,
                                    'correo' => $correo,
                                    'rol' => $rolGuardado,
                                    'password_hash' => password_hash($nuevaContrasena, PASSWORD_BCRYPT),
                                    'id' => $id,
                                ];
                            } else {
                                $actualizar = $pdo->prepare(
                                    'UPDATE usuarios
                                     SET nombre = :nombre, correo = :correo, rol = :rol
                                     WHERE id = :id'
                                );
                                $datos = [
                                    'nombre' => $nombre,
                                    'correo' => $correo,
                                    'rol' => $rolGuardado,
                                    'id' => $id,
                                ];
                            }
                            $actualizar->execute($datos);
                            header('Location: admin.php?resultado=actualizado');
                            exit;
                        }
                    }
                }
            } elseif ($accion === 'cambiar_estado' || $accion === 'eliminar_usuario') {
                if (!$id || $id < 1) {
                    $mensajeAdmin = 'Usuario no válido.';
                } elseif ($accion === 'eliminar_usuario' && (int) $id === $idActual) {
                    $mensajeAdmin = 'No puedes eliminar tu propia cuenta de administrador.';
                } else {
                    $buscar = $pdo->prepare('SELECT id, rol, estado FROM usuarios WHERE id = :id');
                    $buscar->execute(['id' => $id]);
                    $usuarioObjetivo = $buscar->fetch();
                    if (!$usuarioObjetivo) {
                        $mensajeAdmin = 'Usuario no encontrado.';
                    } else {
                        $nuevoEstado = $usuarioObjetivo['estado'] === 'activo' ? 'inactivo' : 'activo';
                        if (
                            $accion === 'cambiar_estado'
                            && (int) $id === $idActual
                            && $nuevoEstado === 'inactivo'
                        ) {
                            $mensajeAdmin = 'No puedes desactivar tu propia cuenta de administrador.';
                        } elseif (
                            $usuarioObjetivo['rol'] === 'admin'
                            && $usuarioObjetivo['estado'] === 'activo'
                        ) {
                            $administradores = $pdo->prepare(
                                "SELECT COUNT(*) FROM usuarios
                                 WHERE rol = 'admin' AND estado = 'activo' AND id <> :id"
                            );
                            $administradores->execute(['id' => $id]);
                            if ((int) $administradores->fetchColumn() === 0) {
                                $mensajeAdmin = 'Debe permanecer al menos un administrador activo.';
                            }
                        }

                        if ($mensajeAdmin === '') {
                            if ($accion === 'cambiar_estado') {
                                $actualizarEstado = $pdo->prepare(
                                    'UPDATE usuarios SET estado = :estado WHERE id = :id'
                                );
                                $actualizarEstado->execute(['estado' => $nuevoEstado, 'id' => $id]);
                                header('Location: admin.php?resultado=estado');
                            } else {
                                $eliminar = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
                                $eliminar->execute(['id' => $id]);
                                header('Location: admin.php?resultado=eliminado');
                            }
                            exit;
                        }
                    }
                }
            } else {
                http_response_code(400);
                $mensajeAdmin = 'Acción no válida.';
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $mensajeAdmin = 'Ese correo ya pertenece a otro usuario.';
            } else {
                error_log($e->getMessage());
                http_response_code(500);
                $mensajeAdmin = 'No se pudo completar la operación.';
            }
        }
    }
}

$resultados = [
    'creado' => 'Usuario creado correctamente.',
    'actualizado' => 'Usuario actualizado correctamente.',
    'estado' => 'Estado actualizado correctamente.',
    'eliminado' => 'Usuario eliminado correctamente.',
];
$resultado = isset($_GET['resultado']) && is_string($_GET['resultado'])
    ? $_GET['resultado']
    : '';
if ($mensajeAdmin === '' && isset($resultados[$resultado])) {
    $mensajeAdmin = $resultados[$resultado];
    $tipoMensajeAdmin = 'exito';
}

$usuariosPorPagina = 10;
$paginaSolicitada = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
$pagina = is_int($paginaSolicitada) && $paginaSolicitada > 0 ? $paginaSolicitada : 1;
try {
    $totalUsuarios = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $totalPaginas = max(1, (int) ceil($totalUsuarios / $usuariosPorPagina));
    $pagina = min($pagina, $totalPaginas);
    $offset = ($pagina - 1) * $usuariosPorPagina;
    $consulta = $pdo->prepare(
        'SELECT id, nombre, correo, rol, estado
         FROM usuarios
         ORDER BY id ASC
         LIMIT :limite OFFSET :offset'
    );
    $consulta->bindValue(':limite', $usuariosPorPagina, PDO::PARAM_INT);
    $consulta->bindValue(':offset', $offset, PDO::PARAM_INT);
    $consulta->execute();
    $usuarios = $consulta->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudieron cargar los usuarios.');
}
$primerUsuario = $totalUsuarios === 0 ? 0 : $offset + 1;
$ultimoUsuario = min($offset + count($usuarios), $totalUsuarios);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de usuarios | Portafolio</title>
    <link rel="stylesheet" href="CSS/style.css?v=20261208">
</head>
<body>
    <header class="navbar">
        <a href="index.php" class="logo">RC<span>Gael</span></a>
        <a href="index.php" class="auth-button">Volver al portafolio</a>
    </header>
    <main class="admin-page">
        <h1>Administración de usuarios</h1>
        <?php if ($mensajeAdmin !== ''): ?>
            <p class="<?= $tipoMensajeAdmin === 'exito' ? 'estado-auth estado-auth-exito' : 'estado-auth' ?>" role="status">
                <?= htmlspecialchars($mensajeAdmin, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <section class="admin-create" aria-labelledby="titulo-crear-usuario">
            <h2 id="titulo-crear-usuario">Agregar usuario</h2>
            <form class="admin-create-form" action="admin.php" method="post">
                <input type="hidden" name="accion" value="crear_usuario">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <label>Nombre
                    <input class="admin-field" type="text" name="nombre" maxlength="60" required>
                </label>
                <label>Correo
                    <input class="admin-field" type="email" name="correo" maxlength="254" required>
                </label>
                <label>Contraseña
                    <input class="admin-field" type="password" name="contrasena" minlength="8" autocomplete="new-password" required>
                </label>
                <label>Rol
                    <select class="admin-field" name="rol" required>
                        <option value="usuario">Usuario estándar</option>
                        <option value="admin">Administrador</option>
                    </select>
                </label>
                <label>Estado inicial
                    <select class="admin-field" name="estado" required>
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </label>
                <button class="admin-save-button" type="submit">Crear usuario</button>
            </form>
        </section>

        <p class="admin-summary">
            Mostrando <?= $primerUsuario ?> - <?= $ultimoUsuario ?> de <?= $totalUsuarios ?> usuarios registrados.
        </p>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Contraseña nueva</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <?php
                        $idUsuario = (int) $usuario['id'];
                        $formId = 'usuario-' . $idUsuario;
                        $esUsuarioActual = $idUsuario === $idActual;
                        ?>
                        <tr>
                            <td>
                                <?= $idUsuario ?>
                                <form id="<?= $formId ?>" action="admin.php?pagina=<?= $pagina ?>" method="post">
                                    <input type="hidden" name="accion" value="actualizar_usuario">
                                    <input type="hidden" name="id" value="<?= $idUsuario ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                </form>
                            </td>
                            <td>
                                <input class="admin-field" form="<?= $formId ?>" type="text" name="nombre" maxlength="60" required value="<?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            </td>
                            <td>
                                <input class="admin-field" form="<?= $formId ?>" type="email" name="correo" maxlength="254" required value="<?= htmlspecialchars($usuario['correo'], ENT_QUOTES, 'UTF-8') ?>">
                            </td>
                            <td>
                                <input class="admin-field" form="<?= $formId ?>" type="password" name="nueva_contrasena" minlength="8" autocomplete="new-password" placeholder="Opcional">
                            </td>
                            <td>
                                <?php if ($esUsuarioActual): ?>
                                    <input type="hidden" form="<?= $formId ?>" name="rol" value="admin">
                                    Administrador
                                <?php else: ?>
                                    <select class="admin-field" form="<?= $formId ?>" name="rol" aria-label="Rol de <?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                        <option value="usuario" <?= $usuario['rol'] === 'usuario' ? 'selected' : '' ?>>Usuario</option>
                                        <option value="admin" <?= $usuario['rol'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    </select>
                                <?php endif; ?>
                            </td>
                            <td><?= $usuario['estado'] === 'activo' ? 'Activo' : 'Inactivo' ?></td>
                            <td class="admin-actions">
                                <button class="admin-save-button" form="<?= $formId ?>" type="submit">Guardar</button>
                                <form action="admin.php?pagina=<?= $pagina ?>" method="post">
                                    <input type="hidden" name="accion" value="cambiar_estado">
                                    <input type="hidden" name="id" value="<?= $idUsuario ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="admin-action-button" type="submit" <?= $esUsuarioActual ? 'disabled' : '' ?>>
                                        <?= $usuario['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </form>
                                <form action="admin.php?pagina=<?= $pagina ?>" method="post" onsubmit="return confirm('¿Eliminar este usuario? Esta acción no se puede deshacer.');">
                                    <input type="hidden" name="accion" value="eliminar_usuario">
                                    <input type="hidden" name="id" value="<?= $idUsuario ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="admin-action-button admin-delete-button" type="submit" <?= $esUsuarioActual ? 'disabled' : '' ?>>Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($usuarios === []): ?>
                        <tr><td colspan="7">No hay usuarios registrados.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPaginas > 1): ?>
            <nav class="admin-pagination" aria-label="Paginación de usuarios">
                <?php if ($pagina > 1): ?>
                    <a class="admin-page-link" href="?pagina=<?= $pagina - 1 ?>">Anterior</a>
                <?php else: ?>
                    <span class="admin-page-link" aria-disabled="true">Anterior</span>
                <?php endif; ?>
                <span>Página <?= $pagina ?> de <?= $totalPaginas ?></span>
                <?php if ($pagina < $totalPaginas): ?>
                    <a class="admin-page-link" href="?pagina=<?= $pagina + 1 ?>">Siguiente</a>
                <?php else: ?>
                    <span class="admin-page-link" aria-disabled="true">Siguiente</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>
