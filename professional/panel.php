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

// Obtener datos del profesional
$sql = "SELECT p.*, u.nombre, u.apellido, u.telefono, u.ciudad, u.departamento, u.email
        FROM profesionales p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        WHERE u.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("No tienes perfil de profesional configurado.");
}

$profesional = $result->fetch_assoc();
$stmt->close();

$nombre_completo = $profesional["nombre"] . " " . $profesional["apellido"];
$inicial = strtoupper(substr($profesional["nombre"], 0, 1));

// Obtener estadísticas de solicitudes
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'aprobada_admin' THEN 1 ELSE 0 END) as aprobadas,
            SUM(CASE WHEN estado = 'aceptada' THEN 1 ELSE 0 END) as aceptadas,
            SUM(CASE WHEN estado = 'finalizada' THEN 1 ELSE 0 END) as finalizadas,
            SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
        FROM solicitudes WHERE profesional_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $profesional["id"]);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// Obtener comisiones del profesional
$sql = "SELECT 
            COUNT(*) as total_comisiones,
            SUM(comision) as total_comisiones_generadas,
            SUM(monto_profesional) as total_recibido
        FROM comisiones 
        WHERE profesional_id = ? AND estado = 'pagada'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $profesional["id"]);
$stmt->execute();
$result = $stmt->get_result();
$comisiones = $result->fetch_assoc();
$stmt->close();

// ==========================================
// OBTENER CALIFICACIONES DEL PROFESIONAL
// ==========================================
$sql = "SELECT 
            AVG(puntuacion) as promedio,
            COUNT(*) as total_calificaciones
        FROM calificaciones 
        WHERE profesional_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $profesional["id"]);
$stmt->execute();
$result = $stmt->get_result();
$calificaciones = $result->fetch_assoc();
$stmt->close();

$promedio = number_format((float)($calificaciones['promedio'] ?? 0), 1);
$total_calificaciones = (int)($calificaciones['total_calificaciones'] ?? 0);
// ==========================================
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Profesional - Se Le Tiene</title>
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
            border-left: 4px solid var(--accent);
        }
        .welcome-card .avatar-large {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #d97706);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 700;
            flex-shrink: 0;
            overflow: hidden;
        }
        .welcome-card .avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }
        .stat-item {
            background: var(--card);
            padding: 18px 16px;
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
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
            word-break: break-word;
            max-width: 100%;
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
        .stat-item .sub-label {
            font-size: 12px;
            color: var(--text-light);
            margin-top: 2px;
        }
        .stat-item.pendiente .number { color: var(--accent); }
        .stat-item.aceptada .number { color: var(--success); }
        .stat-item.finalizada .number { color: var(--secondary); }
        .stat-item.total .number { color: var(--primary); }
        .stat-item.comisiones .number { color: var(--secondary-dark); }
        .stat-item.calificacion .number { color: #8b5cf6; }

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
            <a href="/se-le-tiene/perfil.php?id=<?= $profesional['id'] ?>"><i class="fas fa-user"></i> Mi perfil</a>
            <div class="user-badge">
                <span class="avatar-mini">
                    <?php if (!empty($profesional["foto"]) && file_exists($profesional["foto"])): ?>
                        <img src="<?= htmlspecialchars($profesional["foto"]) ?>" alt="Foto">
                    <?php else: ?>
                        <?= $inicial ?>
                    <?php endif; ?>
                </span>
                <?= htmlspecialchars($nombre_completo) ?>
            </div>
            <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </nav>
    </div>
</header>

<div class="container">

    <div class="welcome-card">
        <div class="avatar-large">
            <?php if (!empty($profesional["foto"]) && file_exists($profesional["foto"])): ?>
                <img src="<?= htmlspecialchars($profesional["foto"]) ?>" alt="Foto">
            <?php else: ?>
                <?= $inicial ?>
            <?php endif; ?>
        </div>
        <div class="welcome-text">
            <h1>¡Hola, <?= htmlspecialchars($profesional["nombre"]) ?>! 👨‍🔧</h1>
            <p>Panel de control profesional. Gestiona tus servicios y solicitudes.</p>
        </div>
        <div class="welcome-actions">
            <a href="mis_solicitudes.php" class="btn btn-primary-custom">
                <i class="fas fa-inbox"></i> Ver solicitudes
            </a>
            <a href="editar_perfil.php" class="btn btn-outline-custom">
                <i class="fas fa-user-edit"></i> Editar perfil
            </a>
            <a href="../upload_foto_profesional.php" class="btn btn-outline-custom">
                <i class="fas fa-camera"></i> Foto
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
        <div class="stat-item comisiones">
            <span class="icon-stat">💰</span>
            <div class="number">$<?= number_format($comisiones['total_recibido'] ?? 0, 0) ?></div>
            <div class="label">Total recibido</div>
        </div>
        <div class="stat-item calificacion">
            <span class="icon-stat">⭐</span>
            <div class="number"><?= $promedio ?></div>
            <div class="label">Calificación promedio</div>
            <div class="sub-label"><?= $total_calificaciones ?> calificaciones</div>
        </div>
    </div>

    <!-- ACCIONES RÁPIDAS -->
    <h2 class="section-title">⚡ Acciones rápidas</h2>
    <div class="acciones-grid">
        <a href="mis_solicitudes.php" class="accion-item">
            <span class="icon">📋</span>
            <h4>Solicitudes recibidas</h4>
            <p>Gestiona las solicitudes de clientes</p>
            <?php if (($stats['pendientes'] ?? 0) > 0): ?>
                <span class="badge-count"><?= $stats['pendientes'] ?> nuevas</span>
            <?php else: ?>
                <span class="badge-count zero">0 nuevas</span>
            <?php endif; ?>
        </a>
        <a href="editar_perfil.php" class="accion-item">
            <span class="icon">✏️</span>
            <h4>Editar perfil</h4>
            <p>Actualiza tu información profesional</p>
        </a>
        <a href="../upload_foto_profesional.php" class="accion-item">
            <span class="icon">📸</span>
            <h4>Subir foto</h4>
            <p>Agrega una foto profesional</p>
        </a>
        <a href="../perfil.php?id=<?= $profesional['id'] ?>" class="accion-item" target="_blank">
            <span class="icon">👀</span>
            <h4>Ver perfil público</h4>
            <p>Como te ven los clientes</p>
        </a>
    </div>

</div>

<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html>