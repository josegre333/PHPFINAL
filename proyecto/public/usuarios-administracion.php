<?php

declare(strict_types=1);


require_once __DIR__ . '/../src/init.php';

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!function_exists('h')) {
    function h($s): string
    {
        return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}


$baseUrl = defined('BASE_URL') && BASE_URL ? rtrim((string) BASE_URL, '/') . '/' : '/';


if (!function_exists('isLogged') || !function_exists('isAdmin')) {
    header('Location: ' . $baseUrl . 'login.php');
    exit;
}
if (!isLogged() || !isAdmin()) {
    header('Location: ' . $baseUrl . 'login.php');
    exit;
}


$pdo = getPDO();
$errors = [];
$success = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = (string)$_SESSION['csrf_token'];


$svgDefaultAvatar = 'data:image/svg+xml;utf8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 48 48">'
        . '<rect width="100%" height="100%" fill="#e6eefc"/>'
        . '<circle cx="24" cy="16" r="10" fill="#cfe2ff"/>'
        . '<path d="M4 44c0-11.046 10.954-20 20-20s20 8.954 20 20" fill="#d7eafe"/>'
        . '</svg>'
);
$defaultAvatarPath = __DIR__ . '/../image/default-avatar.png';
$defaultAvatarUrl = file_exists($defaultAvatarPath) ? '/image/default-avatar.png' : $svgDefaultAvatar;

$currentUserName = $_SESSION['usuario'] ?? 'Admin';
$avatarSrc = $defaultAvatarUrl;
try {
    $stmtMe = $pdo->prepare('SELECT l.usuario, d.avatar FROM users_login l LEFT JOIN users_data d ON l.idUser = d.idUser WHERE l.idUser = ? LIMIT 1');
    $stmtMe->execute([(int)($_SESSION['user_id'] ?? 0)]);
    $me = $stmtMe->fetch(PDO::FETCH_ASSOC);
    if ($me) {
        $currentUserName = $me['usuario'] ?: $currentUserName;
        if (!empty($me['avatar'])) {
            $candidate = (string)$me['avatar'];
            if (filter_var($candidate, FILTER_VALIDATE_URL)) {
                $avatarSrc = $candidate;
            } elseif (strpos($candidate, '/') === 0) {
                $avatarSrc = $candidate;
            } else {
                $possible = realpath(__DIR__ . '/../' . ltrim($candidate, '/\\'));
                if ($possible && file_exists($possible)) {
                    if (!empty($_SERVER['DOCUMENT_ROOT'])) {
                        $docRoot = rtrim(realpath((string)$_SERVER['DOCUMENT_ROOT']), DIRECTORY_SEPARATOR);
                        $real = str_replace('\\', '/', $possible);
                        $docRootNorm = str_replace('\\', '/', $docRoot);
                        if ($docRoot && strpos($real, $docRootNorm) === 0) {
                            $avatarSrc = '/' . ltrim(str_replace($docRootNorm, '', $real), '/');
                        } else {
                            $avatarSrc = '/' . ltrim($candidate, '/');
                        }
                    } else {
                        $avatarSrc = '/' . ltrim($candidate, '/');
                    }
                } else {
                    $avatarSrc = '/' . ltrim($candidate, '/');
                }
            }
        }
    }
} catch (Throwable $e) {
    $avatarSrc = $defaultAvatarUrl;
}


$allowedSex = ['M', 'F', 'Otro', 'Prefiero no decirlo', ''];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'create_user') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $token)) {
        $errors[] = 'Token CSRF inválido.';
    } else {
        $usuario = trim((string)($_POST['usuario'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = trim((string)($_POST['role'] ?? 'user'));
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $apellidos = trim((string)($_POST['apellidos'] ?? ''));
        $emailRaw = trim((string)($_POST['email'] ?? ''));
        $email = $emailRaw && filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ? $emailRaw : null;
        $fecha_nacimiento = trim((string)($_POST['fecha_nacimiento'] ?? '')) ?: null;
        $direccion = trim((string)($_POST['direccion'] ?? ''));
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $sexo = trim((string)($_POST['sexo'] ?? ''));

        $sexoLower = strtolower($sexo);
        if (in_array($sexoLower, ['m', 'masculino'], true)) $sexo = 'M';
        elseif (in_array($sexoLower, ['f', 'femenino'], true)) $sexo = 'F';
        elseif ($sexoLower === 'otro') $sexo = 'Otro';
        elseif ($sexoLower === 'prefiero no decirlo' || $sexoLower === 'prefiero_no_decirlo') $sexo = 'Prefiero no decirlo';
        elseif (!in_array($sexo, $allowedSex, true)) $sexo = '';

        if ($usuario === '') $errors[] = 'Usuario obligatorio.';
        if ($password === '') $errors[] = 'Contraseña obligatoria.';
        if (!$email) $errors[] = 'Email inválido.';
        $role = ($role === 'admin') ? 'admin' : 'user';

        if (empty($errors)) {
            $s = $pdo->prepare('SELECT 1 FROM users_login WHERE usuario = ? LIMIT 1');
            $s->execute([$usuario]);
            if ($s->fetch()) $errors[] = 'El nombre de usuario ya existe.';

            $s2 = $pdo->prepare('SELECT 1 FROM users_data WHERE email = ? LIMIT 1');
            $s2->execute([$email]);
            if ($s2->fetch()) $errors[] = 'El email ya está en uso.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $insData = $pdo->prepare('INSERT INTO users_data (nombre, apellidos, email, fecha_nacimiento, sexo, direccion, telefono) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $insData->execute([$nombre, $apellidos, $email, $fecha_nacimiento, $sexo, $direccion, $telefono]);
                $newId = (int)$pdo->lastInsertId();

                if ($newId <= 0) {
                    throw new Exception('No se obtuvo id del nuevo usuario (users_data). Comprueba que users_data.idUser sea AUTO_INCREMENT.');
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $insLogin = $pdo->prepare('INSERT INTO users_login (idUser, usuario, password, rol) VALUES (?, ?, ?, ?)');
                $insLogin->execute([$newId, $usuario, $hash, $role]);

                $pdo->commit();
                $success = 'Usuario creado correctamente.';
                $_POST = [];
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Error al crear usuario: ' . $e->getMessage();
            }
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'update_user') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $token)) {
        $errors[] = 'Token CSRF inválido.';
    } else {
        $id = (int)($_POST['idUser'] ?? 0);
        $usuario = trim((string)($_POST['usuario'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = trim((string)($_POST['role'] ?? 'user'));
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $apellidos = trim((string)($_POST['apellidos'] ?? ''));
        $emailRaw = trim((string)($_POST['email'] ?? ''));
        $email = $emailRaw && filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ? $emailRaw : null;
        $fecha_nacimiento = trim((string)($_POST['fecha_nacimiento'] ?? '')) ?: null;
        $direccion = trim((string)($_POST['direccion'] ?? ''));
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $sexo = trim((string)($_POST['sexo'] ?? ''));

        $sexoLower = strtolower($sexo);
        if (in_array($sexoLower, ['m', 'masculino'], true)) $sexo = 'M';
        elseif (in_array($sexoLower, ['f', 'femenino'], true)) $sexo = 'F';
        elseif ($sexoLower === 'otro') $sexo = 'Otro';
        elseif ($sexoLower === 'prefiero no decirlo' || $sexoLower === 'prefiero_no_decirlo') $sexo = 'Prefiero no decirlo';
        elseif (!in_array($sexo, $allowedSex, true)) $sexo = '';

        if ($id <= 0) $errors[] = 'Usuario inválido.';
        if ($usuario === '') $errors[] = 'Usuario obligatorio.';
        if (!$email) $errors[] = 'Email inválido.';
        $role = ($role === 'admin') ? 'admin' : 'user';

        if (empty($errors)) {
            $s = $pdo->prepare('SELECT 1 FROM users_login WHERE usuario = ? AND idUser != ? LIMIT 1');
            $s->execute([$usuario, $id]);
            if ($s->fetch()) $errors[] = 'El nombre de usuario ya está en uso por otro usuario.';

            $s2 = $pdo->prepare('SELECT 1 FROM users_data WHERE email = ? AND idUser != ? LIMIT 1');
            $s2->execute([$email, $id]);
            if ($s2->fetch()) $errors[] = 'El email ya está en uso por otro usuario.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $u2 = $pdo->prepare('UPDATE users_data SET nombre = ?, apellidos = ?, email = ?, fecha_nacimiento = ?, sexo = ?, direccion = ?, telefono = ? WHERE idUser = ?');
                $u2->execute([$nombre, $apellidos, $email, $fecha_nacimiento, $sexo, $direccion, $telefono, $id]);

                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $u1 = $pdo->prepare('UPDATE users_login SET usuario = ?, password = ?, rol = ? WHERE idUser = ?');
                    $u1->execute([$usuario, $hash, $role, $id]);
                } else {
                    $u1 = $pdo->prepare('UPDATE users_login SET usuario = ?, rol = ? WHERE idUser = ?');
                    $u1->execute([$usuario, $role, $id]);
                }

                $pdo->commit();
                $success = 'Usuario actualizado correctamente.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Error al actualizar usuario: ' . $e->getMessage();
            }
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'delete_user') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $token)) {
        $errors[] = 'Token CSRF inválido.';
    } else {
        $id = (int)($_POST['idUser'] ?? 0);
        if ($id <= 0) {
            $errors[] = 'Usuario inválido.';
        } else {
            $selfId = (int)($_SESSION['user_id'] ?? 0);
            if ($selfId === $id) {
                $errors[] = 'No puedes borrar tu propia cuenta mientras estés logueado.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $d1 = $pdo->prepare('DELETE FROM users_data WHERE idUser = ?');
                    $d1->execute([$id]);
                    $d2 = $pdo->prepare('DELETE FROM users_login WHERE idUser = ?');
                    $d2->execute([$id]);
                    $pdo->commit();
                    $success = 'Usuario borrado correctamente.';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = 'Error al borrar usuario: ' . $e->getMessage();
                }
            }
        }
    }
}


$users = [];
try {
    $q = $pdo->query('SELECT l.idUser, l.usuario, l.rol, d.nombre, d.apellidos, d.email, d.fecha_nacimiento, d.sexo, d.direccion, d.telefono
                      FROM users_login l
                      LEFT JOIN users_data d ON l.idUser = d.idUser
                      ORDER BY l.idUser DESC');
    $users = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $errors[] = 'No se pudieron cargar los usuarios: ' . $e->getMessage();
}

$editUser = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    if ($eid > 0) {
        $sth = $pdo->prepare('SELECT l.idUser, l.usuario, l.rol, d.nombre, d.apellidos, d.email, d.fecha_nacimiento, d.sexo, d.direccion, d.telefono
                              FROM users_login l
                              LEFT JOIN users_data d ON l.idUser = d.idUser
                              WHERE l.idUser = ? LIMIT 1');
        $sth->execute([$eid]);
        $editUser = $sth->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Usuarios - Administración</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        * {
            box-sizing: border-box
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            font-family: Arial, Helvetica, sans-serif
        }

        body {
            background-image: url('../image/logo8.jpg');
            background-size: cover;
            background-position: center;
            color: #222
        }

        .navbar {
            width: 100%;
            background: rgba(255, 255, 255, 0.97);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 16px;
            position: sticky;
            top: 0;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.06);
            z-index: 999
        }

        .navbar-inner {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            font-size: 16px;
            color: #003
        }

        .logo img {
            height: 32px;
            width: 32px;
            object-fit: cover;
            border-radius: 6px
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-size: 14px
        }

        .nav-links a:hover {
            color: #005eff
        }

        .profile-area {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto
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
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid rgba(0, 0, 0, 0.06)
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

        main {
            max-width: 1100px;
            margin: 64px auto 40px;
            background: rgba(255, 255, 255, 0.94);
            padding: 18px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06)
        }

        h1 {
            margin-top: 0;
            font-size: 20px
        }

        .grid {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 18px
        }

        .card {
            background: #fff;
            padding: 14px;
            border-radius: 8px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.04)
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="date"],
        select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-top: 6px;
            font-size: 14px
        }

        button.primary {
            padding: 8px 12px;
            border-radius: 8px;
            background: #0b63ff;
            color: #fff;
            border: none;
            font-weight: 700;
            cursor: pointer
        }

        button.danger {
            padding: 6px 10px;
            border-radius: 8px;
            background: #dc2626;
            color: #fff;
            border: none;
            font-weight: 700;
            cursor: pointer
        }

        .muted-link {
            display: inline-block;
            padding: 6px 10px;
            background: #eee;
            border-radius: 6px;
            text-decoration: none;
            color: #333
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th,
        td {
            padding: 8px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 14px
        }

        .actions {
            display: flex;
            gap: 8px
        }

        .msg-success {
            background: #ecfdf5;
            color: #064e3b;
            padding: 8px;
            border-radius: 6px;
            margin-bottom: 10px
        }

        .msg-error {
            background: #fff1f0;
            color: #7a1111;
            padding: 8px;
            border-radius: 6px;
            margin-bottom: 10px
        }

        @media(max-width:900px) {
            .grid {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body>
    <nav class="navbar" role="navigation" aria-label="Top">
        <div class="navbar-inner">
            <div class="logo">

                <?php

                $logoCandidate = __DIR__ . '/../image/barra_logo.jpeg';
                $logoUrl = file_exists($logoCandidate) ? '../image/barra_logo.jpeg' : '';
                ?>

                <?php if ($logoUrl): ?>
                    <img src="<?= h($logoUrl) ?>" alt="Logo">
                <?php endif; ?>

                <span>Ortodoncia Madrid</span>
            </div>


            <div style="display:flex;align-items:center;gap:16px;width:100%;justify-content:flex-end;">
                <div class="nav-links" role="navigation" aria-label="Main menu">
                    <a href="<?= h($baseUrl) ?>index.php">Inicio</a>
                    <a href="<?= h($baseUrl) ?>noticias.php">Noticias</a>
                    <a href="<?= h($baseUrl) ?>perfil.php">Perfil</a>
                </div>

                <?php if (isLogged()): ?>
                    <div class="profile-area" aria-live="polite">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <button class="profile-btn" type="button" aria-haspopup="false" tabindex="-1" style="cursor:default">
                                <img class="avatar" src="<?= h($avatarSrc) ?>" alt="<?= h($currentUserName) ?>" onerror="this.onerror=null;this.src='/image/default-avatar.png'">
                                <span style="font-weight:700;color:#0b63ff;"><?= h($currentUserName) ?></span>
                            </button>

                            <button id="adminToggleBtn" class="admin-toggle-btn" type="button"
                                aria-controls="profileMenuFixed" aria-expanded="false" title="Mostrar opciones de administración">
                                <svg class="chev" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M6 9l6 6 6-6" stroke="#0b2161" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                        </div>

                        <div id="profileMenuFixed" class="profile-dropdown-fixed" role="menu" aria-hidden="true">
                            <?php if (isAdmin()): ?>
                                <a href="<?= h($baseUrl) ?>usuarios-administracion.php" class="admin-link" role="menuitem">Usuarios-Administración</a>
                                <a href="<?= h($baseUrl) ?>citaciones-administracion.php" class="admin-link" role="menuitem">Citaciones-Administración</a>
                                <a href="<?= h($baseUrl) ?>noticias-administracion.php" class="admin-link" role="menuitem">Noticias-Administración</a>
                                <hr style="margin:6px 0;border:none;border-top:1px solid #eee">
                            <?php endif; ?>

                            <a href="<?= h($baseUrl) ?>perfil.php" role="menuitem">Mi perfil</a>
                            <a href="<?= h($baseUrl) ?>citaciones.php" role="menuitem">Mis citas</a>
                            <a href="<?= h($baseUrl) ?>logout.php" role="menuitem" style="color:#d9534f;font-weight:700">Cerrar sesión</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main>
        <h1>Usuarios - Administración</h1>

        <?php if (!empty($success)): ?><div class="msg-success"><?= h($success) ?></div><?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="msg-error">
                <ul style="margin:0 0 0 18px;padding:0;"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <div class="grid">
            <div class="card">
                <?php if ($editUser): ?>
                    <h2>Editar usuario (ID <?= (int)$editUser['idUser'] ?>)</h2>
                    <form method="post" action="">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="update_user">
                        <input type="hidden" name="idUser" value="<?= (int)$editUser['idUser'] ?>">

                        <label>Usuario
                            <input type="text" name="usuario" value="<?= h($editUser['usuario'] ?? '') ?>">
                        </label>

                        <label>Contraseña (dejar vacía para no cambiarla)
                            <input type="password" name="password" value="">
                        </label>

                        <label>Rol
                            <select name="role">
                                <option value="user" <?= (($editUser['rol'] ?? '') === 'user') ? 'selected' : '' ?>>Usuario</option>
                                <option value="admin" <?= (($editUser['rol'] ?? '') === 'admin') ? 'selected' : '' ?>>Administrador</option>
                            </select>
                        </label>

                        <label>Nombre
                            <input type="text" name="nombre" value="<?= h($editUser['nombre'] ?? '') ?>">
                        </label>

                        <label>Apellidos
                            <input type="text" name="apellidos" value="<?= h($editUser['apellidos'] ?? '') ?>">
                        </label>

                        <label>Email
                            <input type="email" name="email" value="<?= h($editUser['email'] ?? '') ?>">
                        </label>

                        <label>Fecha de nacimiento
                            <input type="date" name="fecha_nacimiento" value="<?= h($editUser['fecha_nacimiento'] ?? '') ?>">
                        </label>

                        <label>Sexo
                            <select name="sexo">
                                <option value="" <?= (($editUser['sexo'] ?? '') === '') ? 'selected' : '' ?>>-- Selecciona --</option>
                                <option value="M" <?= (($editUser['sexo'] ?? '') === 'M') ? 'selected' : '' ?>>Masculino</option>
                                <option value="F" <?= (($editUser['sexo'] ?? '') === 'F') ? 'selected' : '' ?>>Femenino</option>
                                <option value="Otro" <?= (($editUser['sexo'] ?? '') === 'Otro') ? 'selected' : '' ?>>Otro</option>
                                <option value="Prefiero no decirlo" <?= (($editUser['sexo'] ?? '') === 'Prefiero no decirlo') ? 'selected' : '' ?>>Prefiero no decirlo</option>
                            </select>
                        </label>

                        <label>Dirección
                            <input type="text" name="direccion" value="<?= h($editUser['direccion'] ?? '') ?>" placeholder="Calle, número, ciudad, CP...">
                        </label>

                        <label>Teléfono
                            <input type="text" name="telefono" value="<?= h($editUser['telefono'] ?? '') ?>" placeholder="Teléfono">
                        </label>

                        <div style="display:flex;gap:8px;margin-top:8px;">
                            <button type="submit" class="primary">Actualizar</button>
                            <a class="muted-link" href="<?= h($baseUrl) ?>usuarios-administracion.php">Cancelar</a>
                        </div>
                    </form>
                <?php else: ?>
                    <h2>Crear nuevo usuario</h2>
                    <form method="post" action="">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="create_user">

                        <label>Usuario
                            <input type="text" name="usuario" value="<?= h($_POST['usuario'] ?? '') ?>">
                        </label>

                        <label>Contraseña
                            <input type="password" name="password" value="">
                        </label>

                        <label>Rol
                            <select name="role">
                                <option value="user" <?= (($_POST['role'] ?? '') === 'user') ? 'selected' : '' ?>>Usuario</option>
                                <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Administrador</option>
                            </select>
                        </label>

                        <label>Nombre
                            <input type="text" name="nombre" value="<?= h($_POST['nombre'] ?? '') ?>">
                        </label>

                        <label>Apellidos
                            <input type="text" name="apellidos" value="<?= h($_POST['apellidos'] ?? '') ?>">
                        </label>

                        <label>Email
                            <input type="email" name="email" value="<?= h($_POST['email'] ?? '') ?>">
                        </label>

                        <label>Fecha de nacimiento
                            <input type="date" name="fecha_nacimiento" value="<?= h($_POST['fecha_nacimiento'] ?? '') ?>">
                        </label>

                        <label>Sexo
                            <select name="sexo">
                                <option value="" <?= (($_POST['sexo'] ?? '') === '') ? 'selected' : '' ?>>-- Selecciona --</option>
                                <option value="M" <?= (($_POST['sexo'] ?? '') === 'M') ? 'selected' : '' ?>>Masculino</option>
                                <option value="F" <?= (($_POST['sexo'] ?? '') === 'F') ? 'selected' : '' ?>>Femenino</option>
                                <option value="Otro" <?= (($_POST['sexo'] ?? '') === 'Otro') ? 'selected' : '' ?>>Otro</option>
                                <option value="Prefiero no decirlo" <?= (($_POST['sexo'] ?? '') === 'Prefiero no decirlo') ? 'selected' : '' ?>>Prefiero no decirlo</option>
                            </select>
                        </label>

                        <label>Dirección
                            <input type="text" name="direccion" value="<?= h($_POST['direccion'] ?? '') ?>" placeholder="Calle, número, ciudad, CP...">
                        </label>

                        <label>Teléfono
                            <input type="text" name="telefono" value="<?= h($_POST['telefono'] ?? '') ?>" placeholder="Teléfono">
                        </label>

                        <div style="display:flex;gap:8px;margin-top:8px;">
                            <button type="submit" class="primary">Crear usuario</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Lista de usuarios (<?= count($users) ?>)</h2>

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Fecha nacimiento</th>
                            <th>Sexo</th>
                            <th>Dirección</th>
                            <th>Teléfono</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= (int)$u['idUser'] ?></td>
                                <td><?= h($u['usuario']) ?></td>
                                <td><?= h(trim(($u['nombre'] ?? '') . ' ' . ($u['apellidos'] ?? ''))) ?></td>
                                <td><?= h($u['email'] ?? '') ?></td>
                                <td><?= h($u['rol'] ?? '') ?></td>
                                <td><?= h($u['fecha_nacimiento'] ?? '') ?></td>
                                <td><?= h($u['sexo'] ?? '') ?></td>
                                <td><?= h($u['direccion'] ?? '') ?></td>
                                <td><?= h($u['telefono'] ?? '') ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="muted-link" href="<?= h($baseUrl) ?>usuarios-administracion.php?edit=<?= (int)$u['idUser'] ?>">Editar</a>

                                        <form method="post" action="" style="display:inline" onsubmit="return confirm('¿Borrar este usuario? Esta acción no se puede deshacer.');">
                                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="idUser" value="<?= (int)$u['idUser'] ?>">
                                            <button type="submit" class="danger">Borrar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="10">No hay usuarios aún.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <footer style="background:#0D2626;color:white;text-align:center;padding:20px;margin-top:20px">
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
            const toggleBtn = document.getElementById('adminToggleBtn');
            const menu = document.getElementById('profileMenuFixed');
            if (!toggleBtn || !menu) return;


            const storageKey = 'adminMenuCollapsed_users';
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
                const inside = e.target.closest && (e.target.closest('#profileMenuFixed') || e.target.closest('#adminToggleBtn') || e.target.closest('.profile-btn'));
                if (!inside) setOpen(false, true);
            });


            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') setOpen(false, true);
            });
        })();
    </script>
</body>

</html>