<?php


require_once __DIR__ . '/../src/init.php';

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isLogged()) {
  header('Location: ' . BASE_URL . 'login.php');
  exit;
}

$pdo = null;
if (function_exists('getPDO')) {
  $pdo = getPDO();
}

$uid = (int)($_SESSION['user_id'] ?? 0);
if (!$uid) {
  header('Location: ' . BASE_URL . 'logout.php');
  exit;
}

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_token'];

$errors = $_SESSION['flash_errors'] ?? [];
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_errors'], $_SESSION['flash_success']);


function h($s)
{
  return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function filePathToUrl(?string $path)
{
  if (!$path) return null;
  if (filter_var($path, FILTER_VALIDATE_URL)) return $path;
  if (strpos($path, '/') === 0 && !file_exists($path)) return $path;
  $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', DIRECTORY_SEPARATOR);
  $normPath = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
  $normDocRoot = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $docRoot);
  if ($normDocRoot && strpos($normPath, $normDocRoot) === 0) {
    $relative = substr($normPath, strlen($normDocRoot));
    return '/' . ltrim(str_replace(DIRECTORY_SEPARATOR, '/', $relative), '/');
  }
  return null;
}

$svgPlaceholder = 'data:image/svg+xml;utf8,' . rawurlencode(
  '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">' .
    '<rect width="100%" height="100%" fill="#f3f6ff"/>' .
    '<g transform="translate(20,20)"><circle cx="60" cy="40" r="28" fill="#dbeafe"/>' .
    '<path d="M0 120c0-33.137 26.863-60 60-60s60 26.863 60 60" fill="#e6f0ff"/></g></svg>'
);

$logoCandidate = __DIR__ . '/../image/barra_logo.jpeg';
$logoUrl = file_exists($logoCandidate) ? (filePathToUrl(realpath($logoCandidate)) ?: null) : null;
if (!$logoUrl) {
  $maybe = __DIR__ . '/../image/logo-small.png';
  $logoUrl = file_exists($maybe) ? (filePathToUrl(realpath($maybe)) ?: null) : null;
}
if (!$logoUrl) $logoUrl = $svgPlaceholder;
$bgCandidate = __DIR__ . '/../image/logo8.jpg';
$bgImage = file_exists($bgCandidate) ? (filePathToUrl(realpath($bgCandidate)) ?: $svgPlaceholder) : $svgPlaceholder;


$pk = null;
$hasHoraCol = false;
if ($pdo instanceof PDO) {
  try {
    $colsStmt = $pdo->query("SHOW COLUMNS FROM citas");
    $cols = $colsStmt->fetchAll(PDO::FETCH_ASSOC);
    if ($cols) {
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
    }
  } catch (Exception $e) {
    error_log("No se pudo obtener columnas de 'citas': " . $e->getMessage());
    $pk = null;
  }
}
if (!$pk) $pk = 'id';

function isDateBeforeToday(string $dateYmd): bool
{
  $today = date('Y-m-d');
  return ($dateYmd < $today);
}
function extractDate(string $datetimeStr): ?string
{
  try {
    $d = new DateTime($datetimeStr);
    return $d->format('Y-m-d');
  } catch (Exception $e) {
    return null;
  }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
  if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
    $_SESSION['flash_errors'] = ['Token CSRF inválido.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  $fecha = trim($_POST['fecha'] ?? '');
  $hora = trim($_POST['hora'] ?? '');
  $motivoRaw = trim($_POST['motivo'] ?? '');
  $motivo = $motivoRaw !== '' ? mb_substr($motivoRaw, 0, 2000) : null;

  if (!$fecha || !$hora) {
    $_SESSION['flash_errors'] = ['Fecha y hora son obligatorias.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  if (isDateBeforeToday($fecha)) {
    $_SESSION['flash_errors'] = ['No puedes crear una cita en una fecha anterior a hoy.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  if (!($pdo instanceof PDO)) {
    $_SESSION['flash_errors'] = ['No hay conexión a base de datos.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  $dt = DateTime::createFromFormat('Y-m-d H:i', $fecha . ' ' . $hora);
  if (!$dt) {
    $_SESSION['flash_errors'] = ['Fecha/Hora inválida.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  try {
    if ($hasHoraCol) {
      $ins = $pdo->prepare('INSERT INTO citas (idUser, fecha_cita, hora_cita, motivo_cita) VALUES (?,?,?,?)');
      $ins->execute([$uid, $dt->format('Y-m-d H:i:00'), $dt->format('H:i:00'), $motivo]);
    } else {
      $ins = $pdo->prepare('INSERT INTO citas (idUser, fecha_cita, motivo_cita) VALUES (?,?,?)');
      $ins->execute([$uid, $dt->format('Y-m-d H:i:00'), $motivo]);
    }
    $_SESSION['flash_success'] = 'Cita creada correctamente.';
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  } catch (Exception $e) {
    error_log('Error al crear cita: ' . $e->getMessage());
    $_SESSION['flash_errors'] = ['Error al crear la cita. Intenta de nuevo más tarde.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }
}

if (isset($_GET['delete']) && isset($_GET['token'])) {
  $idValue = (int)$_GET['delete'];
  $token = $_GET['token'];
  if ($token !== $csrf) {
    $_SESSION['flash_errors'] = ['Token inválido para eliminar.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }
  if (!($pdo instanceof PDO)) {
    $_SESSION['flash_errors'] = ['No hay conexión a base de datos.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  $s = $pdo->prepare("SELECT {$pk}, fecha_cita FROM citas WHERE {$pk} = ? AND idUser = ? LIMIT 1");
  $s->execute([$idValue, $uid]);
  $row = $s->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    $_SESSION['flash_errors'] = ['Cita no encontrada o sin permisos.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  $existingDate = extractDate($row['fecha_cita']);
  if ($existingDate === null) {
    $_SESSION['flash_errors'] = ['Fecha de cita inválida. No se puede eliminar.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }
  if (isDateBeforeToday($existingDate)) {
    $_SESSION['flash_errors'] = ['No puedes eliminar una cita que ya está en el pasado.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  try {
    $d = $pdo->prepare("DELETE FROM citas WHERE {$pk} = ?");
    $d->execute([$idValue]);
    $_SESSION['flash_success'] = 'Cita eliminada correctamente.';
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  } catch (Exception $e) {
    error_log('Error borrando cita: ' . $e->getMessage());
    $_SESSION['flash_errors'] = ['Error al borrar la cita.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
  if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
    $_SESSION['flash_errors'] = ['Token CSRF inválido.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  $idValue = (int)($_POST['id'] ?? 0);
  $fecha = trim($_POST['fecha'] ?? '');
  $hora = trim($_POST['hora'] ?? '');
  $motivoRaw = trim($_POST['motivo'] ?? '');
  $motivo = $motivoRaw !== '' ? mb_substr($motivoRaw, 0, 2000) : null;

  if (!$idValue || !$fecha || !$hora) {
    $_SESSION['flash_errors'] = ['Datos incompletos para editar la cita.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  if (!($pdo instanceof PDO)) {
    $_SESSION['flash_errors'] = ['No hay conexión a base de datos.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  $s = $pdo->prepare("SELECT {$pk}, fecha_cita FROM citas WHERE {$pk} = ? AND idUser = ? LIMIT 1");
  $s->execute([$idValue, $uid]);
  $row = $s->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    $_SESSION['flash_errors'] = ['Cita no encontrada o sin permisos.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  $existingDate = extractDate($row['fecha_cita']);
  if ($existingDate === null) {
    $_SESSION['flash_errors'] = ['Fecha de cita inválida. No se puede editar.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }
  if (isDateBeforeToday($existingDate)) {
    $_SESSION['flash_errors'] = ['No se puede editar una cita que ya está en el pasado.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }

  if (isDateBeforeToday($fecha)) {
    $_SESSION['flash_errors'] = ['La nueva fecha no puede ser anterior al día de hoy.'];
    header('Location: ' . BASE_URL . 'citaciones.php?edit=' . $idValue);
    exit;
  }

  $dt = DateTime::createFromFormat('Y-m-d H:i', $fecha . ' ' . $hora);
  if (!$dt) {
    $_SESSION['flash_errors'] = ['Fecha/Hora inválida.'];
    header('Location: ' . BASE_URL . 'citaciones.php?edit=' . $idValue);
    exit;
  }

  try {
    if ($hasHoraCol) {
      $u = $pdo->prepare("UPDATE citas SET fecha_cita = ?, hora_cita = ?, motivo_cita = ? WHERE {$pk} = ?");
      $u->execute([$dt->format('Y-m-d H:i:00'), $dt->format('H:i:00'), $motivo, $idValue]);
    } else {
      $u = $pdo->prepare("UPDATE citas SET fecha_cita = ?, motivo_cita = ? WHERE {$pk} = ?");
      $u->execute([$dt->format('Y-m-d H:i:00'), $motivo, $idValue]);
    }
    $_SESSION['flash_success'] = 'Cita actualizada correctamente.';
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  } catch (Exception $e) {
    error_log('Error editando cita: ' . $e->getMessage());
    $_SESSION['flash_errors'] = ['Error al actualizar la cita.'];
    header('Location: ' . BASE_URL . 'citaciones.php?edit=' . $idValue);
    exit;
  }
}


$citas = [];
if ($pdo instanceof PDO) {
  $selectCols = "{$pk} AS pk_col, fecha_cita, motivo_cita";
  if ($hasHoraCol) $selectCols .= ", hora_cita";
  $stmt = $pdo->prepare("SELECT {$selectCols} FROM citas WHERE idUser = ? ORDER BY fecha_cita DESC");
  $stmt->execute([$uid]);
  $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editRow = null;
if ($editId && $pdo instanceof PDO) {
  $sCols = "{$pk} AS pk_col, fecha_cita, motivo_cita";
  if ($hasHoraCol) $sCols .= ", hora_cita";
  $s = $pdo->prepare("SELECT {$sCols} FROM citas WHERE {$pk} = ? AND idUser = ? LIMIT 1");
  $s->execute([$editId, $uid]);
  $editRow = $s->fetch(PDO::FETCH_ASSOC) ?: null;
  if ($editRow) {
    $tmpDate = extractDate($editRow['fecha_cita']);
    if ($tmpDate === null || isDateBeforeToday($tmpDate)) {
      $_SESSION['flash_errors'] = ['No se puede editar una cita cuya fecha es anterior a hoy.'];
      header('Location: ' . BASE_URL . 'citaciones.php');
      exit;
    }
  } else {
    $_SESSION['flash_errors'] = ['Cita inexistente o sin permisos para editar.'];
    header('Location: ' . BASE_URL . 'citaciones.php');
    exit;
  }
}


$user = [];
if ($pdo instanceof PDO) {
  $stmtUser = $pdo->prepare('SELECT d.*, l.usuario FROM users_data d JOIN users_login l ON d.idUser = l.idUser WHERE d.idUser = ? LIMIT 1');
  $stmtUser->execute([$uid]);
  $user = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];
} else {
  $user = [
    'usuario' => $_SESSION['email'] ?? '',
    'nombre' => $_SESSION['nombre'] ?? '',
    'avatar' => $_SESSION['avatar'] ?? null,
  ];
}

$avatarCandidate = $user['avatar'] ?? null;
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
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <title>Mis citas</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    html,
    body {
      height: 100%;
      margin: 0;
      font-family: Arial, Helvetica, sans-serif;
    }

    body {
      min-height: 100%;
      background-image: url('<?= h($bgImage) ?>');
      background-size: cover;
      background-position: center;
      background-repeat: repeat-y;
      color: #222;
    }

    .navbar {
      width: 100%;
      background: rgba(255, 255, 255, 0.95);
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 20px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
      position: sticky;
      top: 0;
      z-index: 1200;
    }

    .logo {
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 700;
      color: #003;
    }

    .logo img {
      height: 40px;
      width: 40px;
      object-fit: cover;
      border-radius: 6px;
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .nav-links a {
      text-decoration: none;
      color: #222;
      font-weight: 600;
    }

    .nav-links a:hover {
      color: #005eff;
    }

    .profile-area {
      position: relative;
      display: flex;
      align-items: center;
      gap: 8px;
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
      width: 36px;
      height: 36px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid rgba(0, 0, 0, 0.06);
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
      max-width: 940px;
      margin: 110px auto 40px;
      padding: 20px;
      background: rgba(255, 255, 255, 0.95);
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
      width: calc(100% - 40px);
      box-sizing: border-box;
    }

    section.card {
      background: #fff;
      padding: 14px;
      border-radius: 8px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.04);
      margin-bottom: 18px;
    }

    input[type=date],
    input[type=time],
    textarea {
      width: 100%;
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 6px;
      box-sizing: border-box;
    }

    button.primary {
      padding: 10px 14px;
      border-radius: 8px;
      background: #0b63ff;
      color: #fff;
      border: none;
      font-weight: 700;
      cursor: pointer;
    }

    a.btn-muted {
      padding: 10px 14px;
      border-radius: 8px;
      background: #eee;
      color: #333;
      text-decoration: none;
      display: inline-block;
    }

    .cita {
      background: #fff;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 12px;
      box-shadow: 0 6px 14px rgba(0, 0, 0, 0.04);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .muted {
      color: #64748b;
    }

    .flash-success {
      background: #ecfdf5;
      color: #064e3b;
      padding: 10px;
      border-radius: 6px;
      margin-bottom: 12px;
    }

    .flash-error {
      background: #fff1f0;
      color: #7a1111;
      padding: 10px;
      border-radius: 6px;
      margin-bottom: 12px;
    }

    @media(max-width:700px) {
      main {
        margin: 130px 12px 30px;
      }

      .profile-dropdown-fixed {
        right: 8px;
        top: calc(100% + 6px);
        min-width: 150px;
      }

      .nav-links {
        display: none;
      }


    }
  </style>
</head>

<body>

  <nav class="navbar" role="navigation" aria-label="Barra principal">
    <div class="logo">
      <?php if ($logoUrl && $logoUrl !== ''): ?>
        <img src="<?= h($logoUrl) ?>" alt="Logo">
      <?php else: ?>
        <div style="width:40px;height:40px;border-radius:6px;background:#cfe2ff"></div>
      <?php endif; ?>
      <span>Ortodoncia Madrid</span>
    </div>

    <div style="display:flex;align-items:center;gap:12px;">
      <div class="nav-links" aria-hidden="false">
        <a href="<?= BASE_URL ?>index.php">Inicio</a>
        <a href="<?= BASE_URL ?>noticias.php">Noticias</a>
        <a href="<?= BASE_URL ?>perfil.php">Perfil</a>
      </div>

      <div class="profile-area" aria-live="polite">
        <button class="profile-btn" type="button" aria-haspopup="true" aria-expanded="true" aria-controls="profileMenuFixed">
          <img class="avatar" src="<?= h($avatarUrl) ?>" alt="<?= h($user['nombre'] ?? $user['usuario'] ?? 'Usuario') ?>">
          <span style="font-weight:700;color:#0b63ff;"><?= h($user['usuario'] ?? $user['nombre'] ?? 'Perfil') ?></span>
        </button>


        <div id="profileMenuFixed" class="profile-dropdown-fixed" role="menu" aria-hidden="false">
          <?php if (isAdmin()): ?>
            <a href="<?= BASE_URL ?>usuarios-administracion.php" class="admin-link" role="menuitem">Usuarios-Administración</a>
            <a href="<?= BASE_URL ?>citaciones-administracion.php" class="admin-link" role="menuitem">Citaciones-Administración</a>
            <a href="<?= BASE_URL ?>noticias-administracion.php" class="admin-link" role="menuitem">Noticias-Administración</a>
            <hr style="margin:6px 0;border:none;border-top:1px solid #eee">
          <?php endif; ?>

          <a href="<?= BASE_URL ?>perfil.php" role="menuitem">Mi perfil</a>
          <a href="<?= BASE_URL ?>citaciones.php" role="menuitem">Mis citas</a>
          <a href="<?= BASE_URL ?>logout.php" role="menuitem">Cerrar sesión</a>
        </div>
      </div>
    </div>
  </nav>

  <main>
    <h1 style="margin-top:6px">Mis citas</h1>

    <?php if (!empty($errors)): ?>
      <div class="flash-error">
        <ul style="margin:0 0 0 18px;">
          <?php foreach ($errors as $er): ?><li><?= h($er) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="flash-success"><?= h($success) ?></div>
    <?php endif; ?>

    <?php if ($editRow):
      $dt = new DateTime($editRow['fecha_cita']);
      $edit_date = $dt->format('Y-m-d');
      if (isset($editRow['hora_cita']) && $editRow['hora_cita']) {
        try {
          $edit_time = (new DateTime($editRow['hora_cita']))->format('H:i');
        } catch (Exception $ex) {
          $edit_time = $dt->format('H:i');
        }
      } else {
        $edit_time = $dt->format('H:i');
      }
    ?>
      <section class="card">
        <h2 style="margin-top:0">Editar cita</h2>
        <form method="post" style="display:grid;grid-template-columns:1fr 150px;gap:8px;align-items:end;">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="id" value="<?= (int)$editRow['pk_col'] ?>">

          <textarea name="motivo" placeholder="Motivo de la cita (opcional)" style="grid-column:1 / -1;padding:10px;border:1px solid #ddd;border-radius:6px;height:80px;"><?= h($editRow['motivo_cita']) ?></textarea>

          <label style="display:block;">
            Fecha
            <input type="date" name="fecha" required value="<?= h($edit_date) ?>">
          </label>

          <label style="display:block;">
            Hora
            <input type="time" name="hora" required value="<?= h($edit_time) ?>">
          </label>

          <div style="grid-column:1 / -1;display:flex;gap:8px;">
            <button type="submit" class="primary">Guardar cambios</button>
            <a class="btn-muted" href="<?= BASE_URL ?>citaciones.php">Cancelar</a>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <section class="card">
      <h2 style="margin-top:0"><?php echo $editRow ? 'Pedir nueva cita (o crear otra)' : 'Pedir nueva cita' ?></h2>
      <form method="post" style="display:grid;grid-template-columns:1fr 150px;gap:8px;align-items:end;">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="create">
        <textarea name="motivo" placeholder="Motivo de la cita (opcional)" style="grid-column:1 / -1;padding:10px;border:1px solid #ddd;border-radius:6px;height:80px;"></textarea>

        <label style="display:block;">
          Fecha
          <input type="date" name="fecha" required>
        </label>

        <label style="display:block;">
          Hora
          <input type="time" name="hora" required>
        </label>

        <div style="grid-column:1 / -1;display:flex;gap:8px;">
          <button type="submit" class="primary">Pedir cita</button>
          <a class="btn-muted" href="<?= BASE_URL ?>perfil.php">Volver al perfil</a>
        </div>
      </form>
    </section>

    <?php if (empty($citas)): ?>
      <p>No tienes citas programadas.</p>
    <?php else: ?>
      <?php foreach ($citas as $c): ?>
        <div class="cita">
          <div>
            <?php
            $displayDate = h($c['fecha_cita']);
            $displayTime = null;
            try {
              $tmp = new DateTime($c['fecha_cita']);
              $displayDate = $tmp->format('Y-m-d');
              $displayTime = $tmp->format('H:i');
            } catch (Exception $ex) {
            }
            if (isset($c['hora_cita']) && $c['hora_cita']) {
              try {
                $t = new DateTime($c['hora_cita']);
                $displayTime = $t->format('H:i');
              } catch (Exception $ex) {
              }
            }
            ?>
            <strong><?= h($displayDate) ?> <?= $displayTime ? ' ' . h($displayTime) : '' ?></strong>
            <div class="muted" style="margin-top:6px;"><?= nl2br(h($c['motivo_cita'])) ?></div>
          </div>

          <div style="display:flex;gap:8px;align-items:center;">
            <?php
            $allowEdit = false;
            $allowDelete = false;
            try {
              $tmpd = new DateTime($c['fecha_cita']);
              $dateOnly = $tmpd->format('Y-m-d');
              if (!isDateBeforeToday($dateOnly)) {
                $allowEdit = true;
                $allowDelete = true;
              }
            } catch (Exception $ex) {
            }
            ?>
            <?php if ($allowEdit): ?>
              <a href="<?= BASE_URL ?>citaciones.php?edit=<?= (int)$c['pk_col'] ?>" style="text-decoration:none;font-weight:700;color:#0b63ff;">Editar</a>
            <?php else: ?>
              <span class="muted" style="font-size:14px;">No editable</span>
            <?php endif; ?>

            <?php if ($allowDelete): ?>
              <a href="<?= BASE_URL ?>citaciones.php?delete=<?= (int)$c['pk_col'] ?>&token=<?= h($csrf) ?>"
                onclick="return confirm('¿Borrar esta cita?');"
                style="color:#ef4444;text-decoration:none;font-weight:700;">
                Borrar
              </a>
            <?php else: ?>
              <span class="muted" style="font-size:14px;">No borrable</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

  </main>

  <footer style="background:#0D2626;color:white;text-align:center;padding:20px;margin-top:20px;">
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

    © <?= date('Y') ?> Ortodoncia Madrid — Políticas de Privacidad y Términos Generales en Uso.
  </footer>

</body>

</html>