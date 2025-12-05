<?php

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../src/init.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$err = '';


function _esc($s)
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


$heroImage = '/mnt/data/7e1e5670-c0fd-41a5-88bb-0bd76e3a2e60.png';

$pdoAvailable = function_exists('getPDO');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        $err = 'Usuario y contraseña obligatorios';
    } else {
        if (!$pdoAvailable) {
            $err = 'Error interno: no se puede acceder a la base de datos.';
            error_log('Login error: getPDO() no definida. Revisa src/db.php y src/init.php');
        } else {
            try {
                $pdo = getPDO();


                $sqlTry = 'SELECT l.*, d.nombre, d.apellidos
                           FROM users_login l
                           LEFT JOIN users_data d ON l.idUser = d.idUser
                           WHERE l.usuario = :u OR l.email = :u
                           LIMIT 1';
                try {
                    $stmt = $pdo->prepare($sqlTry);
                    $stmt->execute([':u' => $usuario]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {

                    error_log('Login query (with email) failed: ' . $e->getMessage());
                    $sqlUserOnly = 'SELECT l.*, d.nombre, d.apellidos
                                    FROM users_login l
                                    LEFT JOIN users_data d ON l.idUser = d.idUser
                                    WHERE l.usuario = :u
                                    LIMIT 1';
                    $stmt = $pdo->prepare($sqlUserOnly);
                    $stmt->execute([':u' => $usuario]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                }

                if (!$row) {
                    $err = 'Credenciales incorrectas';
                } else {
                    if (!array_key_exists('password', $row) || $row['password'] === null || $row['password'] === '') {
                        $err = 'Cuenta mal configurada (sin contraseña).';
                    } else {
                        $pwdDb = (string)$row['password'];


                        $looksLikeHash = (
                            strpos($pwdDb, '$2y$') === 0 ||
                            strpos($pwdDb, '$2b$') === 0 ||
                            stripos($pwdDb, '$argon') === 0
                        );

                        if ($looksLikeHash) {

                            if (!password_verify($password, $pwdDb)) {
                                $err = 'Credenciales incorrectas';
                            } else {

                                session_regenerate_id(true);
                                $_SESSION['user_id'] = (int)($row['idUser'] ?? 0);
                                $_SESSION['usuario'] = $row['usuario'] ?? $usuario;
                                $_SESSION['nombre'] = $row['nombre'] ?? ($row['usuario'] ?? '');
                                $_SESSION['apellidos'] = $row['apellidos'] ?? '';

                                $role = $row['role'] ?? ($row['rol'] ?? '');
                                $_SESSION['role'] = $role;
                                $_SESSION['rol'] = $role;
                                $_SESSION['is_admin'] = (strtolower((string)$role) === 'admin');


                                header('Location: ' . BASE_URL . 'perfil.php');
                                exit;
                            }
                        } else {

                            if ($password === $pwdDb) {
                                $newHash = password_hash($password, PASSWORD_DEFAULT);
                                if (!empty($row['idUser'])) {
                                    $u = $pdo->prepare('UPDATE users_login SET password = ? WHERE idUser = ?');
                                    $u->execute([$newHash, $row['idUser']]);
                                } else {
                                    $u = $pdo->prepare('UPDATE users_login SET password = ? WHERE usuario = ?');
                                    $u->execute([$newHash, $row['usuario'] ?? $usuario]);
                                }
                                session_regenerate_id(true);
                                $_SESSION['user_id'] = (int)($row['idUser'] ?? 0);
                                $_SESSION['usuario'] = $row['usuario'] ?? $usuario;
                                $role = $row['role'] ?? ($row['rol'] ?? '');
                                $_SESSION['role'] = $role;
                                $_SESSION['rol'] = $role;
                                $_SESSION['is_admin'] = (strtolower((string)$role) === 'admin');

                                header('Location: ' . BASE_URL . 'perfil.php');
                                exit;
                            } else {
                                $err = 'Credenciales incorrectas';
                            }
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log('Login error: ' . $e->getMessage());
                $err = defined('DISPLAY_DB_ERRORS') && DISPLAY_DB_ERRORS
                    ? 'Error al conectar o validar usuario: ' . $e->getMessage()
                    : 'Error al conectar o validar usuario.';
            }
        }
    }
}


$current = basename($_SERVER['PHP_SELF'] ?? $_SERVER['SCRIPT_NAME'] ?? 'login.php');
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Ortodoncia Madrid</title>
    <style>
        :root {
            --card-bg: #ffffff;
            --accent: #0b63ff;
            --muted: #f1f5f9;
            --radius: 12px;
            --shadow: 0 12px 30px rgba(2, 6, 23, 0.2);
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            font-family: Inter, Arial, sans-serif;
            background-image: url('../image/logo8.jpg');
            background-size: cover;
            background-position: center;
            color: #111;
        }

        header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.06);
        }

        .nav-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .nav-links a {
            font-weight: 600;
            color: #333;
            text-decoration: none;
            padding: 8px 10px;
            border-radius: 8px;
        }

        .nav-links a.active {
            background: #eef2ff;
            color: #0b2161;
        }

        .container {
            min-height: calc(100vh - 90px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 16px;
        }

        .card {
            width: 420px;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 26px;
        }

        h1 {
            margin: 0;
            font-size: 22px;
            text-align: center;
            color: #0b2161;
            letter-spacing: 1px;
            font-weight: 800
        }

        .subtitle {
            text-align: center;
            font-size: 12px;
            color: #6b7280;
            margin-top: 6px;
            font-weight: 700
        }

        .hero {
            height: 64px;
            border-radius: 10px;
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 16px 0 18px 0;
        }

        .hero img {
            height: 44px;
            margin: 0 8px;
            opacity: 0.98
        }

        label {
            display: block;
            font-weight: 700;
            color: #475569;
            font-size: 13px;
            margin-bottom: 6px
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #e6e6e6;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .btn-primary {
            width: 100%;
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 15px;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(11, 99, 255, 0.14);
        }

        .row-buttons {
            display: flex;
            gap: 12px;
            margin-top: 12px
        }

        .btn-secondary {
            flex: 1;
            background: #f3f4f6;
            border: none;
            padding: 10px;
            border-radius: 8px;
            color: #111;
            cursor: pointer;
            font-weight: 700;
        }

        .muted-link {
            display: inline-block;
            margin-top: 12px;
            color: #4f46e5;
            text-decoration: none;
            font-weight: 700
        }

        .msg-error {
            background: #fee2e2;
            color: #7f1d1d;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-weight: 700
        }

        @media(max-width:480px) {
            .card {
                width: 92%
            }
        }
    </style>
</head>

<body>

    <header>
        <div class="nav-inner">
            <div class="nav-left">
                <img src="../image/barra_logo.jpeg" alt="logo" style="height:40px;border-radius:8px">
                <strong style="color:#0b2161">Ortodoncia Madrid</strong>
            </div>

            <nav>
                <div class="nav-links">
                    <a href="<?= BASE_URL ?>index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>">Inicio</a>
                    <a href="<?= BASE_URL ?>noticias.php" class="<?= $current === 'noticias.php' ? 'active' : '' ?>">Noticias</a>
                    <a href="<?= BASE_URL ?>registro.php" class="<?= $current === 'registro.php' ? 'active' : '' ?>">Registro</a>
                    <a href="<?= BASE_URL ?>login.php" class="<?= $current === 'login.php' ? 'active' : '' ?>">Login</a>
                </div>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="card">
            <h1>ORTODONCIA MADRID</h1>
            <div class="subtitle">INICIA SESIÓN</div>

            <div class="hero" aria-hidden="true">

                <img src="../image/login1.png" alt="icons">
            </div>

            <?php if ($err): ?>
                <div class="msg-error"><?= _esc($err) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <label for="usuario">Usuario o correo</label>
                <input id="usuario" name="usuario" type="text" placeholder="Usuario o correo" value="<?= _esc($_POST['usuario'] ?? '') ?>">

                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password" placeholder="Contraseña">

                <button type="submit" class="btn-primary">Entrar</button>

                <div class="row-buttons">
                    <a href="<?= BASE_URL ?>registro.php" class="btn-secondary" style="text-align:center;display:inline-block;line-height:1.6;text-decoration:none;">Registrarse</a>
                    <a href="<?= BASE_URL ?>index.php" class="btn-secondary" style="text-align:center;display:inline-block;line-height:1.6;text-decoration:none;">Volver a inicio</a>
                </div>
            </form>
        </div>
    </div>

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