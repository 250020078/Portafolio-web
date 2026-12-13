<?php
require_once __DIR__ . '/auth.php';
iniciarSesionAplicacion();

$usuarioSesion = obtenerUsuarioAutenticado($pdo);
if ($usuarioSesion) {
    header('Location: ../index.php');
    exit;
}

$errorLogin = '';
$errorRegistro = '';
$nombreRegistro = '';
$correoRegistro = '';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$tokenCsrf = $_SESSION['csrf_token'];
$modo = isset($_GET['modo']) && $_GET['modo'] === 'registro' ? 'registro' : 'login';
$registroCompletado = isset($_GET['registro']) && $_GET['registro'] === 'ok';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = isset($_POST['accion']) && is_string($_POST['accion']) ? $_POST['accion'] : '';
    $modo = $accion === 'registro' ? 'registro' : 'login';
    $correo = isset($_POST['correo']) && is_string($_POST['correo'])
        ? strtolower(trim($_POST['correo']))
        : '';
    $contrasena = isset($_POST['contrasena']) && is_string($_POST['contrasena'])
        ? $_POST['contrasena']
        : '';

    $tokenPublicado = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';

    if (!validarTokenCsrf($tokenPublicado)) {
        $errorLogin = 'La solicitud expiró. Recarga la página e inténtalo nuevamente.';
        $errorRegistro = $errorLogin;
    } elseif ($accion === 'login') {
        $consulta = $pdo->prepare(
            'SELECT id, nombre, password_hash, rol, estado
             FROM usuarios
             WHERE correo = :correo'
        );
        $consulta->execute(['correo' => $correo]);
        $usuario = $consulta->fetch();
        $autenticado = false;

        if ($usuario) {
            $hashAlmacenado = (string) $usuario['password_hash'];
            $autenticado = password_verify($contrasena, $hashAlmacenado);

            if (
                !$autenticado
                && $hashAlmacenado !== ''
                && $contrasena !== ''
                && (password_get_info($hashAlmacenado)['algoName'] ?? 'unknown') === 'unknown'
                && hash_equals($hashAlmacenado, $contrasena)
            ) {
                $nuevoHash = password_hash($contrasena, PASSWORD_BCRYPT);
                $actualizarHash = $pdo->prepare(
                    'UPDATE usuarios SET password_hash = :password_hash WHERE id = :id'
                );
                $actualizarHash->execute([
                    'password_hash' => $nuevoHash,
                    'id' => $usuario['id'],
                ]);
                $autenticado = true;
            }
        }

        if ($usuario && $autenticado) {
            if ($usuario['estado'] !== 'activo') {
                $errorLogin = 'Tu cuenta se encuentra inactiva. Contacta al administrador.';
            } else {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int) $usuario['id'];
                $_SESSION['usuario'] = $usuario['nombre'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ../index.php');
                exit;
            }
        } else {
            $errorLogin = 'Correo o contraseña incorrectos.';
        }
    } elseif ($accion === 'registro') {
        $nombreRegistro = isset($_POST['nombre']) && is_string($_POST['nombre'])
            ? trim($_POST['nombre'])
            : '';
        $correoRegistro = $correo;
        $confirmacion = isset($_POST['confirmacion']) && is_string($_POST['confirmacion'])
            ? $_POST['confirmacion']
            : '';

        if (preg_match('/\A.{1,60}\z/us', $nombreRegistro) !== 1) {
            $errorRegistro = 'Escribe un nombre de hasta 60 caracteres.';
        } elseif (!filter_var($correoRegistro, FILTER_VALIDATE_EMAIL) || strlen($correoRegistro) > 254) {
            $errorRegistro = 'Escribe un correo electrónico válido.';
        } elseif (strlen($contrasena) < 8 || strlen($contrasena) > 72 || $contrasena !== $confirmacion) {
            $errorRegistro = 'La contraseña debe tener entre 8 y 72 bytes y coincidir con la confirmación.';
        } else {
            try {
                $hash = password_hash($contrasena, PASSWORD_BCRYPT);
                $insertar = $pdo->prepare(
                    'INSERT INTO usuarios (nombre, correo, password_hash)
                    VALUES (:nombre, :correo, :password_hash)'
                );
                $insertar->execute([
                    'nombre' => $nombreRegistro,
                    'correo' => $correoRegistro,
                    'password_hash' => $hash,
                ]);

                header('Location: login.php?registro=ok');
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errorRegistro = 'Ese correo ya está registrado.';
                } else {
                    error_log($e->getMessage());
                    http_response_code(500);
                    $errorRegistro = 'No se pudo completar el registro. Inténtalo más tarde.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión o registrarse | Portafolio</title>
    <link rel="stylesheet" href="../CSS/style.css">
</head>
<body>
    <header class="navbar">
        <a href="../index.php" class="logo">RC<span>Gael</span></a>
        <a href="../index.php" class="auth-button">Volver</a>
    </header>
    <main class="login-page">
        <div class="auth-forms">
            <nav class="auth-tabs" aria-label="Elige una opción">
                <a href="login.php?modo=login" <?= $modo === 'login' ? 'aria-current="page"' : '' ?>>Iniciar sesión</a>
                <a href="login.php?modo=registro" <?= $modo === 'registro' ? 'aria-current="page"' : '' ?>>Registrarse</a>
            </nav>
            <?php if ($registroCompletado): ?>
                <p class="estado-auth estado-auth-exito" role="status">Registro completado. Ahora inicia sesión con tu correo y contraseña.</p>
            <?php endif; ?>
            <?php if ($modo === 'login'): ?>
            <form class="auth-modal login-form" action="login.php" method="post">
                <h1>Iniciar sesión</h1>
                <p>Accede con el correo y la contraseña de tu cuenta.</p>
                <input type="hidden" name="accion" value="login">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <label for="correoLogin">Correo</label>
                <input type="email" id="correoLogin" name="correo" autocomplete="email" maxlength="254" required>
                <label for="contrasenaLogin">Contraseña</label>
                <input type="password" id="contrasenaLogin" name="contrasena" autocomplete="current-password" required>
                <?php if ($errorLogin !== ''): ?>
                    <p class="estado-auth" role="alert"><?= htmlspecialchars($errorLogin, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <button type="submit" class="btn-enviar">Iniciar sesión</button>
            </form>
            <?php else: ?>
            <form class="auth-modal login-form" action="login.php" method="post">
                <h2>Registrarse</h2>
                <p>Crea una cuenta para iniciar sesión.</p>
                <input type="hidden" name="accion" value="registro">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <label for="nombreRegistro">Nombre</label>
                <input type="text" id="nombreRegistro" name="nombre" autocomplete="name" maxlength="60" required value="<?= htmlspecialchars($nombreRegistro, ENT_QUOTES, 'UTF-8') ?>">
                <label for="correoRegistro">Correo</label>
                <input type="email" id="correoRegistro" name="correo" autocomplete="email" maxlength="254" required value="<?= htmlspecialchars($correoRegistro, ENT_QUOTES, 'UTF-8') ?>">
                <label for="contrasenaRegistro">Contraseña</label>
                <input type="password" id="contrasenaRegistro" name="contrasena" autocomplete="new-password" minlength="8" required>
                <label for="confirmacionRegistro">Confirmar contraseña</label>
                <input type="password" id="confirmacionRegistro" name="confirmacion" autocomplete="new-password" required>
                <?php if ($errorRegistro !== ''): ?>
                    <p class="estado-auth" role="alert"><?= htmlspecialchars($errorRegistro, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <button type="submit" class="btn-enviar">Registrarse</button>
            </form>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>