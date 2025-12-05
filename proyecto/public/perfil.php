<?php

require_once __DIR__ . '/../src/init.php';


ini_set('display_errors', 1);
error_reporting(E_ALL);


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isLogged()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$pdo = getPDO();
$uid = (int)($_SESSION['user_id'] ?? 0);
if (!$uid) {
    header('Location: ' . BASE_URL . 'logout.php');
    exit;
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];

$errors = [];
$success = '';


$stmt = $pdo->prepare('SELECT d.*, l.usuario FROM users_data d JOIN users_login l ON d.idUser = l.idUser WHERE d.idUser = ? LIMIT 1');
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    echo "Usuario no encontrado.";
    exit;
}


function h($str)
{
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


function filePathToUrl(?string $path)
{
    if (!$path) return null;
    if (filter_var($path, FILTER_VALIDATE_URL)) return $path;
    if (strpos($path, '/') === 0) {
        return $path;
    }
    $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', DIRECTORY_SEPARATOR);
    $normPath = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
    $normDocRoot = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $docRoot);
    if (strpos($normPath, $normDocRoot) === 0) {
        $relative = substr($normPath, strlen($normDocRoot));
        $relative = '/' . ltrim(str_replace(DIRECTORY_SEPARATOR, '/', $relative), '/');
        return $relative;
    }
    return null;
}


$svgPlaceholder = 'data:image/svg+xml;utf8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">' .
        '<rect width="100%" height="100%" fill="#e6eefc"/>' .
        '<g transform="translate(20,20)"><circle cx="60" cy="40" r="28" fill="#cfe2ff"/>' .
        '<path d="M0 120c0-33.137 26.863-60 60-60s60 26.863 60 60" fill="#d7eafe"/></g></svg>'
);


$defaultAvatarCandidate = __DIR__ . '/../image/default-avatar.png';
$defaultAvatarUrl = filePathToUrl($defaultAvatarCandidate) ?: $svgPlaceholder;


$avatarSrc = $defaultAvatarUrl;
if (!empty($user['avatar'])) {
    $maybe = $user['avatar'];
    if (filter_var($maybe, FILTER_VALIDATE_URL)) {
        $avatarSrc = $maybe;
    } else {
        if (strpos($maybe, '/') === 0) {
            $avatarSrc = $maybe;
        } else {
            $possible = __DIR__ . '/../' . ltrim($maybe, '/');
            if (file_exists($possible)) {
                $url = filePathToUrl(realpath($possible));
                $avatarSrc = $url ?: $svgPlaceholder;
            } elseif (file_exists($maybe)) {
                $url = filePathToUrl(realpath($maybe));
                $avatarSrc = $url ?: ('/' . ltrim($maybe, '/'));
            } else {
                $avatarSrc = '/' . ltrim($maybe, '/');
            }
        }
    }
}


$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$isProfilePage = $currentScript === 'perfil.php';



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        $errors[] = 'Token inválido, recarga la página e inténtalo de nuevo.';
    } else {
        $nombre = trim($_POST['nombre'] ?? '');
        $apellidos = trim($_POST['apellidos'] ?? '');
        $emailRaw = trim($_POST['email'] ?? '');
        $email = filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ?: null;
        $telefono = trim($_POST['telefono'] ?? '');
        $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
        $sexo = trim($_POST['sexo'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');

        if (!$nombre) $errors[] = 'Nombre obligatorio.';
        if (!$email) $errors[] = 'Email inválido.';

        if ($email && $email !== $user['email']) {
            $s = $pdo->prepare('SELECT 1 FROM users_data WHERE email = ? AND idUser != ? LIMIT 1');
            $s->execute([$email, $uid]);
            if ($s->fetch()) $errors[] = 'El email ya está en uso.';
        }


        $allowedSex = ['M', 'F', 'Otro', 'Prefiero no decirlo', ''];


        $sexoLower = strtolower($sexo);
        if (in_array($sexoLower, ['m', 'masculino'], true)) {
            $sexo = 'M';
        } elseif (in_array($sexoLower, ['f', 'femenino'], true)) {
            $sexo = 'F';
        } elseif ($sexo === 'Otro' || strtolower($sexo) === 'otro') {
            $sexo = 'Otro';
        } elseif (strtolower($sexo) === 'prefiero no decirlo') {
            $sexo = 'Prefiero no decirlo';
        } else {

            if (!in_array($sexo, $allowedSex, true)) {
                $sexo = '';
            }
        }

        if (empty($errors)) {
            try {

                $upd = $pdo->prepare('UPDATE users_data SET nombre = ?, apellidos = ?, email = ?, telefono = ?, fecha_nacimiento = ?, sexo = ?, direccion = ? WHERE idUser = ?');
                $upd->execute([$nombre, $apellidos, $email, $telefono, $fecha_nacimiento, $sexo, $direccion, $uid]);
                $success = 'Perfil actualizado correctamente.';

                $stmt->execute([$uid]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);


                if (!empty($user['avatar'])) {
                    $maybe2 = $user['avatar'];
                    if (filter_var($maybe2, FILTER_VALIDATE_URL)) {
                        $avatarSrc = $maybe2;
                    } else {
                        $candidate = __DIR__ . '/../' . ltrim($maybe2, '/');
                        $avatarSrc = filePathToUrl(realpath($candidate)) ?: ('/' . ltrim($maybe2, '/'));
                    }
                }
            } catch (Exception $e) {
                $errors[] = 'Error al actualizar: ' . $e->getMessage();
            }
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        $errors[] = 'Token inválido.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirm'] ?? '';

        if (!$current || !$new || !$confirm) {
            $errors[] = 'Rellena todos los campos de contraseña.';
        } else {
            $s = $pdo->prepare('SELECT password FROM users_login WHERE idUser = ? LIMIT 1');
            $s->execute([$uid]);
            $row = $s->fetch(PDO::FETCH_ASSOC);
            if (!$row || !password_verify($current, $row['password'])) {
                $errors[] = 'La contraseña actual es incorrecta.';
            } elseif (strlen($new) < 6) {
                $errors[] = 'La nueva contraseña debe tener al menos 6 caracteres.';
            } elseif ($new !== $confirm) {
                $errors[] = 'La confirmación no coincide.';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $u = $pdo->prepare('UPDATE users_login SET password = ? WHERE idUser = ?');
                $u->execute([$hash, $uid]);
                $success = 'Contraseña cambiada correctamente.';
            }
        }
    }
}


$raw_sexo = $user['sexo'] ?? '';
$current_sexo = '';
if ($raw_sexo !== '') {
    $lower = strtolower($raw_sexo);
    if (in_array($lower, ['m', 'masculino'], true)) {
        $current_sexo = 'M';
    } elseif (in_array($lower, ['f', 'femenino'], true)) {
        $current_sexo = 'F';
    } elseif ($lower === 'otro') {
        $current_sexo = 'Otro';
    } elseif ($lower === 'prefiero no decirlo' || $lower === 'prefiero_no_decirlo') {
        $current_sexo = 'Prefiero no decirlo';
    } else {
        $current_sexo = '';
    }
}
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Mi perfil</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }


        body {
            font-family: Arial, sans-serif;
            background-image: url('../image/logo8.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: scroll;

            color: #222;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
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
            z-index: 999;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            font-size: 16px;
            color: #003;
        }

        .logo img {
            height: 32px;
            width: 32px;
            object-fit: cover;
            border-radius: 6px;
            max-width: 100%;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-size: 14px;
        }

        .nav-links a:hover {
            color: #005eff;
        }


        .profile-menu {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
        }


        .profile-menu.active .profile-btn {
            color: #005eff;
        }

        .avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid rgba(0, 0, 0, 0.06);
        }

        .profile-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            font-weight: 700;
            display: flex;
            gap: 6px;
            align-items: center;
            font-size: 14px;
        }

        .profile-dropdown {
            right: 0;
            top: calc(100% + 6px);
            min-width: 150px;
            padding: 6px 0;
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            display: none;
            position: absolute;
            background: #fff;
        }


        .profile-menu.active .profile-dropdown {
            display: flex;
            flex-direction: column;
        }

        .profile-dropdown a {
            display: block;
            padding: 8px 12px;
            color: #333;
            text-decoration: none;
            font-size: 13px;
        }

        .profile-dropdown a:hover {
            background: #f2f6ff;
            color: #005eff;
        }


        main {
            max-width: 780px;
            margin: 80px auto 24px;

            background: rgba(255, 255, 255, 0.92);
            padding: 18px;

            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        h1 {
            margin-top: 0;
            font-size: 20px;
        }

        section.card {
            background: #fff;
            padding: 12px;
            border-radius: 8px;
            margin-top: 12px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.04);
        }

        section.card h2 {
            font-size: 16px;
            margin: 0 0 8px 0;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
        }

        input[type="text"],
        input[type="email"],
        input[type="date"],
        input[type="password"],
        select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-top: 6px;
            font-size: 14px;
        }

        button.primary {
            padding: 8px 12px;
            border-radius: 8px;
            background: #0b63ff;
            color: #fff;
            border: none;
            font-weight: 700;
            cursor: pointer;
            font-size: 14px;
        }

        .muted-link {
            text-decoration: none;
            color: #333;
            background: #eee;
            padding: 8px 10px;
            border-radius: 6px;
            display: inline-block;
            font-size: 13px;
        }


        .msg-success {
            background: #ecfdf5;
            color: #064e3b;
            padding: 8px;
            border-radius: 6px;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .msg-error {
            background: #fff1f0;
            color: #7a1111;
            padding: 8px;
            border-radius: 6px;
            margin-bottom: 10px;
            font-size: 14px;
        }


        footer {
            background: #002776;
            padding: 10px 12px;
            text-align: center;
            color: white;
            margin-top: 18px;
            font-size: 13px;
            border-radius: 4px;
        }


        @media (max-width:600px) {
            main {
                margin: 70px 12px 20px;
                padding: 12px;
            }

            .nav-links {
                gap: 8px;
            }

            .logo {
                font-size: 15px;
            }

            .profile-name {
                display: none;
            }

            input[type="text"],
            input[type="email"],
            input[type="date"],
            input[type="password"],
            select {
                font-size: 13px;
                padding: 7px;
            }

            button.primary {
                font-size: 13px;
                padding: 8px 10px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="logo">
            <?php
            $logoCandidate = __DIR__ . '/../image/barra_logo.jpeg';
            $logoUrl = file_exists($logoCandidate) ? filePathToUrl(realpath($logoCandidate)) : ($defaultAvatarUrl !== $svgPlaceholder ? $defaultAvatarUrl : null);
            ?>
            <?php if ($logoUrl): ?>
                <img src="<?= h($logoUrl) ?>" alt="Logo">
            <?php else: ?>
                <div style="width:32px;height:32px;border-radius:6px;background:#cfe2ff;"></div>
            <?php endif; ?>
            <span style="font-size:16px;">Ortodoncia Madrid</span>
        </div>

        <div class="nav-links">
            <a href="<?= BASE_URL ?>index.php">Inicio</a>
            <a href="<?= BASE_URL ?>noticias.php">Noticias</a>

            <?php if (isLogged()): ?>
                <?php

                $profileMenuClass = $isProfilePage ? 'profile-menu active' : 'profile-menu';
                $ariaExpanded = $isProfilePage ? 'true' : 'false';
                $ariaHidden = $isProfilePage ? 'false' : 'true';
                ?>
                <div class="<?= $profileMenuClass ?>" id="profileMenu">
                    <img class="avatar" src="<?= h($avatarSrc) ?>" alt="<?= h($user['nombre'] ?? $user['usuario'] ?? 'Usuario') ?>"
                        onerror="this.onerror=null;this.src='<?= h($svgPlaceholder) ?>';">
                    <button class="profile-btn" id="profileBtn" type="button" aria-haspopup="true" aria-expanded="<?= $ariaExpanded ?>">
                        <span style="font-size:14px;"><?= h($user['usuario'] ?? $user['nombre'] ?? 'Perfil') ?></span> <span style="font-size:12px;color:#666;">▾</span>
                    </button>


                    <div class="profile-dropdown" id="profileDropdown" role="menu" aria-hidden="<?= $ariaHidden ?>">
                        <?php if (isAdmin()): ?>
                            <a href="<?= BASE_URL ?>usuarios-administracion.php" style="font-weight:600;color:#0b63ff;">Usuarios-Administración</a>
                            <a href="<?= BASE_URL ?>citaciones-administracion.php" style="font-weight:600;color:#0b63ff;">Citaciones-Administración</a>
                            <a href="<?= BASE_URL ?>noticias-administracion.php" style="font-weight:600;color:#0b63ff;">Noticias-Administración</a>
                            <hr style="margin:6px 0;border:none;border-top:1px solid #eee">
                        <?php endif; ?>

                        <a href="<?= BASE_URL ?>perfil.php" <?= $isProfilePage ? ' style="font-weight:700;color:#005eff;"' : '' ?>>Mi perfil</a>
                        <a href="<?= BASE_URL ?>citaciones.php">Mis citas</a>
                        <a href="<?= BASE_URL ?>logout.php">Cerrar sesión</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= BASE_URL ?>registro.php">Registro</a>
                <a href="<?= BASE_URL ?>login.php">Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <main>
        <h1>Mi perfil</h1>

        <?php if (!empty($errors)): ?>
            <div class="msg-error">
                <ul style="margin:0 0 0 18px;padding:0;">
                    <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="msg-success"><?= h($success) ?></div>
        <?php endif; ?>

        <section class="card">
            <h2>Datos personales</h2>

            <form method="post" action="">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="update_profile">

                <label>Usuario (no editable)
                    <input type="text" value="<?= h($user['usuario'] ?? '') ?>" disabled>
                </label>

                <label>Nombre
                    <input type="text" name="nombre" value="<?= h($user['nombre'] ?? '') ?>">
                </label>

                <label>Apellidos
                    <input type="text" name="apellidos" value="<?= h($user['apellidos'] ?? '') ?>">
                </label>

                <label>Email
                    <input type="email" name="email" value="<?= h($user['email'] ?? '') ?>">
                </label>

                <label>Teléfono
                    <input type="text" name="telefono" value="<?= h($user['telefono'] ?? '') ?>">
                </label>

                <label>Fecha de nacimiento
                    <input type="date" name="fecha_nacimiento" value="<?= h($user['fecha_nacimiento'] ?? '') ?>">
                </label>


                <label>Sexo
                    <select name="sexo">
                        <?php

                        $sexoOptions = [
                            '' => '-- Selecciona --',
                            'M' => 'Masculino',
                            'F' => 'Femenino',
                            'Otro' => 'Otro',
                            'Prefiero no decirlo' => 'Prefiero no decirlo'
                        ];
                        foreach ($sexoOptions as $val => $label): ?>
                            <option value="<?= h($val) ?>" <?= $val !== '' && $current_sexo === $val ? 'selected' : ($val === '' && $current_sexo === '' ? 'selected' : '') ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>


                <label>Dirección
                    <input type="text" name="direccion" value="<?= h($user['direccion'] ?? '') ?>" placeholder="Calle, número, ciudad, CP...">
                </label>

                <div style="display:flex;gap:8px;margin-top:10px;">
                    <button type="submit" class="primary">Guardar</button>
                    <a class="muted-link" href="<?= BASE_URL ?>perfil.php">Cancelar</a>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Cambiar contraseña</h2>
            <form method="post" action="">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="change_password">

                <label>Contraseña actual
                    <input type="password" name="current_password">
                </label>

                <label>Nueva contraseña
                    <input type="password" name="new_password">
                </label>

                <label>Confirmar nueva contraseña
                    <input type="password" name="new_password_confirm">
                </label>

                <div style="margin-top:10px;">
                    <button type="submit" class="primary" style="background:#059669;">Cambiar</button>
                </div>
            </form>
        </section>

        <p style="margin-top:12px;"><a href="<?= BASE_URL ?>citaciones.php">Ver mis citas</a></p>
    </main>



    <script>
        (function() {
            var btn = document.getElementById('profileBtn');
            var drop = document.getElementById('profileDropdown');
            var menu = document.getElementById('profileMenu');
            if (!btn || !drop) return;


            var isActive = menu.classList.contains('active');

            btn.addEventListener('click', function(e) {
                e.stopPropagation();

                if (drop.style.display === 'flex' || menu.classList.contains('active')) {
                    drop.style.display = 'none';
                    drop.setAttribute('aria-hidden', 'true');
                    btn.setAttribute('aria-expanded', 'false');
                    menu.classList.remove('active');
                } else {
                    drop.style.display = 'flex';
                    drop.setAttribute('aria-hidden', 'false');
                    btn.setAttribute('aria-expanded', 'true');
                    menu.classList.add('active');
                }
            });


            document.addEventListener('click', function(e) {
                if (menu && !menu.contains(e.target) && !isActive) {
                    drop.style.display = 'none';
                    drop.setAttribute('aria-hidden', 'true');
                    btn.setAttribute('aria-expanded', 'false');
                    menu.classList.remove('active');
                }
            });


            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !isActive) {
                    drop.style.display = 'none';
                    drop.setAttribute('aria-hidden', 'true');
                    btn.setAttribute('aria-expanded', 'false');
                    menu.classList.remove('active');
                }
            });


            if (isActive) {
                drop.style.display = 'flex';
                drop.setAttribute('aria-hidden', 'false');
                btn.setAttribute('aria-expanded', 'true');
            }
        })();
    </script>
    <footer style="
    background:#0D2626;
    color:white;
    text-align:center;
    padding:20px;
    margin-top:20px;
">

        <div style="margin-bottom:10px;font-size:15px;line-height:1.6;">
            <strong>Ortodoncia Madrid</strong><br>
            📍 Calle Lisboa 31, Madrid, España<br>
            📞 <a href="tel:+34123456789" style="color:#8EDBFF;text-decoration:none;">+34 6735402</a><br>
            ✉️ <a href="mailto:info@ortodonciamadrid.com" style="color:#8EDBFF;text-decoration:none;">ortodonciamadrid@gmail.com</a>
        </div>

        <div style="margin-bottom:12px;">
            <a href="https://www.instagram.com" target="_blank" style="margin-right:12px;">
                <img src="https://cdn-icons-png.flaticon.com/512/2111/2111463.png"
                    alt="Instagram" width="30" height="30">
            </a>

            <a href="https://www.facebook.com" target="_blank" style="margin-right:12px;">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733547.png"
                    alt="Facebook" width="30" height="30">
            </a>

            <a href="https://wa.me/34123456789" target="_blank">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733585.png"
                    alt="WhatsApp" width="30" height="30">
            </a>
        </div>

        © <?= date('Y') ?> Ortodoncia Madrid — Politicas de Privacidad y Terminos Generales en Uso.
    </footer>

</body>

</html>