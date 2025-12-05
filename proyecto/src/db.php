<?php

declare(strict_types=1);


require_once __DIR__ . '/config.php';

function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }


    if (!extension_loaded('pdo')) {
        throw new RuntimeException('La extensión PDO no está habilitada en PHP. Habilítala en php.ini (extension=pdo) y reinicia el servidor web.');
    }
    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('La extensión PDO_MYSQL no está habilitada en PHP. Habilítala en php.ini (extension=pdo_mysql) y reinicia el servidor web.');
    }

    $required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'];
    foreach ($required as $c) {
        if (!defined($c)) {
            throw new RuntimeException("Constante de configuración faltante: {$c}. Revisa src/config.php");
        }
    }

    $host = DB_HOST;
    $name = DB_NAME;
    $user = DB_USER;
    $pass = DB_PASS;
    $charset = 'utf8mb4';

    $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        return $pdo;
    } catch (PDOException $e) {

        $msg = 'No se pudo conectar a la base de datos. Revisa credenciales en src/config.php y que el servidor MySQL esté activo.';
        if (defined('DISPLAY_DB_ERRORS') && DISPLAY_DB_ERRORS) {

            $msg .= ' Detalle: ' . $e->getMessage();
        }
        throw new RuntimeException($msg);
    }
}
