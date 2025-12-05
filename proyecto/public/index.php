<?php

require_once __DIR__ . '/../src/init.php';

$current = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ortodoncia Madrid - Inicio</title>
</head>

<body style="
    margin:0;
    font-family:Inter, Arial, Helvetica, sans-serif;
    background-image:url('../image/logo8.jpg');
    background-size:cover;
    background-position:center;
    background-attachment:fixed;
">


    <header style="
    position:sticky;
    top:0;
    z-index:100;
    background:rgba(255,255,255,0.92);
    backdrop-filter:blur(6px);
    box-shadow:0 4px 14px rgba(0,0,0,0.08);
">
        <div style="max-width:1200px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;padding:12px 18px;">


            <div style="display:flex;align-items:center;gap:12px;">
                <img src="../image/barra_logo.jpeg"
                    alt="Logo"
                    style="height:48px;width:auto;border-radius:6px;">
                <span style="font-size:20px;font-weight:800;color:#0b2161;">
                    Ortodoncia Madrid
                </span>
            </div>


            <nav>
                <ul style="margin:0;padding:0;display:flex;list-style:none;gap:20px;">
                    <li><a href="<?= BASE_URL ?>index.php"
                            style="padding:8px 12px;text-decoration:none;border-radius:6px;
                       <?= $current === 'index.php' ? 'background:#e8edff;color:#0b2161;font-weight:700;' : 'color:#374151;' ?>">
                            Inicio</a></li>

                    <li><a href="<?= BASE_URL ?>noticias.php"
                            style="padding:8px 12px;text-decoration:none;border-radius:6px;
                       <?= $current === 'noticias.php' ? 'background:#e8edff;color:#0b2161;font-weight:700;' : 'color:#374151;' ?>">
                            Noticias</a></li>

                    <li><a href="<?= BASE_URL ?>registro.php"
                            style="padding:8px 12px;text-decoration:none;border-radius:6px;
                       <?= $current === 'registro.php' ? 'background:#e8edff;color:#0b2161;font-weight:700;' : 'color:#374151;' ?>">
                            Registro</a></li>

                    <li><a href="<?= BASE_URL ?>login.php"
                            style="padding:8px 12px;text-decoration:none;border-radius:6px;
                       <?= $current === 'login.php' ? 'background:#e8edff;color:#0b2161;font-weight:700;' : 'color:#374151;' ?>">
                            Login</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section style="
    min-height:32vh;
    display:flex;
    justify-content:center;
    align-items:center;
    text-align:center;
    color:white;
    padding:70px 20px;
    background:linear-gradient(rgba(0,0,50,0.55),rgba(0,0,50,0.40));
">

        <div style="max-width:900px;">
            <h1 style="font-size:42px;margin-bottom:10px;font-weight:900;">Ortodoncia Madrid</h1>
            <p style="font-size:20px;margin-bottom:20px;"> Transformamos sonrisas. Tratamientos modernos, cómodos y personalizados.</p>

            <a href="<?= BASE_URL ?>registro.php"
                style="background:#10a37f;color:white;padding:14px 22px;border-radius:10px;
                  text-decoration:none;font-size:17px;font-weight:bold;margin-right:10px;">
                Registrar paciente
            </a>

            <a href="<?= BASE_URL ?>login.php"
                style="color:white;border:2px solid rgba(255,255,255,0.5);padding:14px 22px;
                  border-radius:10px;text-decoration:none;font-size:17px;font-weight:bold;">
                Acceder
            </a>
        </div>
    </section>


    <section style="padding:50px 20px;background:white;">
        <div style="max-width:1100px;margin:0 auto;text-align:center;">

            <h1>
                <p style="color:#0b2161;font-size:14px;letter-spacing:2px;margin:0;">
                    TRATAMIENTOS
                </p>
            </h1>
            <h2 style="color:#0b2161;margin-bottom:40px;font-size:38px;font-weight:900;">
                Especializados en:
            </h2>

            <div style="display:flex;gap:25px;flex-wrap:wrap;justify-content:center;">


                <div style="
                width:300px;
                background:#0bbf85;
                padding:18px;
                border-radius:12px;
                box-shadow:0 6px 16px rgba(0,0,0,0.10);
                color:white;
            ">
                    <img src="../image/ortoindex.png"
                        style="width:100%;height:170px;object-fit:cover;border-radius:10px;margin-bottom:15px;">
                    <h3 style="margin:0 0 10px;font-size:22px;">Ortodoncia</h3>
                    <p style="font-size:15px;line-height:1.5;">
                        Alineamos tu sonrisa con opciones cómodas, discretas y efectivas,
                        logrando la sonrisa que buscas.
                    </p>
                </div>


                <div style="
                width:300px;
                background:#0bbf85;
                padding:18px;
                border-radius:12px;
                box-shadow:0 6px 16px rgba(0,0,0,0.10);
                color:white;
            ">
                    <img src="../image/inplanindex.png"
                        style="width:100%;height:170px;object-fit:cover;border-radius:10px;margin-bottom:15px;">
                    <h3 style="margin:0 0 10px;font-size:22px;">Implantes dentales</h3>
                    <p style="font-size:15px;line-height:1.5;">
                        Implantes de alta calidad, garantizando tratamientos seguros,
                        duraderos y accesibles.
                    </p>
                </div>


                <div style="
                width:300px;
                background:#0bbf85;
                padding:18px;
                border-radius:12px;
                box-shadow:0 6px 16px rgba(0,0,0,0.10);
                color:white;
            ">
                    <img src="../image/proteindex.png"
                        style="width:100%;height:170px;object-fit:cover;border-radius:10px;margin-bottom:15px;">
                    <h3 style="margin:0 0 10px;font-size:22px;">Prótesis dentales</h3>
                    <p style="font-size:15px;line-height:1.5;">
                        Recuperamos tu sonrisa con prótesis a medida y resultados
                        totalmente naturales.
                    </p>
                </div>

            </div>
        </div>
    </section>



    <section style="padding:50px 20px;background:#f4f7fb;">
        <div style="max-width:1000px;margin:0 auto;text-align:center;">
            <h2 style="color:#0b2161;margin-bottom:10px;">Nuestro equipo de trabajo</h2>
            <p style="color:#475569;max-width:700px;margin:0 auto 30px;">Profesionales con amplia experiencia y trato humano.</p>

            <div style="display:flex;gap:20px;justify-content:center;flex-wrap:wrap;">

                <div style="width:220px;">
                    <img src="../image/SRA.jpeg" style="width:130px;height:130px;border-radius:100px;object-fit:cover;box-shadow:0 8px 16px rgba(0,0,0,0.08);">
                    <p style="font-weight:bold;margin-top:10px;color:#0b2161;">Dra. Pérez</p>
                    <p style="color:#475569;font-size:14px;">Odontóloga</p>
                </div>

                <div style="width:220px;">
                    <img src="../image/SR.jpeg" style="width:130px;height:130px;border-radius:100px;object-fit:cover;box-shadow:0 8px 16px rgba(0,0,0,0.08);">
                    <p style="font-weight:bold;margin-top:10px;color:#0b2161;">Dr. Gómez</p>
                    <p style="color:#475569;font-size:14px;">Ortodoncista</p>
                </div>
            </div>
        </div>
    </section>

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