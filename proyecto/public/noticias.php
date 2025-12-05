<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/init.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$pdo = getPDO();


if (!function_exists('current_script_basename')) {
    function current_script_basename(): string
    {
        return basename($_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
    }
}


$fallbackFilename = '04075543-5c71-4ab9-9bf0-13dc437652f8.png';
$fallbackImage = (defined('BASE_URL') && BASE_URL)
    ? rtrim(BASE_URL, '/') . rtrim(UPLOAD_URL_PATH, '/') . '/' . $fallbackFilename
    : rtrim(UPLOAD_URL_PATH, '/') . '/' . $fallbackFilename;


$featuredStmt = $pdo->prepare("
    SELECT n.*, COALESCE(u.nombre, '') AS nombre, COALESCE(u.apellidos, '') AS apellidos
    FROM noticias n
    LEFT JOIN users_data u ON n.idUser = u.idUser
    WHERE n.fecha IS NOT NULL
    ORDER BY n.fecha DESC
    LIMIT 6
");
$featuredStmt->execute();
$featured = $featuredStmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT n.*, COALESCE(u.nombre, '') AS nombre, COALESCE(u.apellidos, '') AS apellidos
    FROM noticias n
    LEFT JOIN users_data u ON n.idUser = u.idUser
    ORDER BY n.fecha DESC
");
$stmt->execute();
$noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);


$uid = (int)($_SESSION['user_id'] ?? 0);
$user = [];
$avatarUrl = null;

if ($uid > 0) {
    $stmtUser = $pdo->prepare('SELECT d.*, l.usuario FROM users_data d JOIN users_login l ON d.idUser = l.idUser WHERE d.idUser = ? LIMIT 1');
    $stmtUser->execute([$uid]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];
}

$svgPlaceholder = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160"><rect width="100%" height="100%" fill="#f3f6ff"/></svg>');

$avatarCandidate = $user['avatar'] ?? null;

if ($avatarCandidate) {

    if (function_exists('noticia_image_url')) {
        $maybe = noticia_image_url((string)$avatarCandidate);
        $avatarUrl = $maybe ?: $svgPlaceholder;
    } else {

        if (filter_var($avatarCandidate, FILTER_VALIDATE_URL)) {
            $avatarUrl = $avatarCandidate;
        } elseif (strpos($avatarCandidate, '/') === 0) {
            $avatarUrl = (defined('BASE_URL') && BASE_URL)
                ? rtrim(BASE_URL, '/') . $avatarCandidate
                : $avatarCandidate;
        } else {
            $avatarUrl = (defined('BASE_URL') && BASE_URL)
                ? rtrim(BASE_URL, '/') . rtrim(UPLOAD_URL_PATH, '/') . '/' . ltrim($avatarCandidate, '/')
                : rtrim(UPLOAD_URL_PATH, '/') . '/' . ltrim($avatarCandidate, '/');
        }
    }
} else {

    $avatarUrl = $svgPlaceholder;
}

$current = basename($_SERVER['SCRIPT_NAME'] ?? '');


?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Noticias - Ortodoncia Madrid</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        :root {
            --accent: #0b2161;
            --primary: #0b63ff;
            --card-bg: rgba(255, 255, 255, 0.96);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            background-image: url('../image/logo8.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: #222;
        }

        header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, .95);
            backdrop-filter: blur(6px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
        }

        .nav-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 18px;
            gap: 12px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo img {
            height: 42px;
            border-radius: 6px;
        }

        nav ul {
            list-style: none;
            display: flex;
            gap: 12px;
            margin: 0;
            padding: 0;
            align-items: center;
        }

        nav a {
            padding: 8px 10px;
            border-radius: 6px;
            text-decoration: none;
            color: #374151;
            font-weight: 600;
        }

        nav a.active {
            background: #eef2ff;
            color: #0b2161;
            font-weight: 700;
        }

        .profile-area {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            background: transparent;
            border: 0;
            cursor: pointer;
            padding: 6px;
            border-radius: 8px;
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(0, 0, 0, 0.06);
        }

        .profile-dropdown {
            position: absolute;
            right: 18px;
            top: 62px;
            min-width: 200px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            display: none;
            flex-direction: column;
            padding: 6px 0;
        }

        .profile-dropdown a {
            display: block;
            padding: 10px 12px;
            text-decoration: none;
            color: #333;
        }

        .profile-dropdown a:hover {
            background: #f2f6ff;
            color: #005eff;
        }

        .container {
            max-width: 1200px;
            margin: 36px auto;
            padding: 0 16px;
        }

        .card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }

        h1 {
            text-align: center;
            color: var(--accent);
            margin: 6px 0 18px;
        }

        .slider {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 18px;
        }

        .slides {
            display: flex;
            transition: transform .6s cubic-bezier(.22, .98, .27, 1);
            will-change: transform;
        }

        .slide {
            min-width: 100%;
            position: relative;
            user-select: none;
        }

        .slide img {
            width: 100%;
            height: 420px;
            object-fit: cover;
            display: block;
        }

        .overlay {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 20px 24px;
            background: linear-gradient(180deg, transparent 0%, rgba(0, 0, 0, .48) 60%);
            color: #fff;
        }

        .thumbs {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .thumbs img {
            width: 120px;
            height: 70px;
            object-fit: cover;
            display: block;
            border-radius: 6px;
        }

        .news-list {
            margin-top: 22px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .news-article {
            display: flex;
            gap: 18px;
            background: #fff;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .06);
        }

        .news-article .img {
            width: 380px;
            max-width: 40%;
            min-width: 220px;
            overflow: hidden;
            border-radius: 8px;
        }

        .news-article .img img {
            width: 100%;
            height: 260px;
            object-fit: cover;
        }

        @media (max-width:900px) {
            .news-article {
                flex-direction: column;
            }

            .news-article .img {
                width: 100%;
                min-width: auto;
            }

            .slide img {
                height: 260px;
            }

            .profile-dropdown {
                right: 10px;
                top: 56px;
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

            <?php if (function_exists('isLogged') && isLogged()): ?>
                <nav>
                    <ul>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/index.php') ?>" class="<?= $current === 'index.php' ? 'active' : '' ?>">Inicio</a></li>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/noticias.php') ?>" class="<?= $current === 'noticias.php' ? 'active' : '' ?>">Noticias</a></li>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/registro.php') ?>" class="<?= $current === 'registro.php' ? 'active' : '' ?>">Registro</a></li>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/login.php') ?>" class="<?= $current === 'login.php' ? 'active' : '' ?>">Login</a></li>
                    </ul>
                </nav>

                <div style="position:relative;">
                    <div class="profile-area" id="profileArea">
                        <button class="profile-btn" id="profileBtn" type="button" aria-haspopup="true" aria-expanded="false">
                            <img class="avatar" src="<?= e($avatarUrl) ?>" alt="<?= e($user['usuario'] ?? $user['nombre'] ?? 'Usuario') ?>">
                            <span style="font-weight:700;color:#0b63ff"><?= e($user['usuario'] ?? $user['nombre'] ?? 'Perfil') ?></span>
                        </button>
                    </div>

                    <div id="profileDropdown" class="profile-dropdown" role="menu" aria-hidden="true">
                        <?php if (function_exists('isAdmin') && isAdmin()): ?>
                            <a href="<?= e(rtrim(BASE_URL, '/') . '/usuarios-administracion.php') ?>">Usuarios-Administración</a>
                            <a href="<?= e(rtrim(BASE_URL, '/') . '/citaciones-administracion.php') ?>">Citaciones-Administración</a>
                            <a href="<?= e(rtrim(BASE_URL, '/') . '/noticias-administracion.php') ?>">Noticias-Administración</a>
                            <hr style="margin:6px 0;border:none;border-top:1px solid #eee;">
                        <?php endif; ?>

                        <a href="<?= e(rtrim(BASE_URL, '/') . '/perfil.php') ?>">Mi perfil</a>
                        <a href="<?= e(rtrim(BASE_URL, '/') . '/citaciones.php') ?>">Mis citas</a>
                        <a href="<?= e(rtrim(BASE_URL, '/') . '/logout.php') ?>" style="color:#d9534f;font-weight:700">Cerrar sesión</a>
                    </div>
                </div>

            <?php else: ?>
                <nav>
                    <ul>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/index.php') ?>" class="<?= $current === 'index.php' ? 'active' : '' ?>">Inicio</a></li>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/noticias.php') ?>" class="<?= $current === 'noticias.php' ? 'active' : '' ?>">Noticias</a></li>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/registro.php') ?>" class="<?= $current === 'registro.php' ? 'active' : '' ?>">Registro</a></li>
                        <li><a href="<?= e(rtrim(BASE_URL, '/') . '/login.php') ?>" class="<?= $current === 'login.php' ? 'active' : '' ?>">Login</a></li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </header>

    <main class="container">
        <div class="card">
            <h1>Noticias</h1>

            <?php if (!empty($featured)): ?>
                <div class="slider" id="slider" aria-roledescription="carousel">
                    <div class="slides" id="slides">
                        <?php foreach ($featured as $f):
                            $img = (function ($img) use ($fallbackImage) {
                                if (function_exists('noticia_image_url')) {
                                    $u = noticia_image_url((string)$img);
                                    return $u ?: $fallbackImage;
                                }
                                return $img ? $img : $fallbackImage;
                            })($f['imagen'] ?? null);
                            $autor = trim(($f['nombre'] ?? '') . ' ' . ($f['apellidos'] ?? ''));
                        ?>
                            <div class="slide" role="group" aria-label="<?= e($f['titulo'] ?? '') ?>">
                                <img src="<?= e($img) ?>" alt="<?= e($f['titulo'] ?? '') ?>">
                                <div class="overlay">
                                    <h2><?= e($f['titulo'] ?? '') ?></h2>
                                    <div class="meta"><?= e($f['fecha'] ?? '') ?> — <?= e($autor) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="thumbs" id="thumbs">
                    <?php foreach ($featured as $i => $f):
                        $img = (function ($img) use ($fallbackImage) {
                            if (function_exists('noticia_image_url')) {
                                $u = noticia_image_url((string)$img);
                                return $u ?: $fallbackImage;
                            }
                            return $img ? $img : $fallbackImage;
                        })($f['imagen'] ?? null);
                    ?>
                        <button data-index="<?= (int)$i ?>" type="button" aria-label="Ir a <?= e($f['titulo'] ?? '') ?>">
                            <img src="<?= e($img) ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <hr>

            <div class="news-list">
                <?php foreach ($noticias as $n):
                    $img = (function ($img) use ($fallbackImage) {
                        if (function_exists('noticia_image_url')) {
                            $u = noticia_image_url((string)$img);
                            return $u ?: $fallbackImage;
                        }
                        return $img ? $img : $fallbackImage;
                    })($n['imagen'] ?? null);
                    $autor = trim(($n['nombre'] ?? '') . ' ' . ($n['apellidos'] ?? ''));
                ?>
                    <article class="news-article">
                        <div class="img"><img src="<?= e($img) ?>" alt="<?= e($n['titulo'] ?? '') ?>"></div>
                        <div class="body">
                            <h2><?= e($n['titulo'] ?? '') ?></h2>
                            <div class="meta">Publicado el <?= e($n['fecha'] ?? '') ?> — <?= e($autor) ?></div>
                            <p><?= nl2br(e($n['texto'] ?? '')) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
        (function() {
            const slidesEl = document.getElementById('slides');
            if (!slidesEl) return;
            const slides = Array.from(slidesEl.children);
            let current = 0;

            function goTo(i) {
                i = Math.max(0, Math.min(i, slides.length - 1));
                current = i;
                slidesEl.style.transform = 'translateX(' + (-current * 100) + '%)';
            }
            goTo(0);

            const thumbsEl = document.getElementById('thumbs');
            if (thumbsEl) {
                Array.from(thumbsEl.querySelectorAll('button')).forEach(btn => {
                    btn.addEventListener('click', function() {
                        const idx = parseInt(this.dataset.index, 10);
                        if (!isNaN(idx)) goTo(idx);
                    });
                });
            }
        })();

        (function() {
            const btn = document.getElementById('profileBtn');
            const menu = document.getElementById('profileDropdown');
            if (!btn || !menu) return;
            let open = false;
            btn.addEventListener('click', function(e) {
                open = !open;
                menu.style.display = open ? 'flex' : 'none';
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                menu.setAttribute('aria-hidden', open ? 'false' : 'true');
            });
            document.addEventListener('click', function(e) {
                if (!btn.contains(e.target) && !menu.contains(e.target)) {
                    open = false;
                    menu.style.display = 'none';
                    btn.setAttribute('aria-expanded', 'false');
                    menu.setAttribute('aria-hidden', 'true');
                }
            });
        })();
    </script>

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

</body>

</html>