<?php
session_start();

if (!isset($_SESSION["usuario_id"]) || $_SESSION["rol"] != "admin") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexion.php";

// ==========================================
// OBTENER DATOS PARA REPORTES
// ==========================================

// Total de solicitudes por mes (últimos 6 meses)
$sql = "SELECT 
        DATE_FORMAT(fecha_creacion, '%Y-%m') as mes,
        COUNT(*) as total,
        SUM(CASE WHEN estado = 'finalizada' THEN 1 ELSE 0 END) as finalizadas
        FROM solicitudes
        WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(fecha_creacion, '%Y-%m')
        ORDER BY mes DESC";
$result = $conn->query($sql);
$solicitudes_mes = [];
while ($row = $result->fetch_assoc()) {
    $solicitudes_mes[] = $row;
}

// Top 5 profesionales más solicitados
$sql = "SELECT 
        p.id,
        u.nombre,
        u.apellido,
        p.profesion,
        COUNT(s.id) as total_solicitudes,
        p.calificacion
        FROM profesionales p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        LEFT JOIN solicitudes s ON p.id = s.profesional_id
        GROUP BY p.id
        ORDER BY total_solicitudes DESC
        LIMIT 5";
$result = $conn->query($sql);
$top_profesionales = [];
while ($row = $result->fetch_assoc()) {
    $top_profesionales[] = $row;
}

// Top 5 clientes que más solicitan
$sql = "SELECT 
        u.id,
        u.nombre,
        u.apellido,
        COUNT(s.id) as total_solicitudes
        FROM usuarios u
        INNER JOIN solicitudes s ON u.id = s.cliente_id
        GROUP BY u.id
        ORDER BY total_solicitudes DESC
        LIMIT 5";
$result = $conn->query($sql);
$top_clientes = [];
while ($row = $result->fetch_assoc()) {
    $top_clientes[] = $row;
}

// Total de ingresos por mes
$sql = "SELECT 
        DATE_FORMAT(fecha_creacion, '%Y-%m') as mes,
        SUM(comision) as total_comision
        FROM comisiones
        WHERE estado = 'pagada'
        GROUP BY DATE_FORMAT(fecha_creacion, '%Y-%m')
        ORDER BY mes DESC
        LIMIT 6";
$result = $conn->query($sql);
$ingresos_mes = [];
while ($row = $result->fetch_assoc()) {
    $ingresos_mes[] = $row;
}

$nombre_completo = $_SESSION["nombre"] ?? "Admin";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "A", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Admin</title>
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

        .grid-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        .card {
            background: var(--card);
            padding: 20px 24px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
        }
        .card h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 12px;
        }
        .card table { width: 100%; border-collapse: collapse; }
        .card td { padding: 8px 0; border-bottom: 1px solid #e2e8f0; }
        .card tr:last-child td { border-bottom: none; }
        .card .text-muted { color: var(--text-secondary); font-size: 13px; }
        .card .number {
            font-weight: 700;
            color: var(--primary);
        }
        .card .number.verde { color: var(--success); }
        .card .number.naranja { color: var(--accent); }
        .card .number.azul { color: var(--secondary); }

        .empty-state {
            text-align: center;
            padding: 30px 20px;
            color: var(--text-light);
        }
        .empty-state .icon { font-size: 36px; margin-bottom: 12px; display: block; }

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
            .card { padding: 16px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .card { padding: 12px; }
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
        <h1><i class="fas fa-chart-bar" style="color:var(--secondary);"></i> Reportes</h1>
        <a href="panel.php"><i class="fas fa-arrow-left"></i> Volver al panel</a>
    </div>

    <div class="grid-2col">

        <!-- Solicitudes por mes -->
        <div class="card">
            <h3><i class="fas fa-calendar-alt" style="color:var(--secondary);"></i> Solicitudes por mes</h3>
            <?php if (count($solicitudes_mes) > 0): ?>
                <table>
                    <?php foreach ($solicitudes_mes as $s): ?>
                        <tr>
                            <td><?= date("M Y", strtotime($s['mes'] . "-01")) ?></td>
                            <td style="text-align:right;">
                                <span class="number naranja"><?= $s['total'] ?></span>
                                <span class="text-muted"> totales</span>
                                <br>
                                <span class="number verde"><?= $s['finalizadas'] ?></span>
                                <span class="text-muted"> finalizadas</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">📊</span>
                    <p>No hay datos de solicitudes</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Top profesionales -->
        <div class="card">
            <h3><i class="fas fa-trophy" style="color:var(--accent);"></i> Top 5 profesionales</h3>
            <?php if (count($top_profesionales) > 0): ?>
                <table>
                    <?php foreach ($top_profesionales as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nombre'] . " " . $p['apellido']) ?></strong>
                                <br>
                                <span class="text-muted"><?= htmlspecialchars($p['profesion']) ?></span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <span class="number"><?= $p['total_solicitudes'] ?? 0 ?></span>
                                <span class="text-muted"> solicitudes</span>
                                <br>
                                <span style="color:var(--accent);">⭐ <?= number_format((float)$p['calificacion'], 1) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">👨‍🔧</span>
                    <p>No hay datos de profesionales</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Top clientes -->
        <div class="card">
            <h3><i class="fas fa-user-friends" style="color:var(--success);"></i> Top 5 clientes</h3>
            <?php if (count($top_clientes) > 0): ?>
                <table>
                    <?php foreach ($top_clientes as $c): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($c['nombre'] . " " . $c['apellido']) ?></strong>
                            </td>
                            <td style="text-align:right;">
                                <span class="number azul"><?= $c['total_solicitudes'] ?></span>
                                <span class="text-muted"> solicitudes</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">👤</span>
                    <p>No hay datos de clientes</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Ingresos por mes -->
        <div class="card">
            <h3><i class="fas fa-money-bill-wave" style="color:var(--success);"></i> Ingresos por mes</h3>
            <?php if (count($ingresos_mes) > 0): ?>
                <table>
                    <?php foreach ($ingresos_mes as $i): ?>
                        <tr>
                            <td><?= date("M Y", strtotime($i['mes'] . "-01")) ?></td>
                            <td style="text-align:right;">
                                <span class="number verde">$<?= number_format((float)$i['total_comision'], 0) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">💰</span>
                    <p>No hay datos de ingresos</p>
                </div>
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