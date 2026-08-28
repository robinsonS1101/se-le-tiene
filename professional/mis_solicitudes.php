<?php
require_once "../config/conexion.php";
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION["rol"] != "profesional") {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];

$sql = "SELECT id FROM profesionales WHERE usuario_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("No tienes perfil de profesional configurado.");
}

$profesional = $result->fetch_assoc();
$profesional_id = $profesional["id"];
$stmt->close();

// ==========================================
// PROCESAR FINALIZAR SERVICIO
// ==========================================
if (isset($_GET["finalizar"]) && isset($_GET["id"])) {
    $id = (int)$_GET["id"];
    
    // Obtener el profesional_id de la solicitud
    $sql = "SELECT profesional_id FROM solicitudes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $profesional_id_solicitud = $row['profesional_id'];
    $stmt->close();
    
    // Actualizar estado de la solicitud
    $sql = "UPDATE solicitudes SET estado = 'finalizada' WHERE id = ? AND profesional_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $id, $profesional_id_solicitud);
    
    if ($stmt->execute()) {
        // Incrementar trabajos_realizados del profesional
        $sql = "UPDATE profesionales SET trabajos_realizados = trabajos_realizados + 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $profesional_id_solicitud);
        $stmt->execute();
        $stmt->close();
        
        require_once "../includes/toast_functions.php";
        agregar_toast('✅ Servicio marcado como finalizado. El cliente podrá calificarlo.', 'success', 4000);
    }
    $stmt->close();
    header("Location: mis_solicitudes.php");
    exit();
}
// ==========================================

$sql = "SELECT 
            s.*,
            u.nombre as cliente_nombre,
            u.apellido as cliente_apellido,
            u.telefono as cliente_telefono,
            u.email as cliente_email
        FROM solicitudes s
        INNER JOIN usuarios u ON s.cliente_id = u.id
        WHERE s.profesional_id = ?
        ORDER BY 
            CASE s.estado 
                WHEN 'pendiente' THEN 1 
                WHEN 'aprobada_admin' THEN 2 
                WHEN 'aceptada' THEN 3 
                WHEN 'finalizada' THEN 4 
                ELSE 5 
            END,
            s.fecha_creacion DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $profesional_id);
$stmt->execute();
$result = $stmt->get_result();
$solicitudes = [];
while ($row = $result->fetch_assoc()) {
    $solicitudes[] = $row;
}
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["solicitud_id"]) && isset($_POST["accion"])) {
    $solicitud_id = (int)$_POST["solicitud_id"];
    $accion = $_POST["accion"];
    $precio_acordado = (float)($_POST["precio_acordado"] ?? 0);
    
    require_once "../includes/toast_functions.php";
    
    if ($accion == "aceptar") {
        $nuevo_estado = "aceptada";
        $sql = "UPDATE solicitudes SET estado = ?, precio_acordado = ? WHERE id = ? AND profesional_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siii", $nuevo_estado, $precio_acordado, $solicitud_id, $profesional_id);
        
        if ($stmt->execute()) {
            agregar_toast('✅ Solicitud aceptada con éxito. El cliente ha sido notificado.', 'success', 4000);
        } else {
            agregar_toast('❌ Error al aceptar la solicitud.', 'error', 4000);
        }
        $stmt->close();
        header("Location: mis_solicitudes.php");
        exit();
        
    } elseif ($accion == "rechazar") {
        $nuevo_estado = "cancelada";
        $sql = "UPDATE solicitudes SET estado = ? WHERE id = ? AND profesional_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $nuevo_estado, $solicitud_id, $profesional_id);
        
        if ($stmt->execute()) {
            agregar_toast('❌ Solicitud rechazada.', 'warning', 4000);
        } else {
            agregar_toast('❌ Error al rechazar la solicitud.', 'error', 4000);
        }
        $stmt->close();
        header("Location: mis_solicitudes.php");
        exit();
    }
}

$nombre_completo = $_SESSION["nombre"] ?? "Profesional";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "P", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes recibidas - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/se-le-tiene/css/responsive.css">
    <?php require_once "../includes/particles.php"; ?>
    <?php require_once "../includes/toast.php"; ?>
    <?php require_once "../includes/modal_confirm.php"; ?>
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
            position: relative;
        }
        .container { max-width: 900px; margin: 0 auto; padding: 24px; position: relative; z-index: 1; }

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
            background: linear-gradient(135deg, var(--accent), #d97706);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 700;
            overflow: hidden;
        }
        .nav-links .user-badge .avatar-mini img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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

        .btn-volver {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            margin-bottom: 16px;
        }
        .btn-volver:hover { color: var(--secondary-dark); }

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

        .solicitud-card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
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

        .contacto-info {
            background: #d1fae5;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            margin: 10px 0 14px;
            border-left: 4px solid var(--success);
        }
        .contacto-info p {
            color: #065f46;
            font-weight: 500;
            font-size: 14px;
            margin: 2px 0;
        }
        .contacto-info p i { margin-right: 6px; }

        .sin-contacto {
            color: var(--text-light);
            font-style: italic;
            font-size: 14px;
            margin: 10px 0 14px;
            padding: 10px 16px;
            background: var(--bg);
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--accent);
        }

        .form-accion {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }
        .form-accion .precio-input {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .form-accion .precio-input label {
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
        }
        .form-accion .precio-input input {
            padding: 8px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            width: 160px;
            transition: var(--transition);
            background: rgba(255,255,255,0.6);
        }
        .form-accion .precio-input input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }
        .form-accion .btn {
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: 'Inter', sans-serif;
        }
        .btn-success-custom {
            background: var(--success);
            color: white;
        }
        .btn-success-custom:hover {
            background: #059669;
            transform: scale(1.02);
        }
        .btn-danger-custom {
            background: var(--danger);
            color: white;
        }
        .btn-danger-custom:hover {
            background: #dc2626;
            transform: scale(1.02);
        }
        .btn-finalizar {
            background: var(--secondary);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }
        .btn-finalizar:hover {
            background: var(--secondary-dark);
            transform: scale(1.02);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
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

        .acciones-container {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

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
            .form-accion { flex-direction: column; align-items: stretch; }
            .form-accion .precio-input { flex-direction: column; align-items: stretch; }
            .form-accion .precio-input input { width: 100%; }
            .form-accion .btn { justify-content: center; }
            .acciones-container { flex-direction: column; }
            .acciones-container .btn { justify-content: center; }
            .container { padding: 16px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 12px; }
            .solicitud-card { padding: 16px; }
        }
    </style>
</head>
<body>

<!-- ========================================== -->
<!-- HEADER                                      -->
<!-- ========================================== -->
<header class="header">
    <div class="header-inner">
        <a href="/se-le-tiene/index.php" class="logo">
            Se<span>Le</span>Tiene<span class="dot"></span>
        </a>

        <button class="mobile-toggle" id="mobileToggle" aria-label="Menú">
            <i class="fas fa-bars"></i>
        </button>

        <nav class="nav-links" id="navLinks">
            <a href="/se-le-tiene/professional/panel.php"><i class="fas fa-chart-pie"></i> Panel</a>
            <a href="/se-le-tiene/professional/mis_solicitudes.php"><i class="fas fa-inbox"></i> Solicitudes</a>
            <a href="/se-le-tiene/perfil.php?id=<?= $profesional_id ?>"><i class="fas fa-user"></i> Mi perfil</a>
            <div class="user-badge">
                <span class="avatar-mini"><?= $inicial ?></span>
                <?= htmlspecialchars($nombre_completo) ?>
            </div>
            <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </nav>
    </div>
</header>

<!-- ========================================== -->
<!-- CONTENIDO                                  -->
<!-- ========================================== -->
<div class="container">

    <a href="panel.php" class="btn-volver">
        <i class="fas fa-arrow-left"></i> Volver al panel
    </a>

    <div class="page-header">
        <h1><i class="fas fa-inbox" style="color:var(--accent);"></i> Solicitudes Recibidas</h1>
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
                    <p><strong>Cliente:</strong> <?= htmlspecialchars($solicitud['cliente_nombre'] . " " . $solicitud['cliente_apellido']) ?></p>
                    <p><strong>Fecha:</strong> <?= date("d/m/Y H:i", strtotime($solicitud['fecha_creacion'])) ?></p>
                    <?php if (!empty($solicitud['descripcion'])): ?>
                        <p style="grid-column: 1 / -1;"><strong>Descripción:</strong> <?= nl2br(htmlspecialchars($solicitud['descripcion'])) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($solicitud['ciudad'])): ?>
                        <p><strong>📍 Ubicación:</strong> <?= htmlspecialchars($solicitud['ciudad']) ?>
                        <?php if (!empty($solicitud['direccion'])): ?>
                            - <?= htmlspecialchars($solicitud['direccion']) ?>
                        <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($solicitud['presupuesto']) && $solicitud['presupuesto'] > 0): ?>
                    <div class="precio-box">
                        <strong>💰 Presupuesto del cliente:</strong> $<?= number_format((float)$solicitud['presupuesto'], 0) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($solicitud['precio_acordado']) && $solicitud['precio_acordado'] > 0): ?>
                    <div class="precio-box" style="background:#d1fae5; border-left:4px solid var(--success);">
                        <strong>✅ Precio acordado:</strong> $<?= number_format((float)$solicitud['precio_acordado'], 0) ?>
                    </div>
                <?php endif; ?>

                <!-- CONTACTO -->
                <?php if ($solicitud['estado'] == 'aprobada_admin'): ?>
                    <div class="contacto-info">
                        <p><i class="fas fa-phone"></i> Teléfono: <?= htmlspecialchars($solicitud['cliente_telefono'] ?? 'No disponible') ?></p>
                        <p><i class="fas fa-envelope"></i> Email: <?= htmlspecialchars($solicitud['cliente_email'] ?? 'No disponible') ?></p>
                    </div>
                <?php else: ?>
                    <div class="sin-contacto">
                        <i class="fas fa-lock"></i> El contacto se compartirá cuando el administrador confirme el servicio.
                    </div>
                <?php endif; ?>

                <!-- ACCIONES -->
                <div class="acciones-container">

                    <!-- Si está aprobada por admin: Aceptar / Rechazar -->
                    <?php if ($solicitud['estado'] == 'aprobada_admin'): ?>
                        <form method="POST" action="" style="width:100%;">
                            <input type="hidden" name="solicitud_id" value="<?= $solicitud['id'] ?>">
                            <div class="form-accion" style="border-top:none; padding-top:0; margin-top:0;">
                                <div class="precio-input">
                                    <label>💰 Precio acordado (COP):</label>
                                    <input type="number" name="precio_acordado" 
                                           value="<?= $solicitud['precio_acordado'] ?? $solicitud['presupuesto'] ?? 0 ?>" 
                                           min="0" step="1000" required
                                           placeholder="Ingresa el precio final">
                                </div>
                                <button type="submit" name="accion" value="aceptar" class="btn btn-success-custom">
                                    <i class="fas fa-check"></i> Aceptar
                                </button>
                                <button type="submit" name="accion" value="rechazar" class="btn btn-danger-custom">
                                    <i class="fas fa-times"></i> Rechazar
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <!-- Si está aceptada: Finalizar servicio -->
                    <?php if ($solicitud['estado'] == 'aceptada'): ?>
                        <a href="?finalizar=1&id=<?= $solicitud['id'] ?>" class="btn-finalizar" onclick="return confirm('¿Marcar este servicio como finalizado? El cliente podrá calificarlo.')">
                            <i class="fas fa-check-circle"></i> ✅ Finalizar servicio
                        </a>
                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">
            <span class="icon">📭</span>
            <h3>No tienes solicitudes</h3>
            <p>Cuando los clientes te soliciten servicios, aparecerán aquí.</p>
            <a href="../perfil.php?id=<?= $profesional_id ?>" class="btn"><i class="fas fa-user"></i> Ver mi perfil público</a>
        </div>

    <?php endif; ?>

</div>

<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html>