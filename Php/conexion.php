<?php
// Las credenciales NO van en el codigo. Se leen de:
//   1) variables de entorno (DB_HOST, DB_USER, DB_PASS, DB_NAME), o
//   2) Php/config.php (archivo local ignorado por Git; ver config.example.php).
$rutaConfig = __DIR__ . '/config.php';
$config = is_file($rutaConfig) ? require $rutaConfig : [];

$host = getenv('DB_HOST') ?: ($config['host'] ?? '');
$user = getenv('DB_USER') ?: ($config['user'] ?? '');
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($config['pass'] ?? '');
$db   = getenv('DB_NAME') ?: ($config['name'] ?? '');

if ($host === '' || $user === '' || $db === '') {
    error_log('Falta la configuracion de la base de datos (Php/config.php o variables de entorno).');
    http_response_code(500);
    exit('Falta la configuración de la base de datos.');
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS usuarios (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(60) NOT NULL,
            correo VARCHAR(254) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            rol ENUM(\'admin\', \'usuario\') NOT NULL DEFAULT \'usuario\',
            estado ENUM(\'activo\', \'inactivo\') NOT NULL DEFAULT \'activo\',
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $columnas = $pdo->query('SHOW COLUMNS FROM usuarios')->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('email', $columnas, true) && !in_array('correo', $columnas, true)) {
        $pdo->exec('ALTER TABLE usuarios CHANGE COLUMN email correo VARCHAR(254) NOT NULL');
        $columnas[] = 'correo';
    }

    if (in_array('password', $columnas, true) && !in_array('password_hash', $columnas, true)) {
        $usuarios = $pdo->query('SELECT id, password FROM usuarios')->fetchAll();
        $actualizarPassword = $pdo->prepare('UPDATE usuarios SET password = :password WHERE id = :id');

        foreach ($usuarios as $usuario) {
            $password = (string) $usuario['password'];
            $informacionHash = password_get_info($password);

            if (($informacionHash['algoName'] ?? 'unknown') === 'unknown') {
                $password = password_hash($password, PASSWORD_BCRYPT);
                $actualizarPassword->execute([
                    'password' => $password,
                    'id' => $usuario['id'],
                ]);
            }
        }

        $pdo->exec('ALTER TABLE usuarios CHANGE COLUMN password password_hash VARCHAR(255) NOT NULL');
        $columnas[] = 'password_hash';
    }

    if (in_array('confirmarPassword', $columnas, true)) {
        $pdo->exec('ALTER TABLE usuarios DROP COLUMN confirmarPassword');
    }

    if (!in_array('creado_en', $columnas, true)) {
        $pdo->exec(
            'ALTER TABLE usuarios
             ADD COLUMN creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
        );
        $columnas[] = 'creado_en';
    }

    if (!in_array('rol', $columnas, true)) {
        $pdo->exec(
            'ALTER TABLE usuarios
             ADD COLUMN rol ENUM(\'admin\', \'usuario\') NOT NULL DEFAULT \'usuario\''
        );
        $pdo->exec("UPDATE usuarios SET rol = 'admin' WHERE id = 2");
        $columnas[] = 'rol';
    }

    if (!in_array('estado', $columnas, true)) {
        $pdo->exec(
            'ALTER TABLE usuarios
             ADD COLUMN estado ENUM(\'activo\', \'inactivo\') NOT NULL DEFAULT \'activo\''
        );
        $columnas[] = 'estado';
    }

    $indiceCorreoUnico = $pdo->query(
        "SHOW INDEX FROM usuarios WHERE Column_name = 'correo' AND Non_unique = 0"
    )->fetch();

    if (!$indiceCorreoUnico) {
        $correoDuplicado = $pdo->query(
            'SELECT 1 FROM usuarios GROUP BY correo HAVING COUNT(*) > 1 LIMIT 1'
        )->fetchColumn();

        if ($correoDuplicado !== false) {
            throw new PDOException('La tabla usuarios contiene correos duplicados.');
        }

        $pdo->exec('ALTER TABLE usuarios ADD UNIQUE KEY uq_usuarios_correo (correo)');
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo preparar la base de datos para iniciar sesión.');
}