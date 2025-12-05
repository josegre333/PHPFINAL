<?php

declare(strict_types=1);


ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$config = __DIR__ . '/config.php';
$dbfile = __DIR__ . '/db.php';

if (!file_exists($config)) {
    throw new RuntimeException('Falta src/config.php — crea o restaura el fichero.');
}
require_once $config;

if (!file_exists($dbfile)) {
    throw new RuntimeException('Falta src/db.php — crea o restaura el fichero.');
}
require_once $dbfile;


if (!function_exists('getPDO')) {
    function getPDO(): PDO
    {
        throw new RuntimeException('getPDO() no está definida en src/db.php');
    }
}


if (!function_exists('h')) {
    function h($s)
    {
        return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('e')) {

    function e($s)
    {
        return h($s);
    }
}


if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', realpath(__DIR__ . '/../public') . '/uploads/');
}


if (!defined('UPLOAD_URL_PATH')) {
    define('UPLOAD_URL_PATH', '/uploads/');
}



if (!function_exists('noticia_image_url')) {
    function noticia_image_url(?string $imagen): ?string
    {
        if (empty($imagen)) return null;
        $imagen = trim($imagen);


        if (preg_match('#^https?://#i', $imagen)) {
            return $imagen;
        }


        $imagen = str_replace('\\', '/', $imagen);


        if (strpos($imagen, '/') === 0) {
            if (defined('BASE_URL') && BASE_URL) {
                return rtrim(BASE_URL, '/') . $imagen;
            }

            return $imagen;
        }


        if (stripos($imagen, ltrim(UPLOAD_URL_PATH, '/')) === 0 || stripos($imagen, 'uploads/') === 0) {
            if (defined('BASE_URL') && BASE_URL) {
                return rtrim(BASE_URL, '/') . '/' . ltrim($imagen, '/');
            }
            return '/' . ltrim($imagen, '/');
        }


        if (DIRECTORY_SEPARATOR === '/' && strpos($imagen, '/') === 0 || (DIRECTORY_SEPARATOR === '\\' && preg_match('#^[A-Za-z]:\\\\#', $imagen))) {

            $real = @realpath($imagen);
            if ($real !== false && !empty($_SERVER['DOCUMENT_ROOT'])) {
                $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
                $realNorm = str_replace('\\', '/', $real);
                if (strpos($realNorm, $docRoot) === 0) {
                    $relative = '/' . ltrim(substr($realNorm, strlen($docRoot)), '/');
                    if (defined('BASE_URL') && BASE_URL) {
                        return rtrim(BASE_URL, '/') . $relative;
                    }
                    return $relative;
                }
            }
        }


        $candidate = rtrim(UPLOAD_DIR, '/\\') . '/' . basename($imagen);
        if (file_exists($candidate)) {
            $fname = basename($candidate);
            if (defined('BASE_URL') && BASE_URL) {
                return rtrim(BASE_URL, '/') . rtrim(UPLOAD_URL_PATH, '/') . '/' . rawurlencode($fname);
            }
            return rtrim(UPLOAD_URL_PATH, '/') . '/' . rawurlencode($fname);
        }


        if (defined('BASE_URL') && BASE_URL) {
            return rtrim(BASE_URL, '/') . '/' . rawurlencode($imagen);
        }

        return null;
    }
}


if (!function_exists('isLogged')) {
    function isLogged(): bool
    {
        return !empty($_SESSION['user_id']);
    }
}
if (!function_exists('isAdmin')) {
    function isAdmin(): bool
    {
        return !empty($_SESSION['is_admin']) || (!empty($_SESSION['role']) && strtolower((string)$_SESSION['role']) === 'admin');
    }
}
