<?php
session_start();

if (!isset($_SESSION["usuario_id"]) || $_SESSION["rol"] != "admin") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexion.php";
require_once "../includes/toast_functions.php";

// ==========================================
// PROCESAR ACCIONES
// ==========================================

// Marcar comisión como pagada
if (isset($_GET["pagar"]) && isset($_GET["id"])) {
    $id = (int)$_GET["id"];
    $sql = "UPDATE comisiones SET estado = 'pagada', fecha_pago = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        agregar_toast('✅ Comisión marcada como pagada.', 'success', 4000);
    } else {
        agregar_toast('❌ Error al actualizar.', 'error', 4000);
    }
    $stmt->close();
    header("Location: comisiones.php");
    exit();
}

// ==========================================
// OBTENER DATOS
// ==========================================

// Resumen de comisiones
$sql = "SELECT 
        COUNT(*) as total,
        SUM(monto_total) as total_ventas,
        SUM(comision) as total_comisiones,
        SUM(monto_profesional) as total_profesionales,
        SUM(CASE WHEN estado = 'pendiente' THEN comision ELSE 0 END) as pendientes,
        SUM(CASE WHEN estado = 'pagada' THEN comision ELSE 0 END) as pagadas
        FROM comisiones";
$result = $conn->query($sql);
$resumen = $result->fetch_assoc();

// Lista de comisiones
$sql = "SELECT c.*, 
        u.nombre as prof_nombre, 
        u.apellido as prof_apellido,
        u2.nombre as cli_nombre,
        u2.apellido as cli_apellido,
        p.profesion
        FROM comisiones c
        INNER JOIN profesionales p ON c.profesional_id = p.id
        INNER JOIN usuarios u ON p.usuario_id = u.id
        INNER JOIN usuarios u2 ON c.cliente_id = u2.id
        ORDER BY c.fecha_creacion DESC
        LIMIT 50";
$result = $conn->query($sql);
$comisiones = [];
while ($row = $result->fetch_assoc()) {
    $comisiones[] = $row;
}

$nombre_completo = $_SESSION["nombre"] ?? "Admin";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "A", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comisiones - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 24px; }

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

        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .resumen-item {
            background: var(--card);
            padding: 18px 20px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            text-align: center;
        }
        .resumen-item .number {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
        }
        .resumen-item .label {
            font-size: 13px;
            color: var(--text-secondary);
        }
        .resumen-item .number.verde { color: var(--success); }
        .resumen-item .number.naranja { color: var(--accent); }
        .resumen-item .number.azul { color: var(--secondary); }

        .card {
            background: var(--card);
            padding: 24px 28px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            overflow-x: auto;
        }
        .card table { width: 100%; border-collapse: collapse; }
        .card td, .card th { padding: 12px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .card th { 
            font-weight: 600; 
            color: var(--text-secondary); 
            font-size: 13px; 
            text-transform: uppercase; 
            letter-spacing: 0.3px; 
        }
        .card tr:last-child td { border-bottom: none; }
        .card .badge {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-pendiente { background: #fef3c7; color: #92400e; }
        .badge-pagada { background: #d1fae5; color: #065f46; }

        .btn-sm {
            padding: 4px 14px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: var(--transition);
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        .btn-success-sm { background: var(--success); color: white; }
        .btn-success-sm:hover { background: #059669; transform: scale(1.02); }
        .btn-secondary-sm { background: var(--text-light); color: white; }
        .btn-secondary-sm:hover { background: var(--text-secondary); }

        .text-center { text-align: center; }
        .text-muted { color: var(--text-secondary); font-size: 13px; }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-light);
        }
        .empty-state .icon { font-size: 48px; margin-bottom: 16px; display: block; }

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

            .card { padding: 16px; }
            .card table { font-size: 13px; }
            .card td, .card th { padding: 8px 4px; }
            .resumen-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .card { padding: 12px; }
            .resumen-grid { grid-template-columns: 1fr; }
            .page-header h1 { font-size: 20px; }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="header-inner">
        <a href="/se-le-tiene/index.php" class="logo">
            Se<span>Le</span>Tiene<span class="dot"></span>
        </a>

        <button class="mobile-toggle" id="mobileToggle" aria-label="Menú">
            <i class="fas fa-bars"></i>
        </button>

        <nav class="nav-links" id="navLinks">
            <a href="/se-le-tiene/admin/panel.php"><i class="fas fa-crown"></i> Dashboard</a>
            <a href="/se-le-tiene/admin/profesionales.php"><i class="fas fa-users"></i> Profesionales</a>
            <a href="/se-le-tiene/admin/comisiones.php"><i class="fas fa-coins"></i> Comisiones</a>
            <div class="user-badge">
                <span class="avatar-mini"><?= $inicial ?></span>
                <?= htmlspecialchars($nombre_completo) ?>
            </div>
            <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </nav>
    </div>
</header>

<div class="container">

    <div class="page-header">
        <h1><i class="fas fa-coins" style="color:var(--success);"></i> Gestionar Comisiones</h1>
        <a href="panel.php"><i class="fas fa-arrow-left"></i> Volver al panel</a>
    </div>

    <!-- Resumen -->
    <div class="resumen-grid">
        <div class="resumen-item">
            <div class="number"><?= $resumen['total'] ?? 0 ?></div>
            <div class="label">Total transacciones</div>
        </div>
        <div class="resumen-item">
            <div class="number verde">$<?= number_format($resumen['total_comisiones'] ?? 0, 0) ?></div>
            <div class="label">Comisiones totales</div>
        </div>
        <div class="resumen-item">
            <div class="number azul">$<?= number_format($resumen['total_ventas'] ?? 0, 0) ?></div>
            <div class="label">Ventas totales</div>
        </div>
        <div class="resumen-item">
            <div class="number naranja">$<?= number_format($resumen['pendientes'] ?? 0, 0) ?></div>
            <div class="label">Pendientes de pago</div>
        </div>
        <div class="resumen-item">
            <div class="number verde">$<?= number_format($resumen['pagadas'] ?? 0, 0) ?></div>
            <div class="label">Comisiones pagadas</div>
        </div>
    </div>

    <!-- Lista de comisiones -->
    <div class="card">
        <?php if (count($comisiones) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Profesional</th>
                        <th>Cliente</th>
                        <th>Monto</th>
                        <th>Comisión</th>
                        <th>Recibe</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th class="text-center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comisiones as $c): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($c['prof_nombre'] . " " . $c['prof_apellido']) ?></strong>
                                <br>
                                <span class="text-muted"><?= htmlspecialchars($c['profesion']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($c['cli_nombre'] . " " . $c['cli_apellido']) ?></td>
                            <td><strong>$<?= number_format((float)$c['monto_total'], 0) ?></strong></td>
                            <td style="color:var(--success); font-weight:600;">$<?= number_format((float)$c['comision'], 0) ?></td>
                            <td>$<?= number_format((float)$c['monto_profesional'], 0) ?></td>
                            <td class="text-muted"><?= date("d/m/Y", strtotime($c['fecha_creacion'])) ?></td>
                            <td>
                                <?php if ($c['estado'] == 'pagada'): ?>
                                    <span class="badge badge-pagada">✅ Pagada</span>
                                <?php else: ?>
                                    <span class="badge badge-pendiente">⏳ Pendiente</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($c['estado'] == 'pendiente'): ?>
                                    <a href="#" class="btn-sm btn-success-sm" onclick="confirmarPagar(<?= $c['id'] ?>, '<?= addslashes($c['prof_nombre'] . ' ' . $c['prof_apellido']) ?>', <?= $c['comision'] ?>)">
                                        💰 Pagar
                                    </a>
                                <?php else: ?>
                                    <span class="btn-sm btn-secondary-sm" style="opacity:0.5; cursor:default;">Pagado</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="icon">💰</span>
                <h3>No hay comisiones registradas</h3>
                <p>Las comisiones aparecerán aquí cuando se aprueben servicios.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    // ==========================================
    // FUNCIONES DE CONFIRMACIÓN CON MODAL
    // ==========================================
    
    function confirmarPagar(id, nombre, monto) {
    confirmModal({
        title: '💰 Pagar comisión',
        message: '¿Deseas marcar como pagada la comisión de <strong>' + nombre + '</strong> por <strong>$' + parseInt(monto).toLocaleString() + '</strong>? Esta acción confirmará que el profesional ha recibido su pago.',
        icon: '💰',
        type: 'success',
        confirmText: 'Pagar'
    }).then(() => {
        window.location.href = '?pagar=1&id=' + id;
    }).catch(() => {});
    return false;
}
</script>

<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html> 