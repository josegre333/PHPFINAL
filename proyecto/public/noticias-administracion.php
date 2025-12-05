<?php



require_once __DIR__ . '/../src/init.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();

if (!function_exists('isLogged') || !function_exists('isAdmin')) {
    header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/login.php');
    exit;
}
if (!isLogged() || !isAdmin()) {
    header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/login.php');
    exit;
}

$pdo = getPDO();
$errors = [];
$success = '';

$csrf = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(16));
$_SESSION['csrf_token'] = $csrf;

function esc($s)
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


function filePathToUrl(?string $path): ?string
{
    if (!$path) return null;
    if (filter_var($path, FILTER_VALIDATE_URL)) return $path;

    $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', DIRECTORY_SEPARATOR);
    if (!$docRoot) return null;

    $normPath = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
    $normDocRoot = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $docRoot);

    if (strpos($normPath, $normDocRoot) === 0) {
        $relative = substr($normPath, strlen($normDocRoot));
        return '/' . ltrim(str_replace(DIRECTORY_SEPARATOR, '/', $relative), '/');
    }
    return null;
}

if (!function_exists('noticia_image_url')) {
    function noticia_image_url($img)
    {
        if (empty($img)) return null;
        $img = trim($img);
        if (filter_var($img, FILTER_VALIDATE_URL)) return $img;
        if (strpos($img, '/') === 0) {
            if (defined('BASE_URL') && BASE_URL) {
                return rtrim(BASE_URL, '/') . $img;
            }
            return $img;
        }
        $base = '/uploads';
        if (defined('UPLOAD_URL_PATH') && UPLOAD_URL_PATH !== '') {
            $base = rtrim(UPLOAD_URL_PATH, '/');
        }
        if (strpos($base, '/') !== 0 && defined('BASE_URL') && BASE_URL) {
            return rtrim(BASE_URL, '/') . '/' . ltrim($base, '/') . '/' . ltrim($img, '/');
        }
        return rtrim($base, '/') . '/' . ltrim($img, '/');
    }
}


$defaultUploadsDir = rtrim($_SERVER['DOCUMENT_ROOT'] ?? (__DIR__ . '/..'), '/\\') . '/uploads/';

if (defined('UPLOAD_DIR') && UPLOAD_DIR !== '') {
    $tmp = UPLOAD_DIR;
    if (strpos($tmp, '/') !== 0 && !preg_match('#^[A-Za-z]:\\\\#', $tmp)) {
        $uploadDir = rtrim($_SERVER['DOCUMENT_ROOT'] ?? __DIR__, '/\\') . '/' . ltrim($tmp, '/\\') . '/';
    } else {
        $uploadDir = rtrim($tmp, '/\\') . '/';
    }
} else {
    $uploadDir = $defaultUploadsDir;
}

if (!is_dir($uploadDir)) {
    if (!@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $errors[] = 'No se pudo crear el directorio de uploads: ' . esc($uploadDir);
    }
}

$uploadUrlBase = '/uploads';
if (defined('UPLOAD_URL_PATH') && UPLOAD_URL_PATH !== '') {
    $uploadUrlBase = rtrim(UPLOAD_URL_PATH, '/');
}
if (strpos($uploadUrlBase, '/') !== 0 && defined('BASE_URL') && BASE_URL) {
    $uploadUrlBase = rtrim(BASE_URL, '/') . '/' . ltrim($uploadUrlBase, '/');
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $token = $_POST['csrf'] ?? '';
    if (empty($token) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)$token)) {
        $errors[] = 'Token CSRF inválido.';
    } else {
        if ($action === 'create' || $action === 'update') {
            $titulo = trim($_POST['titulo'] ?? '');
            $texto = trim($_POST['texto'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $idUser = (int)($_SESSION['user_id'] ?? 0);

            if ($titulo === '') $errors[] = 'El título es obligatorio.';
            if ($texto === '') $errors[] = 'El texto es obligatorio.';

            if ($fecha !== '') {
                $d = DateTime::createFromFormat('Y-m-d H:i:s', $fecha) ?: DateTime::createFromFormat('Y-m-d', $fecha);
                if (!$d) $errors[] = 'Fecha inválida. Usa formato YYYY-MM-DD o YYYY-MM-DD HH:MM:SS.';
                else $fecha = $d->format('Y-m-d H:i:s');
            } else {
                $fecha = date('Y-m-d H:i:s');
            }

            $imagenPath = null;
            if (!empty($_FILES['imagen']['name'])) {
                $f = $_FILES['imagen'];
                if ($f['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $fType = @mime_content_type($f['tmp_name']);
                    if (!in_array($fType, $allowed, true)) {
                        $errors[] = 'Tipo de imagen no permitido. Usa jpg, png, gif o webp.';
                    } else {
                        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) ?: 'jpg';
                        $safeExt = preg_match('/^[a-z0-9]+$/', $ext) ? $ext : 'jpg';
                        $name = bin2hex(random_bytes(10)) . '.' . $safeExt;
                        $dest = $uploadDir . $name;
                        if (!move_uploaded_file($f['tmp_name'], $dest)) {
                            $errors[] = 'Error al mover el archivo subido.';
                        } else {
                            @chmod($dest, 0644);
                            if (defined('BASE_URL') && BASE_URL && strpos($uploadUrlBase, 'http') === 0) {
                                $imagenPath = rtrim($uploadUrlBase, '/') . '/' . rawurlencode($name);
                            } elseif (defined('BASE_URL') && BASE_URL && strpos($uploadUrlBase, '/') !== 0) {
                                $imagenPath = rtrim(BASE_URL, '/') . '/' . ltrim($uploadUrlBase, '/') . '/' . rawurlencode($name);
                            } else {
                                $publicBase = (strpos($uploadUrlBase, '/') === 0) ? rtrim($uploadUrlBase, '/') : '/' . trim($uploadUrlBase, '/');
                                $imagenPath = $publicBase . '/' . rawurlencode($name);
                            }
                        }
                    }
                } else {
                    $errors[] = 'Error al subir imagen (código ' . (int)$f['error'] . ')';
                }
            }

            if (empty($errors)) {
                if ($action === 'create') {
                    $ins = $pdo->prepare('INSERT INTO noticias (titulo, imagen, texto, fecha, idUser) VALUES (?, ?, ?, ?, ?)');
                    $ins->execute([$titulo, $imagenPath, $texto, $fecha, $idUser]);
                    $success = 'Noticia creada correctamente.';
                } else {
                    $idNoticia = (int)($_POST['idNoticia'] ?? 0);
                    if ($idNoticia <= 0) {
                        $errors[] = 'ID de noticia inválido.';
                    } else {
                        if ($imagenPath === null) {
                            $upd = $pdo->prepare('UPDATE noticias SET titulo = ?, texto = ?, fecha = ? WHERE idNoticia = ?');
                            $upd->execute([$titulo, $texto, $fecha, $idNoticia]);
                        } else {
                            $sOld = $pdo->prepare('SELECT imagen FROM noticias WHERE idNoticia = ? LIMIT 1');
                            $sOld->execute([$idNoticia]);
                            $rowOld = $sOld->fetch(PDO::FETCH_ASSOC);
                            if ($rowOld && !empty($rowOld['imagen'])) {
                                $img = $rowOld['imagen'];
                                if (strpos($img, '/') === 0 && !empty($_SERVER['DOCUMENT_ROOT'])) {
                                    $filePath = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . $img;
                                    if (file_exists($filePath)) @unlink($filePath);
                                } else {
                                    $possible = $uploadDir . basename($img);
                                    if (file_exists($possible)) @unlink($possible);
                                }
                            }
                            $upd = $pdo->prepare('UPDATE noticias SET titulo = ?, imagen = ?, texto = ?, fecha = ? WHERE idNoticia = ?');
                            $upd->execute([$titulo, $imagenPath, $texto, $fecha, $idNoticia]);
                        }
                        $success = 'Noticia actualizada correctamente.';
                    }
                }
            }
        } elseif ($action === 'delete') {
            $idNoticia = (int)($_POST['idNoticia'] ?? 0);
            if ($idNoticia <= 0) {
                $errors[] = 'ID inválido para borrar.';
            } else {
                $s = $pdo->prepare('SELECT imagen FROM noticias WHERE idNoticia = ? LIMIT 1');
                $s->execute([$idNoticia]);
                $row = $s->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['imagen'])) {
                    $img = $row['imagen'];
                    if (strpos($img, '/') === 0 && !empty($_SERVER['DOCUMENT_ROOT'])) {
                        $filePath = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . $img;
                        if (file_exists($filePath)) @unlink($filePath);
                    } elseif (filter_var($img, FILTER_VALIDATE_URL)) {
                    } else {
                        $possible = $uploadDir . basename($img);
                        if (file_exists($possible)) @unlink($possible);
                    }
                }
                $d = $pdo->prepare('DELETE FROM noticias WHERE idNoticia = ?');
                $d->execute([$idNoticia]);
                $success = 'Noticia borrada.';
            }
        }
    }
}


$stmt = $pdo->query('SELECT n.*, u.usuario FROM noticias n LEFT JOIN users_login u ON n.idUser = u.idUser ORDER BY fecha DESC');
$noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$editing = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    if ($eid > 0) {
        $q = $pdo->prepare('SELECT * FROM noticias WHERE idNoticia = ? LIMIT 1');
        $q->execute([$eid]);
        $editing = $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}


$uid = (int)($_SESSION['user_id'] ?? 0);
$user = [];
if ($uid && $pdo instanceof PDO) {
    $stmtUser = $pdo->prepare('SELECT d.*, l.usuario FROM users_data d JOIN users_login l ON d.idUser = l.idUser WHERE d.idUser = ? LIMIT 1');
    $stmtUser->execute([$uid]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];
}
$avatarCandidate = $user['avatar'] ?? null;
$svgPlaceholder = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160"><rect width="100%" height="100%" fill="#f3f6ff"/></svg>');
if ($avatarCandidate) {
    if (filter_var($avatarCandidate, FILTER_VALIDATE_URL)) {
        $avatarUrl = $avatarCandidate;
    } elseif (strpos($avatarCandidate, '/') === 0) {
        $avatarUrl = (defined('BASE_URL') && BASE_URL) ? rtrim(BASE_URL, '/') . $avatarCandidate : $avatarCandidate;
    } else {
        $possible = __DIR__ . '/../' . ltrim($avatarCandidate, '/');
        $avatarUrl = file_exists($possible) ? (filePathToUrl(realpath($possible)) ?: null) : null;
        if (!$avatarUrl) {
            if (defined('UPLOAD_URL_PATH') && UPLOAD_URL_PATH !== '') {
                $avatarUrl = rtrim(UPLOAD_URL_PATH, '/') . '/' . ltrim($avatarCandidate, '/');
                if (defined('BASE_URL') && BASE_URL && strpos($avatarUrl, '/') === 0) {
                    $avatarUrl = rtrim(BASE_URL, '/') . $avatarUrl;
                }
            } else {
                $avatarUrl = '/' . ltrim($avatarCandidate, '/');
            }
        }
    }
} else {
    $avatarUrl = $svgPlaceholder;
}

$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$bgImage = '../image/logo8.jpg';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Noticias - Administración</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        html,
        body {
            height: 100%;
            margin: 0
        }

        body {
            display: flex;
            flex-direction: column;
            font-family: Arial, Helvetica, sans-serif;
            min-height: 100vh;
            background-image: url('<?= esc($bgImage) ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: #222
        }

        :root {
            --primary: #0b63ff;
            --card-bg: rgba(255, 255, 255, 0.96)
        }

        * {
            box-sizing: border-box
        }

        header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(6px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06)
        }

        .nav-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 18px
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px
        }

        .logo img {
            height: 42px;
            border-radius: 6px
        }

        nav ul {
            list-style: none;
            display: flex;
            gap: 16px;
            margin: 0;
            padding: 0;
            align-items: center
        }

        nav a {
            padding: 8px 10px;
            border-radius: 6px;
            text-decoration: none;
            color: #374151;
            font-weight: 600
        }

        nav a.active {
            background: #eef2ff;
            color: #0b2161;
            font-weight: 700
        }

        .profile-area {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            background: transparent;
            border: none;
            cursor: default;
            font-weight: 700
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(0, 0, 0, 0.06)
        }


        .admin-toggle-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 6px;
            border: 1px solid transparent;
            background: transparent;
            cursor: pointer
        }

        .admin-toggle-btn:hover {
            background: rgba(11, 99, 255, 0.06)
        }

        .admin-toggle-btn .chev {
            transition: transform .25s ease;
            transform-origin: center
        }

        .admin-toggle-btn[aria-expanded="true"] .chev {
            transform: rotate(180deg)
        }


        .profile-dropdown-fixed {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            min-width: 190px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            padding: 6px 0;
            display: flex;
            flex-direction: column;
            z-index: 1300;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: max-height .28s cubic-bezier(.2, .9, .2, 1), opacity .22s ease
        }

        .profile-dropdown-fixed.open {
            max-height: 420px;
            opacity: 1
        }

        .profile-dropdown-fixed a {
            display: block;
            padding: 10px 12px;
            text-decoration: none;
            color: #333;
            font-size: 14px
        }

        .profile-dropdown-fixed a:hover {
            background: #f2f6ff;
            color: #005eff
        }

        .admin-link {
            color: #0b63ff;
            font-weight: 600
        }

        .page-wrapper {
            flex: 1
        }

        .wrap {
            max-width: 1100px;
            margin: 18px auto;
            padding: 16px
        }

        .card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12)
        }

        h1 {
            text-align: center;
            color: var(--primary);
            margin: 6px 0 18px
        }

        .cols {
            display: flex;
            gap: 16px;
            align-items: flex-start
        }

        .col {
            background: var(--card-bg);
            padding: 0;
            border-radius: 8px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
            overflow: hidden
        }

        .col.left {
            width: 360px
        }

        .col.right {
            flex: 1
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.98);
            border-bottom: 1px solid #eef2f8
        }

        .section-body {
            padding: 12px
        }

        label {
            font-weight: 700;
            font-size: 13px;
            display: block;
            margin-top: 8px
        }

        input[type=text],
        input[type=date],
        textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box
        }

        textarea {
            min-height: 150px;
            resize: vertical
        }

        button.primary {
            padding: 8px 12px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700
        }

        .msg {
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 10px
        }

        .msg.success {
            background: #ecfdf5;
            color: #064e3b
        }

        .msg.error {
            background: #fff1f0;
            color: #7a1111
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px
        }

        th,
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
            vertical-align: top
        }

        .thumb {
            width: 80px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #eee;
            display: block
        }

        .small-muted {
            font-size: 12px;
            color: #666
        }

        .btn-muted {
            text-decoration: none;
            color: #333;
            background: #fff;
            padding: 8px 10px;
            border-radius: 6px;
            border: 1px solid #eee;
            font-weight: 600
        }

        @media(max-width:900px) {
            .cols {
                flex-direction: column
            }

            .col.left {
                width: 100%
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="nav-inner">
            <div class="logo">
                <img src="../image/barra_logo.jpeg" alt="Logo">
                <strong style="color:#0b2161">Ortodoncia Madrid</strong>
            </div>

            <div style="display:flex;align-items:center;gap:14px;">
                <nav>
                    <ul style="display:flex;gap:10px;margin:0;padding:0;align-items:center;">
                        <li><a class="<?= $current === 'index.php' ? 'active' : '' ?>" href="<?= esc(rtrim(BASE_URL, '/') . '/index.php') ?>">Inicio</a></li>
                        <li><a class="<?= $current === 'noticias.php' ? 'active' : '' ?>" href="<?= esc(rtrim(BASE_URL, '/') . '/noticias.php') ?>">Noticias</a></li>
                        <li><a class="<?= $current === 'registro.php' ? 'active' : '' ?>" href="<?= esc(rtrim(BASE_URL, '/') . '/registro.php') ?>">Registro</a></li>
                        <li><a class="<?= $current === 'login.php' ? 'active' : '' ?>" href="<?= esc(rtrim(BASE_URL, '/') . '/login.php') ?>">Login</a></li>
                    </ul>
                </nav>

                <div class="profile-area" aria-live="polite">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <button class="profile-btn" type="button" aria-haspopup="false" tabindex="-1" style="cursor:default">
                            <img class="avatar" src="<?= esc($avatarUrl) ?>" alt="<?= esc($user['nombre'] ?? $user['usuario'] ?? 'Usuario') ?>">
                            <span style="font-weight:700;color:#0b63ff;"><?= esc($user['usuario'] ?? $user['nombre'] ?? 'Perfil') ?></span>
                        </button>

                        <button id="adminToggleBtnNews" class="admin-toggle-btn" type="button"
                            aria-controls="profileMenuFixedNews" aria-expanded="false" title="Mostrar opciones de administración">
                            <svg class="chev" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                                <path d="M6 9l6 6 6-6" stroke="#0b2161" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>

                    <div id="profileMenuFixedNews" class="profile-dropdown-fixed" role="menu" aria-hidden="true">
                        <?php if (isAdmin()): ?>
                            <a href="<?= esc(rtrim(BASE_URL, '/') . '/usuarios-administracion.php') ?>" class="admin-link" role="menuitem">Usuarios-Administración</a>
                            <a href="<?= esc(rtrim(BASE_URL, '/') . '/citaciones-administracion.php') ?>" class="admin-link" role="menuitem">Citaciones-Administración</a>
                            <a href="<?= esc(rtrim(BASE_URL, '/') . '/noticias-administracion.php') ?>" class="admin-link" role="menuitem">Noticias-Administración</a>
                            <hr style="margin:6px 0;border:none;border-top:1px solid #eee">
                        <?php endif; ?>

                        <a href="<?= esc(rtrim(BASE_URL, '/') . '/perfil.php') ?>" role="menuitem">Mi perfil</a>
                        <a href="<?= esc(rtrim(BASE_URL, '/') . '/citaciones.php') ?>" role="menuitem">Mis citas</a>
                        <a href="<?= esc(rtrim(BASE_URL, '/') . '/logout.php') ?>" role="menuitem">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="page-wrapper">
        <div class="wrap">

            <?php if (!empty($success)): ?>
                <div class="msg success"><?= esc($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="msg error">
                    <ul style="margin:0;padding-left:18px;">
                        <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="cols">

                <div class="col left">
                    <div class="section-header">
                        <h2>Noticias - Administración</h2>
                        <a href="<?= esc(rtrim(BASE_URL, '/') . '/perfil.php') ?>" class="btn-muted">Volver al perfil</a>
                    </div>
                    <div class="section-body">
                        <h3 style="margin-top:0;"><?= $editing ? 'Editar noticia' : 'Crear nueva noticia' ?></h3>
                        <form method="post" enctype="multipart/form-data" accept-charset="utf-8">
                            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                            <?php if ($editing): ?>
                                <input type="hidden" name="idNoticia" value="<?= (int)$editing['idNoticia'] ?>">
                            <?php endif; ?>

                            <label>Título</label>
                            <input type="text" name="titulo" value="<?= esc($editing['titulo'] ?? '') ?>">

                            <label>Texto</label>
                            <textarea name="texto"><?= esc($editing['texto'] ?? '') ?></textarea>

                            <label>Fecha (YYYY-MM-DD o YYYY-MM-DD HH:MM:SS)</label>
                            <input type="text" name="fecha" value="<?= esc($editing['fecha'] ?? date('Y-m-d H:i:s')) ?>">

                            <label>Imagen (opcional)</label>
                            <input type="file" name="imagen" accept="image/*">
                            <?php if (!empty($editing['imagen'])):
                                $imgUrl = noticia_image_url($editing['imagen']);
                            ?>
                                <div style="margin-top:8px;">
                                    <img src="<?= esc($imgUrl ?? ($uploadUrlBase . '/no-image.png')) ?>" style="width:120px;height:70px;object-fit:cover;border-radius:6px;border:1px solid #eee;" alt="Imagen actual">
                                    <div class="small-muted">Imagen actual</div>
                                </div>
                            <?php endif; ?>

                            <div style="margin-top:12px;">
                                <button type="submit" class="primary"><?= $editing ? 'Actualizar' : 'Crear' ?></button>
                                <a href="<?= esc(basename($_SERVER['PHP_SELF'])) ?>" style="margin-left:8px;text-decoration:none;color:#333;background:#f2f2f2;padding:8px;border-radius:6px;">Nuevo</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col right">
                    <div class="section-header">
                        <h2>Todas las noticias (<?= count($noticias) ?>)</h2>
                        <div></div>
                    </div>
                    <div class="section-body">
                        <?php if (empty($noticias)): ?>
                            <p class="small-muted">No hay noticias aún.</p>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Imagen</th>
                                        <th>Fecha</th>
                                        <th>Autor</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($noticias as $n):
                                        $thumbUrl = !empty($n['imagen']) ? noticia_image_url($n['imagen']) : null;
                                    ?>
                                        <tr>
                                            <td style="max-width:420px;">
                                                <strong><?= esc($n['titulo']) ?></strong>
                                                <div class="small-muted"><?= strlen($n['texto']) > 200 ? esc(substr($n['texto'], 0, 200)) . '...' : esc($n['texto']) ?></div>
                                            </td>
                                            <td>
                                                <?php if (!empty($thumbUrl)): ?>
                                                    <img src="<?= esc($thumbUrl) ?>" alt="" class="thumb">
                                                <?php else: ?>
                                                    <div class="small-muted">Sin imagen</div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= esc($n['fecha']) ?></td>
                                            <td><?= esc($n['usuario'] ?? $n['idUser']) ?></td>
                                            <td class="actions">
                                                <a href="?edit=<?= (int)$n['idNoticia'] ?>" style="text-decoration:none;padding:6px 8px;background:#e6f0ff;border-radius:6px;color:#0b63ff;">Editar</a>

                                                <form method="post" style="display:inline;" onsubmit="return confirm('¿Borrar noticia?');">
                                                    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="idNoticia" value="<?= (int)$n['idNoticia'] ?>">
                                                    <button type="submit" style="background:#ff4d4f;color:#fff;border:none;padding:6px 8px;border-radius:6px;cursor:pointer;">Borrar</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div style="margin-bottom:10px;font-size:15px;line-height:1.6;">
            <strong>Ortodoncia Madrid</strong><br>
            📍 Calle Lisboa 31, Madrid, España<br>
            📞 <a href="tel:+34123456789" style="color:#8EDBFF;text-decoration:none;">+34 6735402</a><br>
            ✉️ <a href="mailto:info@ortodonciamadrid.com" style="color:#8EDBFF;text-decoration:none;">ortodonciamadrid@gmail.com</a>
        </div>

        <div style="margin-bottom:12px;">
            <a href="https://www.instagram.com" target="_blank" style="margin-right:12px;">
                <img src="https://cdn-icons-png.flaticon.com/512/2111/2111463.png" alt="Instagram" width="30" height="30">
            </a>
            <a href="https://www.facebook.com" target="_blank" style="margin-right:12px;">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733547.png" alt="Facebook" width="30" height="30">
            </a>
            <a href="https://wa.me/34123456789" target="_blank">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733585.png" alt="WhatsApp" width="30" height="30">
            </a>
        </div>

        © <?= date('Y') ?> Ortodoncia Madrid — Politicas de Privacidad y Terminos Generales en Uso.
    </footer>

    <script>
        (function() {
            const toggleBtn = document.getElementById('adminToggleBtnNews');
            const menu = document.getElementById('profileMenuFixedNews');
            if (!toggleBtn || !menu) return;


            const storageKey = 'adminMenuCollapsed_news';
            const stored = localStorage.getItem(storageKey);

            const startCollapsed = stored === null ? true : (stored === 'true');

            function setOpen(open, save = true) {
                if (open) {
                    menu.classList.add('open');
                    menu.setAttribute('aria-hidden', 'false');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                    toggleBtn.title = 'Ocultar opciones de administración';
                } else {
                    menu.classList.remove('open');
                    menu.setAttribute('aria-hidden', 'true');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                    toggleBtn.title = 'Mostrar opciones de administración';
                }
                if (save) localStorage.setItem(storageKey, (!open).toString());
            }

            setOpen(!startCollapsed, false);

            toggleBtn.addEventListener('click', function(e) {
                const isOpen = toggleBtn.getAttribute('aria-expanded') === 'true';
                setOpen(!isOpen, true);
            });


            document.addEventListener('click', function(e) {
                const inside = e.target.closest && (e.target.closest('#profileMenuFixedNews') || e.target.closest('#adminToggleBtnNews') || e.target.closest('.profile-btn'));
                if (!inside) setOpen(false, true);
            });


            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') setOpen(false, true);
            });
        })();
    </script>
</body>

</html>