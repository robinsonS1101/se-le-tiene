<?php
require_once "../config/conexion.php";
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION["rol"] != "cliente") {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];

$sql = "SELECT 
            s.*,
            p.id as profesional_id,
            p.profesion,
            u.nombre as profesional_nombre,
            u.apellido as profesional_apellido,
            p.foto as profesional_foto
        FROM solicitudes s
        INNER JOIN profesionales p ON s.profesional_id = p.id
        INNER JOIN usuarios u ON p.usuario_id = u.id
        WHERE s.cliente_id = ?
        ORDER BY s.fecha_creacion DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$solicitudes = [];
while ($row = $result->fetch_assoc()) {
    $solicitudes[] = $row;
}
$stmt->close();

$nombre_cliente = $_SESSION["nombre"] ?? "Cliente";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "C", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Solicitudes - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #0f172a;
            --secondary: #3b82f6;
            --secondary-dark: #2563eb;
            --accent: #f59e0b;
            --success: #10b981;
            --danger: #ef4444;
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #0f172a;
            --text-secondary: #64748b;
            --text-light: #94a3b8;
            --shadow: 0 4px 24px rgba(15, 23, 42, 0.06);
            --shadow-hover: 0 12px 48px rgba(15, 23, 42, 0.10);
            --radius: 20px;
            --radius-sm: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
        }
        .container { max-width: 900px; margin: 0 auto; padding: 24px; }

        /* ============================================
           HEADER
           ============================================ */
        .header {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0,0,0,0.04);
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 100;
            height: 72px;
            display: flex;
            align-items: center;
        }
        .header-inner {
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 24px;
            font-weight: 900;
            color: var(--primary);
            text-decoration: none;
            letter-spacing: -0.5px;
        }
        .logo span { color: var(--secondary); }
        .logo .dot {
            width: 6px;
            height: 6px;
            background: var(--accent);
            border-radius: 50%;
            display: inline-block;
            margin-left: 4px;
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .nav-links a {
            color: var(--text-secondary);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
            transition: var(--transition);
        }
        .nav-links a:hover {
            color: var(--text);
            background: rgba(0,0,0,0.04);
        }
        .nav-links a.btn-primary {
            background: var(--secondary);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
        }
        .nav-links a.btn-primary:hover {
            background: var(--secondary-dark);
            transform: scale(1.02);
        }
        .nav-links .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(59, 130, 246, 0.08);
            padding: 6px 16px 6px 12px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text);
        }
        .nav-links .user-badge .avatar-mini {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 700;
        }
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--text);
            cursor: pointer;
            padding: 8px;
        }

        /* ============================================
           PAGE HEADER
           ============================================ */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 28px 0 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-header h1 {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
        }
        .page-header a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .page-header a:hover { color: var(--secondary-dark); }

        /* ============================================
           SOLICITUD CARD
           ============================================ */
        .solicitud-card {
            background: var(--card);
            border-radius: var(--radius-sm);
            padding: 24px 28px;
            margin-bottom: 16px;
            box-shadow: var(--shadow);
            border-left: 5px solid var(--accent);
            transition: var(--transition);
        }
        .solicitud-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        .solicitud-card.aprobada_admin { border-left-color: #8b5cf6; }
        .solicitud-card.aceptada { border-left-color: var(--success); }
        .solicitud-card.finalizada { border-left-color: var(--secondary); }
        .solicitud-card.cancelada { border-left-color: var(--danger); }

        .solicitud-card .header-solicitud {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 10px;
        }
        .solicitud-card .header-solicitud h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }
        .solicitud-card .header-solicitud .estado {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .estado.pendiente { background: #fef3c7; color: #92400e; }
        .estado.aprobada_admin { background: #ede9fe; color: #5b21b6; }
        .estado.aceptada { background: #d1fae5; color: #065f46; }
        .estado.finalizada { background: #dbeafe; color: #1e40af; }
        .estado.cancelada { background: #fee2e2; color: #991b1b; }

        .solicitud-card .info-solicitud {
            margin: 12px 0 8px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 24px;
        }
        .solicitud-card .info-solicitud p {
            color: var(--text-secondary);
            font-size: 14px;
        }
        .solicitud-card .info-solicitud p strong {
            color: var(--text);
        }

        .solicitud-card .precio-box {
            background: #eff6ff;
            padding: 10px 16px;
            border-radius: var(--radius-sm);
            margin: 10px 0 14px;
            display: inline-block;
        }
        .solicitud-card .precio-box strong { color: var(--secondary); }

        .solicitud-card .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 12px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
        }
        .solicitud-card .actions .btn {
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-outline {
            border: 1.5px solid var(--secondary);
            color: var(--secondary);
        }
        .btn-outline:hover {
            background: var(--secondary);
            color: white;
        }
        .btn-success-custom {
            background: var(--success);
            color: white;
        }
        .btn-success-custom:hover {
            background: #059669;
            transform: scale(1.02);
        }

        /* ============================================
           EMPTY STATE
           ============================================ */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: var(--card);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
        }
        .empty-state .icon { font-size: 48px; margin-bottom: 16px; display: block; }
        .empty-state h3 { font-size: 20px; color: var(--primary); }
        .empty-state p { color: var(--text-secondary); margin-top: 8px; }
        .empty-state .btn {
            display: inline-block;
            margin-top: 16px;
            padding: 12px 32px;
            background: var(--secondary);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
        }

        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 768px) {
            .mobile-toggle { display: block; }
            .nav-links {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 72px;
                left: 0;
                right: 0;
                background: white;
                padding: 20px;
                box-shadow: var(--shadow-hover);
                border-bottom: 1px solid rgba(0,0,0,0.04);
                gap: 4px;
            }
            .nav-links.open { display: flex; }
            .nav-links a { width: 100%; text-align: center; padding: 12px; }
            .nav-links .user-badge { width: 100%; justify-content: center; }

            .solicitud-card { padding: 20px; }
            .solicitud-card .info-solicitud { grid-template-columns: 1fr; gap: 4px; }
            .page-header { flex-direction: column; text-align: center; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .solicitud-card { padding: 16px; }
        }
    </style>
</head>
<body>

<!-- ==========================================
     HEADER
     ========================================== -->
<header class="header">
    <div class="header-inner">
        <a href="/se-le-tiene/index.php" class="logo">
            Se<span>Le</span>Tiene<span class="dot"></span>
        </a>

        <button class="mobile-toggle" id="mobileToggle" aria-label="Menú">
            <i class="fas fa-bars"></i>
        </button>

        <nav class="nav-links" id="navLinks">
            <a href="/se-le-tiene/buscar.php"><i class="fas fa-search"></i> Buscar</a>
            <a href="/se-le-tiene/client/mis_solicitudes.php"><i class="fas fa-list"></i> Mis solicitudes</a>
            <a href="/se-le-tiene/client/panel.php"><i class="fas fa-user"></i> Panel</a>
            <div class="user-badge">
                <span class="avatar-mini"><?= $inicial ?></span>
                <?= htmlspecialchars($nombre_cliente) ?>
            </div>
            <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </nav>
    </div>
</header>

<!-- ==========================================
     CONTENIDO
     ========================================== -->
<div class="container">

    <div class="page-header">
        <h1><i class="fas fa-list" style="color:var(--secondary);"></i> Mis Solicitudes</h1>
        <a href="panel.php"><i class="fas fa-arrow-left"></i> Volver al panel</a>
    </div>

    <?php if (count($solicitudes) > 0): ?>

        <?php foreach ($solicitudes as $solicitud): ?>

            <div class="solicitud-card <?= $solicitud['estado'] ?>">
                <div class="header-solicitud">
                    <h3><?= htmlspecialchars($solicitud['titulo']) ?></h3>
                    <span class="estado <?= $solicitud['estado'] ?>">
                        <?= strtoupper($solicitud['estado']) ?>
                    </span>
                </div>

                <div class="info-solicitud">
                    <p><strong>Profesional:</strong> <?= htmlspecialchars($solicitud['profesional_nombre'] . " " . $solicitud['profesional_apellido']) ?></p>
                    <p><strong>Fecha:</strong> <?= date("d/m/Y H:i", strtotime($solicitud['fecha_creacion'])) ?></p>
                    <?php if (!empty($solicitud['profesion'])): ?>
                        <p><strong>Especialidad:</strong> <?= htmlspecialchars($solicitud['profesion']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($solicitud['descripcion'])): ?>
                        <p style="grid-column: 1 / -1;"><strong>Descripción:</strong> <?= nl2br(htmlspecialchars($solicitud['descripcion'])) ?></p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($solicitud['presupuesto']) && $solicitud['presupuesto'] > 0): ?>
                    <div class="precio-box">
                        <strong>💰 Presupuesto sugerido:</strong> $<?= number_format((float)$solicitud['presupuesto'], 0) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($solicitud['precio_acordado']) && $solicitud['precio_acordado'] > 0): ?>
                    <div class="precio-box" style="background:#d1fae5; border-left:4px solid var(--success);">
                        <strong>✅ Precio acordado:</strong> $<?= number_format((float)$solicitud['precio_acordado'], 0) ?>
                    </div>
                <?php endif; ?>

                <div class="actions">
                    <a href="../perfil.php?id=<?= $solicitud['profesional_id'] ?>" class="btn btn-outline">
                        <i class="fas fa-user"></i> Ver profesional
                    </a>
                    <?php if ($solicitud['estado'] == 'finalizada'): ?>
                        <a href="../calificar.php?solicitud_id=<?= $solicitud['id'] ?>&profesional_id=<?= $solicitud['profesional_id'] ?>" class="btn btn-success-custom">
                            <i class="fas fa-star"></i> Calificar
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">
            <span class="icon">📭</span>
            <h3>Aún no tienes solicitudes</h3>
            <p>Busca profesionales y solicita sus servicios</p>
            <a href="../buscar.php" class="btn"><i class="fas fa-search"></i> Buscar profesionales</a>
        </div>

    <?php endif; ?>

</div>

<!-- ==========================================
     JAVASCRIPT
     ========================================== -->
<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html>