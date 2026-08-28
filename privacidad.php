<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Política de Privacidad - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once "includes/particles.php"; ?>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            line-height: 1.7;
            min-height: 100vh;
            position: relative;
        }
        .container { max-width: 800px; margin: 0 auto; padding: 40px 24px; position: relative; z-index: 1; }
        .card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.06);
        }
        h1 { font-size: 28px; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
        .subtitle { color: #64748b; margin-bottom: 30px; font-size: 15px; }
        h2 { font-size: 20px; font-weight: 700; color: #0f172a; margin: 28px 0 12px; }
        p { color: #334155; margin-bottom: 12px; font-size: 15px; }
        ul { padding-left: 24px; margin-bottom: 16px; }
        ul li { color: #334155; margin-bottom: 6px; font-size: 15px; }
        .highlight-box {
            background: #dbeafe;
            padding: 16px 20px;
            border-radius: 12px;
            border-left: 4px solid #3b82f6;
            margin: 20px 0;
        }
        .btn-volver {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
            margin-bottom: 24px;
        }
        .btn-volver:hover { color: #2563eb; }
        .footer-text {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            color: #94a3b8;
            font-size: 14px;
        }
        @media (max-width: 600px) {
            .container { padding: 20px 16px; }
            .card { padding: 24px 20px; }
            h1 { font-size: 22px; }
        }
    </style>
</head>
<body>

<?php require_once "includes/particles.php"; ?>

<div class="container">
    <a href="registro.php" class="btn-volver"><i class="fas fa-arrow-left"></i> Volver al registro</a>

    <div class="card">
        <h1>🔒 Política de Privacidad</h1>
        <p class="subtitle">Última actualización: <?= date("d/m/Y") ?></p>

        <h2>1. Información que Recopilamos</h2>
        <p>Al registrarte en Se Le Tiene, recopilamos:</p>
        <ul>
            <li><strong>Nombre y apellido</strong> - Para identificar tu cuenta.</li>
            <li><strong>Correo electrónico</strong> - Para comunicación y notificaciones.</li>
            <li><strong>Teléfono</strong> - Para contacto entre cliente y profesional.</li>
            <li><strong>Ubicación</strong> - Para mostrar profesionales cercanos.</li>
            <li><strong>Dirección IP</strong> - Para seguridad y verificación.</li>
        </ul>

        <h2>2. Uso de la Información</h2>
        <ul>
            <li>Conectar clientes con profesionales.</li>
            <li>Enviar notificaciones sobre solicitudes y servicios.</li>
            <li>Mejorar la plataforma y la experiencia del usuario.</li>
            <li>Prevenir fraudes y garantizar la seguridad.</li>
        </ul>

        <h2>3. Compartir Información</h2>
        <p><strong>No vendemos ni compartimos</strong> tu información personal con terceros, excepto:</p>
        <ul>
            <li>Entre cliente y profesional para la prestación del servicio.</li>
            <li>Cuando sea requerido por la ley.</li>
        </ul>

        <div class="highlight-box">
            <p><strong>🔒 Tu información está segura.</strong> Se Le Tiene utiliza medidas de seguridad para proteger tus datos.</p>
        </div>

        <h2>4. Seguridad</h2>
        <ul>
            <li>Usamos encriptación para proteger contraseñas.</li>
            <li>Acceso restringido a información personal.</li>
            <li>Monitoreo continuo de la plataforma.</li>
        </ul>

        <h2>5. Cookies</h2>
        <p>Usamos cookies para mejorar la experiencia de usuario. Puedes desactivarlas en tu navegador.</p>

        <h2>6. Tus Derechos</h2>
        <ul>
            <li>Acceder a tus datos personales.</li>
            <li>Corregir información incorrecta.</li>
            <li>Solicitar la eliminación de tu cuenta.</li>
            <li>Retirar tu consentimiento en cualquier momento.</li>
        </ul>

        <h2>7. Contacto</h2>
        <p>Si tienes preguntas sobre tu privacidad, contáctanos:</p>
        <ul>
            <li><strong>Email:</strong> privacidad@seletiene.com</li>
            <li><strong>Teléfono:</strong> +57 300 000 0000</li>
        </ul>

        <div class="footer-text">
            <p>© <?= date("Y") ?> Se Le Tiene - Todos los derechos reservados</p>
        </div>
    </div>
</div>

</body>
</html>