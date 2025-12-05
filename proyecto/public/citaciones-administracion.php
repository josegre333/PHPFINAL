<?php



require_once __DIR__ . '/../src/init.php';

ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();


if (!function_exists('isLogged') || !function_exists('isAdmin') || !isLogged() || !isAdmin()) {
    $login = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/login.php' : '/login.php';
    header('Location: ' . $login);
    exit;
}

$pdo = getPDO();
$csrf = $_SESSION['csrf_token'] ?? ($_SESSION['csrf_token'] = bin2hex(random_bytes(16)));
$errors = [];
$success = '';


$pk = null;
$hasHoraCol = false;
try {
    $cols = $pdo->query("SHOW COLUMNS FROM citas")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        if (!empty($col['Key']) && strtoupper($col['Key']) === 'PRI') {
            $pk = $col['Field'];
            break;
        }
    }
    if (!$pk) {
        foreach ($cols as $col) {
            if (stripos($col['Field'], 'id') !== false) {
                $pk = $col['Field'];
                break;
            }
        }
    }
    if (!$pk && isset($cols[0]['Field'])) $pk = $cols[0]['Field'];

    foreach ($cols as $col) {
        if (strtolower($col['Field']) === 'hora_cita') {
            $hasHoraCol = true;
            break;
        }
    }
} catch (Exception $e) {
    error_log('Error leyendo columnas de citas: ' . $e->getMessage());
}
if (!$pk) {
    die('No se pudo determinar la clave primaria de la tabla `citas`. Revisa la estructura de la tabla.');
}


$users = $pdo->query('SELECT l.idUser, l.usuario, d.nombre FROM users_login l LEFT JOIN users_data d ON d.idUser = l.idUser ORDER BY l.usuario')->fetchAll(PDO::FETCH_ASSOC);
$selectedUser = isset($_GET['user']) ? (int)$_GET['user'] : (count($users) ? (int)$users[0]['idUser'] : 0);

function h($s)
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


$tz = new DateTimeZone(date_default_timezone_get());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_cita') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        $errors[] = 'Token inválido.';
    }

    $uId = (int)($_POST['user'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');
    $hora = trim($_POST['hora'] ?? '');
    $motivo = trim($_POST['motivo'] ?? '');

    if (!$uId) $errors[] = 'Usuario inválido.';
    if ($fecha === '' || $hora === '') $errors[] = 'Fecha y hora son obligatorias.';

    if (empty($errors)) {
        $dt = DateTime::createFromFormat('Y-m-d H:i', $fecha . ' ' . $hora, $tz);
        if (!$dt) {
            $errors[] = 'Fecha u hora no válidas.';
        } else {
            $now = new DateTime('now', $tz);
            if ($dt < $now) {
                $errors[] = 'No puedes crear citas en el pasado.';
            } else {
                try {
                    if ($hasHoraCol) {
                        $ins = $pdo->prepare("INSERT INTO citas (idUser, fecha_cita, hora_cita, motivo_cita) VALUES (?,?,?,?)");
                        $ins->execute([$uId, $dt->format('Y-m-d H:i:00'), $dt->format('H:i:00'), $motivo ?: null]);
                    } else {
                        $ins = $pdo->prepare("INSERT INTO citas (idUser, fecha_cita, motivo_cita) VALUES (?,?,?)");
                        $ins->execute([$uId, $dt->format('Y-m-d H:i:00'), $motivo ?: null]);
                    }
                    $success = 'Cita creada.';
                    $selectedUser = $uId;
                } catch (Exception $e) {
                    $errors[] = 'Error al crear la cita: ' . $e->getMessage();
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_cita') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        $errors[] = 'Token inválido.';
    }

    $id = (int)($_POST['id'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');
    $hora = trim($_POST['hora'] ?? '');
    $motivo = trim($_POST['motivo'] ?? '');

    if ($id <= 0) $errors[] = 'Cita inválida.';
    if ($fecha === '' || $hora === '') $errors[] = 'Fecha y hora son obligatorias.';

    if (empty($errors)) {
        $colsSel = "{$pk} AS pkcol, idUser, fecha_cita";
        if ($hasHoraCol) $colsSel .= ", hora_cita";
        $s = $pdo->prepare("SELECT {$colsSel} FROM citas WHERE {$pk} = ? LIMIT 1");
        $s->execute([$id]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $errors[] = 'Cita inexistente.';
        } else {
            $dt = DateTime::createFromFormat('Y-m-d H:i', $fecha . ' ' . $hora, $tz);
            if (!$dt) {
                $errors[] = 'Fecha u hora no válidas.';
            } else {
                $existingDateTime = new DateTime($row['fecha_cita'], $tz);
                if ($existingDateTime < new DateTime('now', $tz)) {
                    $errors[] = 'No se puede editar una cita ya pasada.';
                } else {
                    try {
                        if ($hasHoraCol) {
                            $u = $pdo->prepare("UPDATE citas SET fecha_cita = ?, hora_cita = ?, motivo_cita = ? WHERE {$pk} = ?");
                            $u->execute([$dt->format('Y-m-d H:i:00'), $dt->format('H:i:00'), $motivo ?: null, $id]);
                        } else {
                            $u = $pdo->prepare("UPDATE citas SET fecha_cita = ?, motivo_cita = ? WHERE {$pk} = ?");
                            $u->execute([$dt->format('Y-m-d H:i:00'), $motivo ?: null, $id]);
                        }
                        $success = 'Cita actualizada.';
                        $selectedUser = (int)$row['idUser'];
                    } catch (Exception $e) {
                        $errors[] = 'Error al actualizar la cita: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}


if (isset($_GET['delete']) && isset($_GET['token'])) {
    $id = (int)$_GET['delete'];
    $token = $_GET['token'];
    if ($token !== $csrf) {
        $errors[] = 'Token inválido.';
    } else {
        $s = $pdo->prepare("SELECT {$pk} AS pkcol, idUser, fecha_cita FROM citas WHERE {$pk} = ? LIMIT 1");
        $s->execute([$id]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $errors[] = 'Cita inexistente.';
        } else {
            $dateOnly = (new DateTime($row['fecha_cita'], $tz))->format('Y-m-d');
            if ($dateOnly < (new DateTime('now', $tz))->format('Y-m-d')) {
                $errors[] = 'No se puede eliminar una cita ya pasada.';
            } else {
                try {
                    $d = $pdo->prepare("DELETE FROM citas WHERE {$pk} = ?");
                    $d->execute([$id]);
                    $success = 'Cita eliminada.';
                    $selectedUser = (int)$row['idUser'];
                } catch (Exception $e) {
                    $errors[] = 'Error al borrar la cita: ' . $e->getMessage();
                }
            }
        }
    }
}


$citas = [];
if ($selectedUser) {
    $selectCols = "{$pk} AS pk_col, fecha_cita, motivo_cita";
    if ($hasHoraCol) $selectCols .= ", hora_cita";
    $s = $pdo->prepare("SELECT {$selectCols} FROM citas WHERE idUser = ? ORDER BY fecha_cita ASC");
    $s->execute([$selectedUser]);
    $citas = $s->fetchAll(PDO::FETCH_ASSOC);
}


function findUserById(array $users, int $id)
{
    foreach ($users as $u) if ((int)$u['idUser'] === $id) return $u;
    return null;
}


$uidSession = (int)($_SESSION['user_id'] ?? 0);
$currentUser = [];
if ($uidSession && $pdo instanceof PDO) {
    $stmtUser = $pdo->prepare('SELECT d.*, l.usuario FROM users_data d JOIN users_login l ON d.idUser = l.idUser WHERE d.idUser = ? LIMIT 1');
    $stmtUser->execute([$uidSession]);
    $currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];
}
$avatarCandidate = $currentUser['avatar'] ?? null;
$svgPlaceholder = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160"><rect width="100%" height="100%" fill="#f3f6ff"/></svg>');

function filePathToUrl(?string $path)
{
    if (!$path) return null;
    if (filter_var($path, FILTER_VALIDATE_URL)) return $path;
    $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', DIRECTORY_SEPARATOR);
    $normPath = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
    $normDocRoot = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $docRoot);
    if ($normDocRoot && strpos($normPath, $normDocRoot) === 0) {
        $relative = substr($normPath, strlen($normDocRoot));
        return '/' . ltrim(str_replace(DIRECTORY_SEPARATOR, '/', $relative), '/');
    }
    return null;
}

if ($avatarCandidate) {
    if (filter_var($avatarCandidate, FILTER_VALIDATE_URL)) {
        $avatarUrl = $avatarCandidate;
    } elseif (strpos($avatarCandidate, '/') === 0) {
        $avatarUrl = $avatarCandidate;
    } else {
        $possible = __DIR__ . '/../' . ltrim($avatarCandidate, '/');
        $avatarUrl = file_exists($possible) ? (filePathToUrl(realpath($possible)) ?: null) : null;
        if (!$avatarUrl) $avatarUrl = '/' . ltrim($avatarCandidate, '/');
    }
} else {
    $avatarUrl = $svgPlaceholder;
}

$current = basename($_SERVER['SCRIPT_NAME']);
$bgImage = '../image/logo8.jpg';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Citaciones - Administración</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        body {
            display: flex;
            flex-direction: column;
            font-family: Arial, Helvetica, sans-serif;
            background-image: url('<?= h($bgImage) ?>');
            background-size: cover;
            background-position: center;
            color: #222;
        }

        .navbar {
            width: 100%;
            background: rgba(255, 255, 255, 0.97);
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.06);
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .navbar-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 8px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-sizing: border-box;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            font-size: 16px;
            color: #003;
            flex: 0 0 auto;
        }

        .logo img {
            height: 32px;
            width: 32px;
            object-fit: cover;
            border-radius: 6px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-size: 14px;
            padding: 6px 10px;
            border-radius: 8px;
            white-space: nowrap;
        }

        .nav-links a:hover {
            color: #005eff;
        }

        .profile-area {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            background: transparent;
            border: none;
            cursor: default;
            font-weight: 700;
        }

        .avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid rgba(0, 0, 0, 0.06);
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
            cursor: pointer;
            padding: 4px;
            margin-left: 6px;
        }

        .admin-toggle-btn:hover {
            background: rgba(11, 99, 255, 0.06);
        }

        .admin-toggle-btn .chev {
            transition: transform .25s ease;
            stroke: #0b2161;
        }

        .admin-toggle-btn[aria-expanded="true"] .chev {
            transform: rotate(180deg);
        }

        .profile-dropdown-fixed {
            position: absolute;
            top: calc(100% + 6px);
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
            opacity: 0;
            overflow: hidden;
            transition: max-height .28s cubic-bezier(.2, .9, .2, 1), opacity .22s ease;
        }

        .profile-dropdown-fixed.open {
            max-height: 420px;
            opacity: 1;
        }

        .profile-dropdown-fixed a {
            display: block;
            padding: 10px 12px;
            text-decoration: none;
            color: #333;
            font-size: 14px;
        }

        .profile-dropdown-fixed a:hover {
            background: #f2f6ff;
            color: #005eff;
        }

        .admin-link {
            color: #0b63ff;
            font-weight: 600;
        }

        main {
            flex: 1 0 auto;
            max-width: 1100px;
            margin: 64px auto 40px;
            background: rgba(255, 255, 255, 0.94);
            padding: 18px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
            width: calc(100% - 40px);
            box-sizing: border-box;
        }

        h1 {
            margin-top: 0;
            font-size: 20px;
        }

        .grid {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 18px;
        }

        .card {
            background: #fff;
            padding: 14px;
            border-radius: 8px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.04);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
        }

        input[type="text"],
        input[type="date"],
        input[type="time"],
        select,
        textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-top: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }

        button.primary {
            padding: 8px 12px;
            border-radius: 8px;
            background: #0b63ff;
            color: #fff;
            border: none;
            font-weight: 700;
            cursor: pointer;
        }

        .muted-link {
            display: inline-block;
            padding: 6px 10px;
            background: #eee;
            border-radius: 6px;
            text-decoration: none;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 8px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 14px;
        }

        .actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .msg-success {
            background: #ecfdf5;
            color: #064e3b;
            padding: 8px;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .msg-error {
            background: #fff1f0;
            color: #7a1111;
            padding: 8px;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .small-muted {
            font-size: 13px;
            color: #666;
        }

        @media(max-width:900px) {
            .grid {
                grid-template-columns: 1fr;
            }

            main {
                margin: 20px auto;
            }

            .navbar-inner {
                padding: 8px 12px;
            }

            .nav-links {
                gap: 8px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="navbar-inner">
            <div class="logo">
                <?php $logoCandidate = __DIR__ . '/../image/barra_logo.jpeg';
                $logoUrl = file_exists($logoCandidate) ? '../image/barra_logo.jpeg' : ''; ?>
                <?php if ($logoUrl): ?><img src="<?= h($logoUrl) ?>" alt="Logo"><?php endif; ?>
                <span>Ortodoncia Madrid</span>
            </div>

            <div style="display:flex;align-items:center;gap:16px;">
                <div class="nav-links" role="navigation" aria-label="Main menu">
                    <a href="<?= BASE_URL ?>index.php">Inicio</a>
                    <a href="<?= BASE_URL ?>noticias.php">Noticias</a>
                    <a href="<?= BASE_URL ?>perfil.php">Perfil</a>
                </div>


                <div class="profile-area" aria-live="polite">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <button class="profile-btn" type="button" aria-haspopup="false" tabindex="-1" style="cursor:default">
                            <img class="avatar" src="<?= h($avatarUrl) ?>" alt="<?= h($currentUser['nombre'] ?? $currentUser['usuario'] ?? 'Usuario') ?>">
                            <span style="font-weight:700;color:#0b63ff;"><?= h($currentUser['usuario'] ?? $currentUser['nombre'] ?? ($_SESSION['usuario'] ?? 'Admin')) ?></span>
                        </button>

                        <button id="adminToggleBtnCitas" class="admin-toggle-btn" type="button"
                            aria-controls="profileMenuFixedCitas"
                            aria-expanded="false"
                            title="Mostrar opciones de administración">
                            <svg class="chev" width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M6 9l6 6 6-6" stroke="#0b2161" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>

                    <div id="profileMenuFixedCitas" class="profile-dropdown-fixed" role="menu" aria-hidden="true">
                        <?php if (isAdmin()): ?>
                            <a href="<?= BASE_URL ?>usuarios-administracion.php" class="admin-link">Usuarios-Administración</a>
                            <a href="<?= BASE_URL ?>citaciones-administracion.php" class="admin-link">Citaciones-Administración</a>
                            <a href="<?= BASE_URL ?>noticias-administracion.php" class="admin-link">Noticias-Administración</a>
                            <hr style="margin:6px 0;border:none;border-top:1px solid #eee">
                        <?php endif; ?>

                        <a href="<?= BASE_URL ?>perfil.php">Mi perfil</a>
                        <a href="<?= BASE_URL ?>citaciones.php">Mis citas</a>
                        <a href="<?= BASE_URL ?>logout.php">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <h1>Citaciones - Administración</h1>

        <?php if (!empty($success)): ?><div class="msg-success"><?= h($success) ?></div><?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="msg-error">
                <ul style="margin:0 0 0 18px;padding:0;"><?php foreach ($errors as $er): ?><li><?= h($er) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <div style="margin-bottom:12px">
            <form method="get">
                <label class="small-muted">Selecciona usuario:
                    <select name="user" onchange="this.form.submit()">
                        <?php if (empty($users)): ?>
                            <option value="0">-- no hay usuarios --</option>
                            <?php else: foreach ($users as $u): ?>
                                <option value="<?= (int)$u['idUser'] ?>" <?= (int)$u['idUser'] === (int)$selectedUser ? 'selected' : '' ?>>
                                    <?= h($u['usuario'] . ($u['nombre'] ? ' - ' . $u['nombre'] : '')) ?>
                                </option>
                        <?php endforeach;
                        endif; ?>
                    </select>
                </label>
            </form>
        </div>

        <div class="grid">
            <div class="card">
                <h2>Crear cita</h2>
                <form method="post" autocomplete="off">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <input type="hidden" name="action" value="create_cita">
                    <input type="hidden" name="user" value="<?= (int)$selectedUser ?>">

                    <label>Fecha
                        <input type="date" name="fecha" value="<?= h($_POST['fecha'] ?? '') ?>" required>
                    </label>

                    <label>Hora
                        <input type="time" name="hora" value="<?= h($_POST['hora'] ?? '') ?>" required>
                    </label>

                    <label>Motivo
                        <textarea name="motivo" rows="3"><?= h($_POST['motivo'] ?? '') ?></textarea>
                    </label>

                    <div style="display:flex;gap:8px;margin-top:8px;">
                        <button type="submit" class="primary">Crear</button>
                        <a href="<?= BASE_URL ?>citaciones-administracion.php?user=<?= (int)$selectedUser ?>" class="muted-link">Cancelar</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <?php
                $displayUser = '';
                if ($selectedUser) {
                    $u = findUserById($users, $selectedUser);
                    $displayUser = $u ? ($u['usuario'] . ($u['nombre'] ? ' - ' . $u['nombre'] : '')) : '';
                }
                ?>
                <h2>Citas del usuario <?= h($displayUser) ?></h2>

                <?php if (empty($citas)): ?>
                    <p>No hay citas.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Motivo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas as $c):
                                $d = new DateTime($c['fecha_cita'], $tz);
                                $displayHora = $d->format('H:i');
                                if ($hasHoraCol && !empty($c['hora_cita'])) {
                                    try {
                                        $th = new DateTime($c['hora_cita']);
                                        $displayHora = $th->format('H:i');
                                    } catch (Exception $ex) {
                                    }
                                }
                                $isFutureOrToday = ($d >= new DateTime('now', $tz));
                            ?>
                                <tr>
                                    <td><?= h($d->format('Y-m-d')) ?></td>
                                    <td><?= h($displayHora) ?></td>
                                    <td><?= h($c['motivo_cita'] ?? '') ?></td>
                                    <td>
                                        <div class="actions">
                                            <?php if ($isFutureOrToday): ?>
                                                <a class="muted-link" href="<?= BASE_URL ?>citaciones-administracion.php?delete=<?= (int)$c['pk_col'] ?>&token=<?= h($csrf) ?>" onclick="return confirm('¿Borrar esta cita?');">Borrar</a>

                                                <button type="button" class="primary" onclick="document.getElementById('edit-<?= (int)$c['pk_col'] ?>').style.display = (document.getElementById('edit-<?= (int)$c['pk_col'] ?>').style.display === 'block') ? 'none' : 'block'">Editar</button>

                                                <div id="edit-<?= (int)$c['pk_col'] ?>" style="display:none;margin-top:8px;width:100%;">
                                                    <form method="post" style="display:flex;flex-direction:column;gap:6px;">
                                                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                                        <input type="hidden" name="action" value="edit_cita">
                                                        <input type="hidden" name="id" value="<?= (int)$c['pk_col'] ?>">

                                                        <div style="display:flex;gap:8px;">
                                                            <input type="date" name="fecha" value="<?= h($d->format('Y-m-d')) ?>" required>
                                                            <input type="time" name="hora" value="<?= h($displayHora) ?>" required>
                                                        </div>
                                                        <input type="text" name="motivo" placeholder="Motivo" value="<?= h($c['motivo_cita'] ?? '') ?>">
                                                        <div style="display:flex;gap:8px;">
                                                            <button type="submit" class="primary">Guardar</button>
                                                            <button type="button" class="muted-link" onclick="document.getElementById('edit-<?= (int)$c['pk_col'] ?>').style.display='none'">Cancelar</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="small-muted">No modificable (fecha pasada)</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

            </div>
        </div>

    </main>

    <footer style="background:#0D2626;color:white;text-align:center;padding:20px;">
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
            const toggleBtn = document.getElementById('adminToggleBtnCitas');
            const menu = document.getElementById('profileMenuFixedCitas');
            if (!toggleBtn || !menu) return;

            const storageKey = 'adminMenuCollapsed_citas';
            const stored = localStorage.getItem(storageKey);


            const startCollapsed = stored === null ? true : (stored === 'true');

            function setOpen(open, save = true) {
                if (open) {
                    menu.classList.add('open');
                    menu.setAttribute('aria-hidden', 'false');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                } else {
                    menu.classList.remove('open');
                    menu.setAttribute('aria-hidden', 'true');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
                if (save) localStorage.setItem(storageKey, (!open).toString());
            }


            setOpen(!startCollapsed, false);

            toggleBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                const isOpen = toggleBtn.getAttribute('aria-expanded') === 'true';
                setOpen(!isOpen, true);
            });


            document.addEventListener('click', function(e) {
                if (!e.target.closest('.profile-area')) {
                    setOpen(false, true);
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') setOpen(false, true);
            });
        })();
    </script>

</body>

</html>