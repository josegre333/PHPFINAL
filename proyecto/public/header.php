<?php


if (!defined('APP_INIT_LOADED')) {

    require_once __DIR__ . '/init.php';
}

function h($s)
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


$svgPlaceholder = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160"><rect width="100%" height="100%" fill="#e6eefc"/></svg>');
$avatarSrc = $svgPlaceholder;
if (!empty($_SESSION['avatar'])) {
    $maybe = $_SESSION['avatar'];
    if (filter_var($maybe, FILTER_VALIDATE_URL)) $avatarSrc = $maybe;
    else $avatarSrc = '/' . ltrim($maybe, '/');
}
?>
<nav style="width:100%;background:rgba(255,255,255,0.98);display:flex;justify-content:space-between;align-items:center;padding:10px 16px;position:sticky;top:0;z-index:999;border-bottom:1px solid rgba(0,0,0,0.06);">
    <div style="display:flex;align-items:center;gap:10px;">
        <img src="/image/barra_logo.jpeg" alt="logo" style="height:34px;width:34px;object-fit:cover;border-radius:6px;">
        <strong style="font-size:16px;">Ortodoncia Madrid</strong>
    </div>

    <div style="display:flex;align-items:center;gap:14px;">
        <a href="<?= h(BASE_URL) ?>index.php" style="text-decoration:none;color:#333;font-weight:600;">Inicio</a>
        <a href="<?= h(BASE_URL) ?>noticias.php" style="text-decoration:none;color:#333;font-weight:600;">Noticias</a>

        <?php if (isLogged()): ?>
            <?php

            ?>
            <div style="position:relative;margin-left:8px;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <img src="<?= h($avatarSrc) ?>" alt="avatar" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:1px solid rgba(0,0,0,0.06);">
                    <button style="background:transparent;border:none;font-weight:700;cursor:default;">
                        <?= h($_SESSION['nombre'] ?? $_SESSION['email'] ?? 'Perfil') ?> <span style="color:#666;font-size:12px;">▾</span>
                    </button>
                </div>


                <div style="position:absolute;right:0;top:48px;min-width:190px;padding:6px 0;border-radius:8px;box-shadow:0 8px 20px rgba(0,0,0,0.08);background:#fff;display:flex;flex-direction:column;z-index:1000;">
                    <?php if (isAdmin()): ?>
                        <a href="<?= h(BASE_URL) ?>usuarios-administracion.php" style="padding:8px 12px;text-decoration:none;color:#0b63ff;font-weight:600;">Usuarios-Administración</a>
                        <a href="<?= h(BASE_URL) ?>citaciones-administracion.php" style="padding:8px 12px;text-decoration:none;color:#0b63ff;font-weight:600;">Citaciones-Administración</a>
                        <a href="<?= h(BASE_URL) ?>noticias-administracion.php" style="padding:8px 12px;text-decoration:none;color:#0b63ff;font-weight:600;">Noticias-Administración</a>
                        <hr style="margin:6px 0;border:none;border-top:1px solid #eee">
                    <?php endif; ?>

                    <a href="<?= h(BASE_URL) ?>perfil.php" style="padding:8px 12px;text-decoration:none;color:#333;<?= (basename($_SERVER['PHP_SELF'] ?? '') === 'perfil.php') ? 'font-weight:700;color:#005eff;' : '' ?>">Mi perfil</a>
                    <a href="<?= h(BASE_URL) ?>citaciones.php" style="padding:8px 12px;text-decoration:none;color:#333;">Mis citas</a>
                    <a href="<?= h(BASE_URL) ?>logout.php" style="padding:8px 12px;text-decoration:none;color:#333;">Cerrar sesión</a>
                </div>
            </div>
        <?php else: ?>
            <a href="<?= h(BASE_URL) ?>registro.php" style="text-decoration:none;color:#333;font-weight:600;">Registro</a>
            <a href="<?= h(BASE_URL) ?>login.php" style="text-decoration:none;color:#333;font-weight:600;">Iniciar sesión</a>
        <?php endif; ?>
    </div>
</nav>