<?php

$dbHost = getenv('DB_HOST') ?: (getenv('POSTGRES_HOST') ?: 'postgres');
$dbPort = getenv('DB_PORT') ?: (getenv('POSTGRES_PORT') ?: '5432');
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASSWORD');

// Identify the responding container to verify load balancing across replicas
$hostname = gethostname() ?: (getenv('HOSTNAME') ?: 'unknown');

// Resolve requested route while keeping compatibility with existing links
$rutaRaw = $_GET['ruta'] ?? 'inicio';
if ($rutaRaw === 'registros') {
    $ruta = 'registros';
} elseif ($rutaRaw === 'crear') {
    $ruta = 'crear';
} else {
    $ruta = 'inicio';
}

$pdo = null;
$dbError = false;
$mensaje = '';
$tipoMensaje = 'ok';
$registros = [];

try {
    // Connect to PostgreSQL using PDO with a short timeout to avoid hangs
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $dbHost, $dbPort, $dbName);
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 3,
    ]);

    // Create table if it does not exist for clean initial startup
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS registros (
            id SERIAL PRIMARY KEY,
            contenido TEXT NOT NULL,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    // Handle POST record creation
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $contenido = trim((string) ($_POST['contenido'] ?? ''));

        if ($contenido === '') {
            $mensaje = 'El campo contenido no puede estar vacío.';
            $tipoMensaje = 'error';
            $ruta = 'crear';
        } else {
            $stmt = $pdo->prepare('INSERT INTO registros (contenido) VALUES (:contenido)');
            $stmt->execute([':contenido' => $contenido]);

            header('Location: /index.php?ruta=registros&creado=1');
            exit;
        }
    }

    if (isset($_GET['creado']) && $_GET['creado'] === '1') {
        $mensaje = 'Registro guardado correctamente.';
    }

    if ($ruta === 'registros') {
        $stmt = $pdo->query('SELECT id, contenido, creado_en FROM registros ORDER BY id DESC');
        $registros = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    // Log error details to container stderr without leaking credentials to clients
    error_log('PostgreSQL error: ' . $e->getMessage());
    $dbError = true;
}

http_response_code($dbError && $ruta === 'registros' ? 503 : 200);
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Aplicación PHP con Docker</title>
</head>
<body>
    <?php if ($ruta === 'registros'): ?>
        <h1>Registros guardados</h1>
        <p>Contenedor que responde: <strong><?= htmlspecialchars($hostname, ENT_QUOTES, 'UTF-8') ?></strong></p>

        <?php if ($mensaje !== ''): ?>
            <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($dbError): ?>
            <p>No se pudieron consultar los registros</p>
        <?php elseif (count($registros) === 0): ?>
            <p>No hay registros todavía.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Contenido</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $fila): ?>
                        <tr>
                            <td><?= (int) $fila['id'] ?></td>
                            <td><?= htmlspecialchars((string) $fila['contenido'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $fila['creado_en'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <nav>
            <a href="/index.php?ruta=crear">Crear registro</a> |
            <a href="/index.php?ruta=inicio">Inicio</a>
        </nav>

    <?php elseif ($ruta === 'crear'): ?>
        <h1>Crear registro</h1>
        <p>Contenedor que responde: <strong><?= htmlspecialchars($hostname, ENT_QUOTES, 'UTF-8') ?></strong></p>

        <?php if ($mensaje !== ''): ?>
            <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($dbError): ?>
            <p>No se pudo conectar con PostgreSQL</p>
        <?php endif; ?>

        <form method="post" action="/index.php?ruta=crear">
            <label for="contenido">Contenido</label><br>
            <textarea id="contenido" name="contenido" rows="4" required></textarea><br>
            <button type="submit">Guardar</button>
        </form>

        <nav>
            <a href="/index.php?ruta=registros">Consultar registros</a> |
            <a href="/index.php?ruta=inicio">Inicio</a>
        </nav>

    <?php else: ?>
        <h1>Aplicación PHP funcionando</h1>
        <h2>Arquitectura de tres capas con Docker</h2>
        <p>Contenedor que responde: <strong><?= htmlspecialchars($hostname, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Servidor web: Apache</p>
        <p>Lenguaje: PHP</p>
        <p>Base de datos: PostgreSQL</p>

        <?php if ($dbError): ?>
            <p>Estado BD: sin conexión (revisa variables del .env en app1/app2)</p>
        <?php endif; ?>

        <nav>
            <a href="/index.php?ruta=registros">Consultar registros</a> |
            <a href="/index.php?ruta=crear">Crear registros</a>
        </nav>
    <?php endif; ?>
</body>
</html>

