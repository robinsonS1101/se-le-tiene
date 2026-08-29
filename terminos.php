<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Términos y Condiciones - Se Le Tiene</title>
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
        h3 { font-size: 16px; font-weight: 600; color: #0f172a; margin: 20px 0 8px; }
        p { color: #334155; margin-bottom: 12px; font-size: 15px; }
        ul { padding-left: 24px; margin-bottom: 16px; }
        ul li { color: #334155; margin-bottom: 6px; font-size: 15px; }
        .highlight-box {
            background: #fef3c7;
            padding: 16px 20px;
            border-radius: 12px;
            border-left: 4px solid #f59e0b;
            margin: 20px 0;
        }
        .highlight-box strong { color: #92400e; }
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
        <h1>📋 Términos y Condiciones</h1>
        <p class="subtitle">Última actualización: <?= date("d/m/Y") ?></p>

        <h2>1. Aceptación de los Términos</h2>
        <p>Al registrarte en Se Le Tiene, aceptas estos Términos y Condiciones. Si no estás de acuerdo, no uses la plataforma.</p>

        <h2>2. Descripción del Servicio</h2>
        <p>Se Le Tiene es una plataforma que conecta <strong>clientes</strong> con <strong>profesionales independientes</strong>. No somos empleadores ni responsables por los servicios prestados.</p>

        <h2>3. Exención de Responsabilidad</h2>
        <div class="highlight-box">
            <p><strong>⚠️ IMPORTANTE:</strong></p>
            <p><strong>Se Le Tiene NO es responsable por:</strong></p>
            <ul>
                <li>La calidad o idoneidad del servicio prestado por el profesional.</li>
                <li>Daños a la propiedad del cliente durante la prestación del servicio.</li>
                <li>Robo, extravío o pérdida de objetos del cliente por parte del profesional.</li>
                <li>Lesiones personales ocurridas durante el servicio.</li>
                <li>Incumplimiento de plazos o condiciones acordadas entre cliente y profesional.</li>
            </ul>
            <p style="margin-top:10px;"><strong>El cliente acepta que cualquier reclamación debe ser dirigida directamente al profesional, NO a Se Le Tiene.</strong></p>
        </div>

        <h2>4. Obligaciones del Cliente</h2>
        <ul>
            <li>Verificar la identidad y credenciales del profesional antes de contratarlo.</li>
            <li>Asegurar que el profesional tenga acceso seguro a la propiedad.</li>
            <li>Supervisar el servicio si lo considera necesario.</li>
            <li>Reportar cualquier incidente a través de la plataforma.</li>
        </ul>

        <h2>5. Obligaciones del Profesional</h2>
        <ul>
            <li>Prestar el servicio con calidad y profesionalismo.</li>
            <li>Respetar la propiedad del cliente.</li>
            <li>No retirar objetos sin autorización del cliente.</li>
            <li>Responder por cualquier daño causado durante el servicio.</li>
        </ul>

        <h2>6. Verificación de Identidad</h2>
        <p>Se Le Tiene puede solicitar documentos de identidad, antecedentes y otros datos para verificar a los profesionales. Sin embargo, <strong>no garantizamos la veracidad de la información proporcionada por los usuarios.</strong></p>

        <h2>7. Pagos y Comisiones</h2>
        <ul>
            <li>El cliente paga directamente al profesional el precio acordado.</li>
            <li>Se Le Tiene cobra una comisión por cada servicio concretado a través de la plataforma.</li>
            <li>Los precios son acordados entre cliente y profesional.</li>
        </ul>

        <h2>8. Cancelaciones y Reembolsos</h2>
        <ul>
            <li>Las cancelaciones deben ser comunicadas con al menos 24 horas de anticipación.</li>
            <li>Los reembolsos son responsabilidad exclusiva del profesional.</li>
            <li>Se Le Tiene no gestiona reembolsos entre cliente y profesional.</li>
        </ul>

        <h2>9. Calificaciones y Reseñas</h2>
        <ul>
            <li>Los clientes pueden calificar a los profesionales después de cada servicio.</li>
            <li>Las calificaciones son públicas y reflejan la experiencia del cliente.</li>
            <li>Se Le Tiene no modifica las calificaciones, pero puede eliminar reseñas falsas.</li>
        </ul>

        <h2>10. Modificaciones de los Términos</h2>
        <p>Se Le Tiene puede modificar estos términos en cualquier momento. Los cambios serán notificados a los usuarios.</p>

        <h2>11. Ley Aplicable</h2>
        <p>Estos términos se rigen por las leyes de la República de Colombia.</p>

        <div class="footer-text">
            <p>© <?= date("Y") ?> Se Le Tiene - Todos los derechos reservados</p>
        </div>
    </div>
</div>

</body>
</html>