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

// Obtener datos del cliente
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result->fetch_assoc();
$stmt->close();

// Contar solicitudes del cliente
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'aprobada_admin' THEN 1 ELSE 0 END) as aprobadas,
            SUM(CASE WHEN estado = 'aceptada' THEN 1 ELSE 0 END) as aceptadas,
            SUM(CASE WHEN estado = 'finalizada' THEN 1 ELSE 0 END) as finalizadas,
            SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
        FROM solicitudes WHERE cliente_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

$nombre_completo = $cliente["nombre"] . " " . $cliente["apellido"];
$inicial = strtoupper(substr($cliente["nombre"], 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Cliente - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #0f172a;
            --primary-light: #1e293b;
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
           WELCOME
           ============================================ */
        .welcome-card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 32px 36px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 24px;
            flex-wrap: wrap;
            margin-bottom: 32px;
        }
        .welcome-card .avatar-large {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .welcome-card .welcome-text h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }
        .welcome-card .welcome-text p {
            color: var(--text-secondary);
            font-size: 15px;
        }
        .welcome-card .welcome-actions {
            margin-left: auto;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .welcome-card .welcome-actions .btn {
            padding: 10px 24px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary-custom {
            background: var(--secondary);
            color: white;
        }
        .btn-primary-custom:hover {
            background: var(--secondary-dark);
            transform: scale(1.02);
        }
        .btn-outline-custom {
            border: 1.5px solid var(--secondary);
            color: var(--secondary);
        }
        .btn-outline-custom:hover {
            background: var(--secondary);
            color: white;
        }

        /* ============================================
           STATS GRID
           ============================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        .stat-item {
            background: var(--card);
            padding: 22px 24px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: center;
        }
        .stat-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }
        .stat-item .number {
            font-size: 32px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
        }
        .stat-item .label {
            font-size: 13px;
            color: var(--text-secondary);
            font-weight: 500;
            margin-top: 4px;
        }
        .stat-item .icon-stat {
            font-size: 22px;
            margin-bottom: 4px;
            display: block;
        }
        .stat-item.pendiente .number { color: var(--accent); }
        .stat-item.aceptada .number { color: var(--success); }
        .stat-item.finalizada .number { color: var(--secondary); }
        .stat-item.total .number { color: var(--primary); }

        /* ============================================
           ACCIONES RÁPIDAS
           ============================================ */
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
        }
        .acciones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        .accion-item {
            background: var(--card);
            padding: 28px 20px;
            border-radius: var(--radius-sm);
            text-align: center;
            text-decoration: none;
            color: var(--text);
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid transparent;
        }
        .accion-item:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }
        .accion-item .icon {
            font-size: 32px;
            display: block;
            margin-bottom: 12px;
        }
        .accion-item h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .accion-item p {
            color: var(--text-secondary);
            font-size: 13px;
            margin: 0;
        }
        .accion-item .badge-count {
            display: inline-block;
            background: var(--accent);
            color: white;
            font-size: 12px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 50px;
            margin-top: 8px;
        }
        .accion-item .badge-count.zero {
            background: var(--text-light);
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

            .welcome-card {
                flex-direction: column;
                text-align: center;
                padding: 24px 20px;
            }
            .welcome-card .welcome-actions { margin-left: 0; }
            .welcome-card .welcome-actions .btn { width: 100%; justify-content: center; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .acciones-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ==========================================
     HEADER
     ========================================== -->
     <?php require_once "../includes/toast.php"; ?>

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
            <div class="user-badge">
                <span class="avatar-mini"><?= $inicial ?></span>
                <?= htmlspecialchars($nombre_completo) ?>
            </div>
            <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </nav>
    </div>
</header>

<!-- ==========================================
     CONTENIDO
     ========================================== -->
<div class="container">

    <!-- WELCOME -->
    <div class="welcome-card">
        <div class="avatar-large"><?= $inicial ?></div>
        <div class="welcome-text">
            <h1>¡Hola, <?= htmlspecialchars($cliente["nombre"]) ?>! 👋</h1>
            <p>Bienvenido a tu panel. Aquí puedes gestionar tus solicitudes y servicios.</p>
        </div>
        <div class="welcome-actions">
            <a href="/se-le-tiene/buscar.php" class="btn btn-primary-custom">
                <i class="fas fa-search"></i> Buscar profesionales
            </a>
            <a href="editar_perfil.php" class="btn btn-outline-custom">
                <i class="fas fa-user-edit"></i> Editar perfil
            </a>
        </div>
    </div>

    <!-- ESTADÍSTICAS -->
    <div class="stats-grid">
        <div class="stat-item total">
            <span class="icon-stat">📋</span>
            <div class="number"><?= $stats['total'] ?? 0 ?></div>
            <div class="label">Total solicitudes</div>
        </div>
        <div class="stat-item pendiente">
            <span class="icon-stat">⏳</span>
            <div class="number"><?= $stats['pendientes'] ?? 0 ?></div>
            <div class="label">Pendientes</div>
        </div>
        <div class="stat-item aceptada">
            <span class="icon-stat">✅</span>
            <div class="number"><?= ($stats['aprobadas'] ?? 0) + ($stats['aceptadas'] ?? 0) ?></div>
            <div class="label">En proceso</div>
        </div>
        <div class="stat-item finalizada">
            <span class="icon-stat">⭐</span>
            <div class="number"><?= $stats['finalizadas'] ?? 0 ?></div>
            <div class="label">Finalizadas</div>
        </div>
    </div>

    <!-- ACCIONES RÁPIDAS -->
    <h2 class="section-title">⚡ Acciones rápidas</h2>
    <div class="acciones-grid">
        <a href="/se-le-tiene/buscar.php" class="accion-item">
            <span class="icon">🔍</span>
            <h4>Buscar profesionales</h4>
            <p>Encuentra al profesional que necesitas</p>
        </a>
        <a href="mis_solicitudes.php" class="accion-item">
            <span class="icon">📋</span>
            <h4>Mis solicitudes</h4>
            <p>Gestiona tus solicitudes</p>
            <?php if (($stats['pendientes'] ?? 0) > 0): ?>
                <span class="badge-count"><?= $stats['pendientes'] ?> pendientes</span>
            <?php else: ?>
                <span class="badge-count zero">0 pendientes</span>
            <?php endif; ?>
        </a>
        <a href="editar_perfil.php" class="accion-item">
            <span class="icon">👤</span>
            <h4>Editar perfil</h4>
            <p>Actualiza tu información personal</p>
        </a>
        <?php if (($stats['finalizadas'] ?? 0) > 0): ?>
            <a href="mis_solicitudes.php?filter=finalizadas" class="accion-item">
                <span class="icon">⭐</span>
                <h4>Calificar servicios</h4>
                <p>Tienes <?= $stats['finalizadas'] ?> servicios por calificar</p>
            </a>
        <?php endif; ?>
    </div>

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