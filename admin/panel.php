<?php
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION["rol"] != "admin") {
    header("Location: ../index.php");
    exit();
}

require_once "../config/conexion.php";
require_once "../includes/toast_functions.php";

// ==========================================
// ESTADÍSTICAS
// ==========================================

// Solicitudes pendientes
$sql = "SELECT COUNT(*) as total FROM solicitudes WHERE estado = 'pendiente'";
$result = $conn->query($sql);
$stats['pendientes'] = $result->fetch_assoc()['total'] ?? 0;

// Usuarios
$sql = "SELECT COUNT(*) as total, 
        SUM(CASE WHEN tipo = 'cliente' THEN 1 ELSE 0 END) as clientes,
        SUM(CASE WHEN tipo = 'profesional' THEN 1 ELSE 0 END) as profesionales
        FROM usuarios";
$result = $conn->query($sql);
$stats['usuarios'] = $result->fetch_assoc();

// Solicitudes por estado
$sql = "SELECT COUNT(*) as total,
        SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
        SUM(CASE WHEN estado = 'aprobada_admin' THEN 1 ELSE 0 END) as aprobadas,
        SUM(CASE WHEN estado = 'aceptada' THEN 1 ELSE 0 END) as aceptadas,
        SUM(CASE WHEN estado = 'finalizada' THEN 1 ELSE 0 END) as finalizadas,
        SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
        FROM solicitudes";
$result = $conn->query($sql);
$stats['solicitudes'] = $result->fetch_assoc();

// Comisiones
$sql = "SELECT 
        COUNT(*) as total,
        SUM(comision) as total_comisiones,
        SUM(monto_total) as total_ventas,
        SUM(CASE WHEN estado = 'pendiente' THEN comision ELSE 0 END) as pendientes_comision,
        SUM(CASE WHEN estado = 'pagada' THEN comision ELSE 0 END) as pagadas_comision
        FROM comisiones";
$result = $conn->query($sql);
$stats['comisiones'] = $result->fetch_assoc();

// Total de profesionales verificados
$sql = "SELECT COUNT(*) as total FROM profesionales WHERE verificado = 1";
$result = $conn->query($sql);
$stats['profesionales_verificados'] = $result->fetch_assoc()['total'] ?? 0;

// ==========================================
// LISTAS
// ==========================================

// Solicitudes pendientes (últimas 5)
$sql = "SELECT s.*, 
        u.nombre as cliente_nombre, 
        u.apellido as cliente_apellido,
        p.profesion,
        pu.nombre as prof_nombre,
        pu.apellido as prof_apellido
        FROM solicitudes s
        INNER JOIN usuarios u ON s.cliente_id = u.id
        INNER JOIN profesionales p ON s.profesional_id = p.id
        INNER JOIN usuarios pu ON p.usuario_id = pu.id
        WHERE s.estado = 'pendiente'
        ORDER BY s.fecha_creacion DESC
        LIMIT 10";
$result = $conn->query($sql);
$solicitudes_pendientes = [];
while ($row = $result->fetch_assoc()) {
    $solicitudes_pendientes[] = $row;
}

// Últimos profesionales registrados
$sql = "SELECT p.id, p.profesion, p.verificado, p.calificacion,
        u.nombre, u.apellido, u.email, u.telefono, u.fecha_registro
        FROM profesionales p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        ORDER BY u.fecha_registro DESC
        LIMIT 5";
$result = $conn->query($sql);
$ultimos_profesionales = [];
while ($row = $result->fetch_assoc()) {
    $ultimos_profesionales[] = $row;
}

// Últimas comisiones
$sql = "SELECT c.*, 
        u.nombre as prof_nombre, 
        u.apellido as prof_apellido
        FROM comisiones c
        INNER JOIN profesionales p ON c.profesional_id = p.id
        INNER JOIN usuarios u ON p.usuario_id = u.id
        ORDER BY c.fecha_creacion DESC
        LIMIT 5";
$result = $conn->query($sql);
$ultimas_comisiones = [];
while ($row = $result->fetch_assoc()) {
    $ultimas_comisiones[] = $row;
}

$nombre_completo = $_SESSION["nombre"] ?? "Admin";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "A", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once "../includes/toast.php"; ?>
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
           STATS GRID
           ============================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin: 28px 0 32px;
        }
        .stat-item {
            background: var(--card);
            padding: 20px 22px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        .stat-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }
        .stat-item .number {
            font-size: 30px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
        }
        .stat-item .label {
            font-size: 13px;
            color: var(--text-secondary);
            font-weight: 500;
            margin-top: 2px;
        }
        .stat-item .icon-stat {
            font-size: 20px;
            margin-bottom: 4px;
            display: block;
            opacity: 0.6;
        }
        .stat-item .badge-stat {
            position: absolute;
            top: 12px;
            right: 12px;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 50px;
        }
        .stat-item.pendiente .number { color: var(--accent); }
        .stat-item.verde .number { color: var(--success); }
        .stat-item.azul .number { color: var(--secondary); }
        .stat-item.primary .number { color: var(--primary); }
        .stat-item.rojo .number { color: var(--danger); }
        .stat-item.morado .number { color: #8b5cf6; }

        /* ============================================
           SECCIONES
           ============================================ */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .section-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }
        .section-header a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
        }
        .section-header a:hover { color: var(--secondary-dark); }

        .grid-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }

        .card {
            background: var(--card);
            padding: 20px 24px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
        }
        .card table { width: 100%; border-collapse: collapse; }
        .card td { padding: 10px 0; border-bottom: 1px solid #e2e8f0; }
        .card tr:last-child td { border-bottom: none; }

        .badge {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-cliente { background: #dbeafe; color: #1e40af; }
        .badge-profesional { background: #fef3c7; color: #92400e; }
        .badge-verificado { background: #d1fae5; color: #065f46; }
        .badge-no-verificado { background: #fee2e2; color: #991b1b; }
        .badge-pendiente { background: #fef3c7; color: #92400e; }
        .badge-aprobada { background: #ede9fe; color: #5b21b6; }
        .badge-aceptada { background: #d1fae5; color: #065f46; }
        .badge-finalizada { background: #dbeafe; color: #1e40af; }
        .badge-cancelada { background: #fee2e2; color: #991b1b; }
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
        .btn-warning { background: var(--accent); color: white; }
        .btn-warning:hover { background: #d97706; transform: scale(1.02); }
        .btn-success-sm { background: var(--success); color: white; }
        .btn-success-sm:hover { background: #059669; transform: scale(1.02); }
        .btn-danger-sm { background: var(--danger); color: white; }
        .btn-danger-sm:hover { background: #dc2626; transform: scale(1.02); }
        .btn-primary-sm { background: var(--secondary); color: white; }
        .btn-primary-sm:hover { background: var(--secondary-dark); transform: scale(1.02); }

        .no-data {
            color: var(--text-light);
            text-align: center;
            padding: 20px 0;
            font-size: 14px;
        }

        .text-muted { color: var(--text-secondary); font-size: 13px; }
        .text-success { color: var(--success); }
        .text-danger { color: var(--danger); }

        /* ============================================
           ACCIONES RÁPIDAS
           ============================================ */
        .acciones-rapidas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }
        .accion-item {
            background: var(--card);
            padding: 20px;
            border-radius: var(--radius-sm);
            text-align: center;
            text-decoration: none;
            color: var(--text);
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid transparent;
        }
        .accion-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }
        .accion-item .icon { font-size: 28px; display: block; margin-bottom: 8px; }
        .accion-item h4 { font-size: 15px; font-weight: 600; }
        .accion-item p { color: var(--text-secondary); font-size: 13px; margin: 0; }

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

            .grid-2col { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .acciones-rapidas { grid-template-columns: 1fr 1fr; }
            .card { padding: 16px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .stats-grid { grid-template-columns: 1fr; }
            .acciones-rapidas { grid-template-columns: 1fr; }
            .card { padding: 14px; }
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

    <!-- ==========================================
    ESTADÍSTICAS
    ========================================== -->
    <div class="stats-grid">
        <div class="stat-item pendiente">
            <span class="icon-stat">📋</span>
            <div class="number"><?= $stats['pendientes'] ?></div>
            <div class="label">Pendientes de aprobar</div>
            <?php if ($stats['pendientes'] > 0): ?>
                <span class="badge-stat badge-pendiente"><?= $stats['pendientes'] ?> nueva(s)</span>
            <?php endif; ?>
        </div>
        <div class="stat-item primary">
            <span class="icon-stat">👥</span>
            <div class="number"><?= number_format($stats['usuarios']['total'] ?? 0) ?></div>
            <div class="label">Usuarios totales</div>
            <div style="font-size:12px; color:var(--text-light); margin-top:2px;">
                <?= $stats['usuarios']['clientes'] ?? 0 ?> clientes · <?= $stats['usuarios']['profesionales'] ?? 0 ?> profesionales
            </div>
        </div>
        <div class="stat-item verde">
            <span class="icon-stat">💰</span>
            <div class="number">$<?= number_format($stats['comisiones']['pagadas_comision'] ?? 0, 0) ?></div>
            <div class="label">Comisiones cobradas</div>
            <?php if (($stats['comisiones']['pendientes_comision'] ?? 0) > 0): ?>
                <div style="font-size:12px; color:var(--accent);">$<?= number_format($stats['comisiones']['pendientes_comision'] ?? 0, 0) ?> pendientes</div>
            <?php endif; ?>
        </div>
        <div class="stat-item azul">
            <span class="icon-stat">📊</span>
            <div class="number">$<?= number_format($stats['comisiones']['total_ventas'] ?? 0, 0) ?></div>
            <div class="label">Ventas totales</div>
        </div>
        <div class="stat-item morado">
            <span class="icon-stat">✅</span>
            <div class="number"><?= $stats['profesionales_verificados'] ?? 0 ?></div>
            <div class="label">Profesionales verificados</div>
        </div>
    </div>

    <!-- ==========================================
    ACCIONES RÁPIDAS
    ========================================== -->
    <div class="acciones-rapidas">
        <a href="#solicitudes-pendientes" class="accion-item">
            <span class="icon">📋</span>
            <h4>Revisar solicitudes</h4>
            <p><?= $stats['pendientes'] ?> pendientes</p>
        </a>
        <a href="profesionales.php" class="accion-item">
            <span class="icon">👨‍🔧</span>
            <h4>Gestionar profesionales</h4>
            <p>Verificar y administrar</p>
        </a>
        <a href="comisiones.php" class="accion-item">
            <span class="icon">💰</span>
            <h4>Comisiones</h4>
            <p>Ver resumen de ganancias</p>
        </a>
        <a href="reportes.php" class="accion-item">
            <span class="icon">📊</span>
            <h4>Reportes</h4>
            <p>Estadísticas y gráficas</p>
        </a>
    </div>

    <!-- ==========================================
    SOLICITUDES PENDIENTES
    ========================================== -->
    <div id="solicitudes-pendientes" class="section-header">
        <h3><i class="fas fa-clock" style="color:var(--accent);"></i> Solicitudes pendientes</h3>
        <?php if (count($solicitudes_pendientes) > 0): ?>
            <a href="#">Ver todas →</a>
        <?php endif; ?>
    </div>

    <div class="card" style="margin-bottom:32px;">
        <?php if (count($solicitudes_pendientes) > 0): ?>
            <table>
                <?php foreach ($solicitudes_pendientes as $s): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($s['titulo']) ?></strong>
                            <br>
                            <span class="text-muted">
                                <?= htmlspecialchars($s['cliente_nombre'] . " " . $s['cliente_apellido']) ?>
                                →
                                <?= htmlspecialchars($s['prof_nombre'] . " " . $s['prof_apellido']) ?>
                                (<?= htmlspecialchars($s['profesion']) ?>)
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <?php if (!empty($s['presupuesto']) && $s['presupuesto'] > 0): ?>
                                <span style="font-size:13px; color:var(--secondary);">$<?= number_format($s['presupuesto'], 0) ?></span><br>
                            <?php endif; ?>
                            <a href="aprobar_solicitud.php?id=<?= $s['id'] ?>" class="btn-sm btn-warning">
                                <i class="fas fa-eye"></i> Revisar
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <div class="no-data">✅ No hay solicitudes pendientes</div>
        <?php endif; ?>
    </div>

    <!-- ==========================================
    GRID 2 COLUMNAS: PROFESIONALES + COMISIONES
    ========================================== -->
    <div class="grid-2col">

        <!-- Últimos profesionales -->
        <div class="card">
            <div class="section-header" style="margin-bottom:12px;">
                <h3 style="font-size:16px;"><i class="fas fa-user-plus" style="color:var(--secondary);"></i> Últimos profesionales</h3>
                <a href="profesionales.php" style="font-size:13px;">Ver todos →</a>
            </div>
            <?php if (count($ultimos_profesionales) > 0): ?>
                <table>
                    <?php foreach ($ultimos_profesionales as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nombre'] . " " . $p['apellido']) ?></strong>
                                <br>
                                <span class="text-muted"><?= htmlspecialchars($p['profesion']) ?></span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <?php if ($p['verificado']): ?>
                                    <span class="badge badge-verificado">✅ Verificado</span>
                                <?php else: ?>
                                    <span class="badge badge-no-verificado">⏳ Pendiente</span>
                                <?php endif; ?>
                                <br>
                                <span style="font-size:12px; color:var(--accent);">⭐ <?= number_format((float)$p['calificacion'], 1) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div class="no-data">No hay profesionales registrados</div>
            <?php endif; ?>
        </div>

        <!-- Últimas comisiones -->
        <div class="card">
            <div class="section-header" style="margin-bottom:12px;">
                <h3 style="font-size:16px;"><i class="fas fa-coins" style="color:var(--success);"></i> Últimas comisiones</h3>
                <a href="comisiones.php" style="font-size:13px;">Ver todas →</a>
            </div>
            <?php if (count($ultimas_comisiones) > 0): ?>
                <table>
                    <?php foreach ($ultimas_comisiones as $c): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($c['prof_nombre'] . " " . $c['prof_apellido']) ?></strong>
                                <br>
                                <span class="text-muted"><?= date("d/m/Y", strtotime($c['fecha_creacion'])) ?></span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <span style="font-weight:600; color:var(--success);">$<?= number_format((float)$c['comision'], 0) ?></span>
                                <br>
                                <?php if ($c['estado'] == 'pagada'): ?>
                                    <span class="badge badge-pagada">Pagada</span>
                                <?php else: ?>
                                    <span class="badge badge-pendiente">Pendiente</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div class="no-data">No hay comisiones registradas</div>
            <?php endif; ?>
        </div>

    </div>

</div>

<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html>