<?php


require_once __DIR__ . '/../src/init.php';

$errors = [];
$success = '';


if (!function_exists('sanitize')) {
  function sanitize($s)
  {
    return trim(filter_var((string)$s, FILTER_SANITIZE_STRING));
  }
}


if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $email_raw = trim($_POST['email'] ?? '');
  $email = filter_var($email_raw, FILTER_VALIDATE_EMAIL);
  $password = $_POST['password'] ?? '';
  $password2 = $_POST['password_confirm'] ?? '';
  $nombre = trim(sanitize($_POST['nombre'] ?? ''));
  $apellidos = trim(sanitize($_POST['apellidos'] ?? ''));
  $telefono = trim(sanitize($_POST['telefono'] ?? ''));
  $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
  $direccion = trim(sanitize($_POST['direccion'] ?? ''));
  $sexo = trim($_POST['sexo'] ?? '');
  $accept = isset($_POST['accept']) && $_POST['accept'] == '1';


  if (!$email) $errors[] = 'Correo electrónico inválido.';
  if (!$password || strlen($password) < 6) $errors[] = 'La contraseña debe tener mínimo 6 caracteres.';
  if ($password !== $password2) $errors[] = 'Las contraseñas no coinciden.';
  if (!$nombre) $errors[] = 'El nombre es obligatorio.';
  if (!$fecha_nacimiento) $errors[] = 'La fecha de nacimiento es obligatoria.';
  if (!$accept) $errors[] = 'Debes aceptar los términos y condiciones.';


  if ($fecha_nacimiento) {
    $d = DateTime::createFromFormat('Y-m-d', $fecha_nacimiento);
    if (!($d && $d->format('Y-m-d') === $fecha_nacimiento)) {
      $errors[] = 'Fecha de nacimiento inválida (usa YYYY-MM-DD).';
    }
  }


  $allowedSex = ['', 'M', 'F', 'Otro', 'Prefiero no decirlo'];
  $sexo_map = [
    'M' => 'M',
    'm' => 'M',
    'masculino' => 'M',
    'F' => 'F',
    'f' => 'F',
    'femenino' => 'F',
    'Otro' => 'Otro',
    'otro' => 'Otro',
    'Prefiero no decirlo' => 'Prefiero no decirlo',
    'prefiero no decirlo' => 'Prefiero no decirlo'
  ];
  if ($sexo !== '') {
    $sexoNorm = $sexo_map[$sexo] ?? ($sexo_map[strtolower($sexo)] ?? '');
    if ($sexoNorm === '') {

      $sexo = '';
    } else {
      $sexo = $sexoNorm;
    }
  }

  if (empty($errors)) {
    try {
      $pdo = getPDO();


      $stmt = $pdo->prepare("SELECT 1 FROM users_login WHERE usuario = ? LIMIT 1");
      $stmt->execute([$email]);
      if ($stmt->fetch()) {
        $errors[] = 'Este correo ya está registrado.';
      } else {

        $pdo->beginTransaction();

        $ins = $pdo->prepare(
          'INSERT INTO users_data (nombre, apellidos, email, telefono, fecha_nacimiento, direccion, sexo)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$nombre, $apellidos, $email, $telefono, $fecha_nacimiento, $direccion, $sexo]);

        $idUser = $pdo->lastInsertId();


        $hash = password_hash($password, PASSWORD_DEFAULT);

        $ins2 = $pdo->prepare(
          'INSERT INTO users_login (idUser, usuario, password, rol)
                     VALUES (?, ?, ?, ?)'
        );
        $ins2->execute([$idUser, $email, $hash, 'user']);

        $pdo->commit();

        $success = "Registro completado correctamente. Ya puedes iniciar sesión.";

        $_POST = [];
      }
    } catch (Exception $e) {
      if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();

      error_log('Registro error: ' . $e->getMessage());
      $errors[] = 'Error al registrar: ' . (defined('DISPLAY_DB_ERRORS') && DISPLAY_DB_ERRORS ? $e->getMessage() : 'Contacta con el administrador.');
    }
  }
}

$current = basename($_SERVER['SCRIPT_NAME']);


$heroImage = '/mnt/data/7e1e5670-c0fd-41a5-88bb-0bd76e3a2e60.png';
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registro - Ortodoncia Madrid</title>
  <style>
    :root {
      --primary: #0b63ff;
      --muted-bg: #eee;
      --muted-text: #333;
      --card-bg: rgba(255, 255, 255, 0.96);
      --shadow: 0 20px 45px rgba(0, 0, 0, 0.18);
      --radius: 12px;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: Inter, system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
      background-image: url('../image/logo8.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      color: #111;
    }

    header {
      position: sticky;
      top: 0;
      z-index: 100;
      background: rgba(255, 255, 255, 0.94);
      backdrop-filter: blur(6px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    }

    .nav-inner {
      max-width: 1200px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 16px;
    }

    .nav-links {
      display: flex;
      gap: 14px;
      align-items: center;
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .nav-links a {
      text-decoration: none;
      padding: 8px 10px;
      border-radius: 6px;
      color: #374151;
      font-weight: 600;
    }

    .nav-links a.active {
      background: #eef2ff;
      color: #0b2161;
      font-weight: 700;
    }

    .container {
      min-height: calc(100vh - 70px);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 18px 12px;
    }

    .card {
      width: 100%;
      max-width: 620px;
      background: var(--card-bg);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      backdrop-filter: blur(4px);
      padding: 20px 22px;
    }

    h1 {
      margin: 0;
      font-size: 26px;
      font-weight: 900;
      text-align: center;
      color: #0b2161;
      letter-spacing: 0.6px;
      text-transform: uppercase;
    }

    h2 {
      margin: 4px 0 12px 0;
      font-size: 14px;
      text-align: center;
      color: #475569;
      font-weight: 700;
      text-transform: uppercase;
    }

    .hero {
      height: 90px;
      border-radius: 8px;
      background-size: cover;
      background-position: center;
      margin-bottom: 12px;
    }

    .msg-error {
      background: #ffe5e5;
      color: #7a1111;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 12px;
      font-weight: 600;
    }

    .msg-success {
      background: #e7fff4;
      color: #065f46;
      padding: 10px;
      border-radius: 8px;
      margin-bottom: 12px;
      font-weight: 600;
    }

    label {
      display: block;
      margin-bottom: 6px;
      color: #475569;
      font-weight: 700;
      font-size: 14px;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="date"],
    select {
      width: 100%;
      padding: 10px;
      border-radius: 8px;
      border: 1px solid #ddd;
      margin-bottom: 8px;
      font-size: 14px;
    }

    .checkbox-row {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 12px;
    }

    .primary {
      padding: 12px 16px;
      border-radius: 10px;
      background: var(--primary);
      color: #fff;
      border: none;
      font-weight: 700;
      font-size: 15px;
      cursor: pointer;
      display: inline-block;
      width: 100%;
    }

    .muted-link {
      display: inline-block;
      padding: 8px 10px;
      background: var(--muted-bg);
      border-radius: 6px;
      color: var(--muted-text);
      text-decoration: none;
      font-weight: 600;
      margin-left: 8px;
    }

    .form-actions {
      display: flex;
      gap: 8px;
      align-items: center;
      justify-content: space-between;
      margin-top: 8px;
      flex-wrap: wrap;
    }

    footer {
      background: #0b2161;
      color: white;
      text-align: center;
      padding: 18px;
      margin-top: 20px;
    }

    @media (max-width:600px) {
      .card {
        padding: 16px;
      }

      h1 {
        font-size: 20px;
      }

      .form-actions {
        flex-direction: column;
      }
    }
  </style>
</head>

<body>

  <header>
    <div class="nav-inner">
      <div style="display:flex;align-items:center;gap:10px;">
        <img src="../image/barra_logo.jpeg" alt="Logo" style="height:42px;border-radius:6px;">
        <strong style="color:#0b2161;font-size:18px;">Ortodoncia Madrid</strong>
      </div>
      <nav aria-label="Main navigation">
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

      <h1>Ortodoncia Madrid</h1>
      <h2>Registro</h2>

      <div class="hero" style="background-image:url('<?= e($heroImage) ?>');"></div>

      <?php if (!empty($errors)): ?>
        <div class="msg-error">
          <ul style="margin:0 0 0 18px;padding:0;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="msg-success"><?= e($success) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>

        <div style="margin-bottom:6px;color:#475569;font-weight:700;font-size:14px;">Credenciales de acceso</div>

        <input name="email" type="email" placeholder="Correo electrónico *" value="<?= e($_POST['email'] ?? '') ?>">

        <input name="password" type="password" placeholder="Contraseña *">

        <input name="password_confirm" type="password" placeholder="Repetir contraseña *">

        <div style="margin-bottom:6px;color:#475569;font-weight:700;font-size:14px;">Datos personales</div>

        <input name="nombre" type="text" placeholder="Nombre *" value="<?= e($_POST['nombre'] ?? '') ?>">
        <input name="apellidos" type="text" placeholder="Apellidos" value="<?= e($_POST['apellidos'] ?? '') ?>">
        <input name="telefono" type="text" placeholder="Teléfono" value="<?= e($_POST['telefono'] ?? '') ?>">
        <input name="direccion" type="text" placeholder="Dirección" value="<?= e($_POST['direccion'] ?? '') ?>">

        <label for="fecha_nacimiento">Fecha de nacimiento *</label>
        <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" value="<?= e($_POST['fecha_nacimiento'] ?? '') ?>">

        <label for="sexo">Sexo</label>
        <select id="sexo" name="sexo">
          <?php
          $sexoOptions = [
            '' => '-- Selecciona --',
            'M' => 'Masculino',
            'F' => 'Femenino',
            'Otro' => 'Otro',
            'Prefiero no decirlo' => 'Prefiero no decirlo'
          ];
          $currentSexo = $_POST['sexo'] ?? '';
          foreach ($sexoOptions as $val => $label) {
            $sel = ($val === $currentSexo) ? 'selected' : '';
            echo '<option value="' . e($val) . '" ' . $sel . '>' . e($label) . '</option>';
          }
          ?>
        </select>

        <div class="checkbox-row">
          <input id="accept" name="accept" type="checkbox" value="1" <?= isset($_POST['accept']) ? 'checked' : '' ?>>
          <label for="accept" style="font-size:14px;color:#374151;">Acepto los términos y condiciones.</label>
        </div>

        <div class="form-actions">
          <div style="flex:1">
            <button type="submit" class="primary">Completar registro</button>
          </div>
          <div style="display:flex;align-items:center;gap:8px;">
            <a class="muted-link" href="<?= BASE_URL ?>index.php">Cancelar</a>
            <a class="muted-link" href="<?= BASE_URL ?>login.php">Ir a Login</a>
          </div>
        </div>

      </form>

    </div>
  </div>



  <script>
    document.querySelector('form')?.addEventListener('submit', function(e) {
      const accept = document.getElementById('accept');
      if (accept && !accept.checked) {
        e.preventDefault();
        alert('Debes aceptar los términos y condiciones.');
      }
    });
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