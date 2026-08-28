<?php
session_start();
require_once "config/conexion.php";
require_once "includes/toast_functions.php";

// Obtener categorías
$sql = "SELECT * FROM categorias WHERE estado = 'activo' ORDER BY nombre LIMIT 8";
$result = $conn->query($sql);
$categorias = [];
while ($row = $result->fetch_assoc()) {
    $categorias[] = $row;
}

// Obtener profesionales destacados
$sql = "SELECT 
            p.*, 
            u.nombre, 
            u.apellido, 
            u.ciudad, 
            u.departamento,
            p.foto
        FROM profesionales p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.calificacion >= 4.0
        ORDER BY p.calificacion DESC
        LIMIT 6";
$result = $conn->query($sql);
$destacados = [];
while ($row = $result->fetch_assoc()) {
    $destacados[] = $row;
}

// Estadísticas
$sql = "SELECT 
        (SELECT COUNT(*) FROM profesionales) as total_profesionales,
        (SELECT COUNT(*) FROM solicitudes) as total_solicitudes,
        (SELECT COUNT(*) FROM usuarios WHERE tipo = 'cliente') as total_clientes";
$result = $conn->query($sql);
$stats = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Se Le Tiene - Profesionales de confianza</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/se-le-tiene/css/responsive.css">
    <?php require_once "includes/particles.php"; ?>
    <?php require_once "includes/toast.php"; ?>
    <?php require_once "includes/modal_confirm.php"; ?>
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
            position: relative;
            overflow-x: hidden;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 24px; position: relative; z-index: 1; }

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
           HERO
           ============================================ */
        .hero {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.10);
            border-radius: 24px;
            padding: 60px 40px;
            margin: 30px 0 40px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: rgba(255,255,255,0.03);
            border-radius: 50%;
            pointer-events: none;
        }
        .hero h1 {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        .hero h1 .highlight {
            color: var(--secondary);
        }
        .hero p {
            font-size: 20px;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto 30px;
            position: relative;
            z-index: 1;
        }
        .hero .search-box {
            display: flex;
            max-width: 550px;
            margin: 0 auto;
            gap: 10px;
            position: relative;
            z-index: 1;
            flex-wrap: wrap;
        }
        .hero .search-box input {
            flex: 1;
            min-width: 200px;
            padding: 16px 24px;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        .hero .search-box input:focus { outline: none; }
        .hero .search-box button {
            padding: 16px 35px;
            background: #ff6b00;
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s, transform 0.2s;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 4px 20px rgba(255, 107, 0, 0.30);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .hero .search-box button:hover { 
            background: #e05e00; 
            transform: scale(1.02); 
        }

        /* ============================================
           STATS
           ============================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            padding: 25px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: var(--transition);
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }
        .stat-card .number {
            font-size: 32px;
            font-weight: 800;
        }
        .stat-card .number.azul { color: #0056b3; }
        .stat-card .number.verde { color: #28a745; }
        .stat-card .number.naranja { color: #ff6b00; }
        .stat-card .label {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 5px;
        }

        /* ============================================
           SECTION
           ============================================ */
        .section-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 25px;
            color: var(--primary);
        }

        /* ============================================
           CATEGORÍAS
           ============================================ */
        .categorias-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 15px;
            margin-bottom: 50px;
        }
        .categoria-item {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            padding: 25px 15px;
            border-radius: 16px;
            text-align: center;
            text-decoration: none;
            color: var(--text);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: var(--transition);
            display: block;
        }
        .categoria-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        .categoria-item .icon { 
            font-size: 36px; 
            display: block; 
            margin-bottom: 10px; 
        }
        .categoria-item .name { 
            font-weight: 600; 
            font-size: 14px; 
        }

        /* ============================================
           PROFESIONALES DESTACADOS
           ============================================ */
        .destacados-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }
        .profesional-card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: var(--transition);
            text-align: center;
        }
        .profesional-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        .profesional-card .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 700;
            margin: 0 auto 15px;
            overflow: hidden;
        }
        .profesional-card .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profesional-card h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }
        .profesional-card .profesion {
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 6px;
        }
        .profesional-card .ubicacion {
            color: var(--text-light);
            font-size: 13px;
            margin-bottom: 10px;
        }
        .profesional-card .rating {
            color: var(--accent);
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 16px;
        }
        .profesional-card .btn {
            display: inline-block;
            padding: 10px 28px;
            background: var(--secondary);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.25);
        }
        .profesional-card .btn:hover {
            background: var(--secondary-dark);
            transform: scale(1.03);
        }

        /* ============================================
           CÓMO FUNCIONA
           ============================================ */
        .pasos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }
        .paso-item {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            padding: 30px 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: var(--transition);
            position: relative;
        }
        .paso-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }
        .paso-item .numero {
            font-size: 40px;
            font-weight: 900;
            color: var(--secondary);
            opacity: 0.15;
            position: absolute;
            top: 12px;
            right: 20px;
        }
        .paso-item .icon-paso { 
            font-size: 36px; 
            margin-bottom: 12px; 
            display: block; 
        }
        .paso-item h4 { 
            font-size: 18px; 
            font-weight: 700; 
            color: var(--primary); 
            margin-bottom: 6px; 
        }
        .paso-item p { 
            color: var(--text-secondary); 
            font-size: 14px; 
        }

        /* ============================================
           FOOTER
           ============================================ */
        .footer {
            background: var(--primary);
            color: rgba(255,255,255,0.7);
            padding: 48px 24px 24px;
            border-radius: var(--radius) var(--radius) 0 0;
            margin-top: 40px;
        }
        .footer-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 40px;
        }
        .footer h4 { color: white; font-weight: 700; margin-bottom: 16px; font-size: 16px; }
        .footer a {
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            display: block;
            margin: 6px 0;
            transition: var(--transition);
            font-size: 14px;
        }
        .footer a:hover { color: white; }
        .footer .brand {
            font-size: 22px;
            font-weight: 900;
            color: white;
            margin-bottom: 8px;
        }
        .footer .brand span { color: var(--secondary); }
        .footer-bottom {
            text-align: center;
            padding-top: 24px;
            margin-top: 32px;
            border-top: 1px solid rgba(255,255,255,0.06);
            font-size: 14px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 992px) {
            .container { padding: 20px; }
            .footer-inner { grid-template-columns: 1fr 1fr; }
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

            .hero { padding: 40px 20px; }
            .hero h1 { font-size: 28px; }
            .hero .search-box { flex-direction: column; }
            .hero .search-box button { width: 100%; justify-content: center; }

            .categorias-grid { grid-template-columns: repeat(3, 1fr); }
            .destacados-grid { grid-template-columns: 1fr; }
            .pasos-grid { grid-template-columns: 1fr; }
            .footer-inner { grid-template-columns: 1fr; text-align: center; }
            .container { padding: 16px; }
        }

        @media (max-width: 480px) {
            .categorias-grid { grid-template-columns: repeat(2, 1fr); }
            .hero h1 { font-size: 24px; }
            .stats-grid { grid-template-columns: 1fr; }
            .container { padding: 12px; }
        }
    </style>
</head>
<body>

<!-- ========================================== -->
<!-- FONDO DE PARTÍCULAS                        -->
<!-- ========================================== -->
<?php require_once "includes/particles.php"; ?>

<!-- ========================================== -->
<!-- TOAST NOTIFICATIONS                         -->
<!-- ========================================== -->
<?php require_once "includes/toast.php"; ?>

<!-- ========================================== -->
<!-- MODAL DE CONFIRMACIÓN                       -->
<!-- ========================================== -->
<?php require_once "includes/modal_confirm.php"; ?>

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
            <?php if (isset($_SESSION["usuario_id"])): ?>
                <?php if ($_SESSION["rol"] == "cliente"): ?>
                    <a href="/se-le-tiene/buscar.php"><i class="fas fa-search"></i> Buscar</a>
                    <a href="/se-le-tiene/client/mis_solicitudes.php"><i class="fas fa-list"></i> Mis solicitudes</a>
                    <a href="/se-le-tiene/client/panel.php"><i class="fas fa-user"></i> Panel</a>
                <?php elseif ($_SESSION["rol"] == "profesional"): ?>
                    <a href="/se-le-tiene/professional/panel.php"><i class="fas fa-chart-pie"></i> Panel</a>
                    <a href="/se-le-tiene/professional/mis_solicitudes.php"><i class="fas fa-inbox"></i> Solicitudes</a>
                    <a href="/se-le-tiene/perfil.php?id=<?= $_SESSION['usuario_id'] ?? 0 ?>"><i class="fas fa-user"></i> Perfil</a>
                <?php elseif ($_SESSION["rol"] == "admin"): ?>
                    <a href="/se-le-tiene/admin/panel.php"><i class="fas fa-crown"></i> Admin</a>
                <?php endif; ?>
                <div class="user-badge">
                    <span class="avatar-mini">
                        <?= strtoupper(substr($_SESSION["nombre"] ?? "U", 0, 1)) ?>
                    </span>
                    <?= htmlspecialchars($_SESSION["nombre"] ?? "Usuario") ?>
                </div>
                <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
            <?php else: ?>
                <a href="/se-le-tiene/buscar.php"><i class="fas fa-search"></i> Buscar</a>
                <a href="/se-le-tiene/login.php" class="btn-primary"><i class="fas fa-sign-in-alt"></i> Iniciar sesión</a>
                <a href="/se-le-tiene/registro.php"><i class="fas fa-user-plus"></i> Registrarse</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<!-- ==========================================
     CONTENIDO
     ========================================== -->
<div class="container">

    <!-- HERO -->
    <section class="hero">
        <div style="position: relative; z-index: 2;">
            <h1>Encuentra al <span class="highlight">profesional</span> que necesitas</h1>
            <p>Miles de profesionales de confianza en todo el país, listos para ayudarte.</p>
            <form action="buscar.php" method="GET" class="search-box">
                <input type="text" name="buscar" placeholder="¿Qué servicio necesitas? (ej: electricista, plomero...)" required>
                <button type="submit"><i class="fas fa-arrow-right"></i> Buscar</button>
            </form>
        </div>
    </section>

    <!-- ESTADÍSTICAS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="number azul"><?= number_format($stats['total_profesionales'] ?? 0) ?></div>
            <div class="label">👨‍🔧 Profesionales</div>
        </div>
        <div class="stat-card">
            <div class="number verde"><?= number_format($stats['total_clientes'] ?? 0) ?></div>
            <div class="label">👤 Clientes</div>
        </div>
        <div class="stat-card">
            <div class="number naranja"><?= number_format($stats['total_solicitudes'] ?? 0) ?></div>
            <div class="label">📋 Solicitudes</div>
        </div>
    </div>

    <!-- CATEGORÍAS -->
    <h2 class="section-title">📂 Categorías de servicios</h2>
    <div class="categorias-grid">
        <?php foreach ($categorias as $cat): ?>
            <a href="buscar.php?categoria=<?= urlencode($cat['nombre']) ?>" class="categoria-item">
                <span class="icon"><?= htmlspecialchars($cat['icono'] ?? '🔧') ?></span>
                <span class="name"><?= htmlspecialchars($cat['nombre']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- PROFESIONALES DESTACADOS -->
    <?php if (count($destacados) > 0): ?>
        <h2 class="section-title">⭐ Profesionales destacados</h2>
        <div class="destacados-grid">
            <?php foreach ($destacados as $prof): ?>
                <div class="profesional-card">
                    <div class="avatar">
                        <?php if (!empty($prof['foto']) && file_exists($prof['foto'])): ?>
                            <img src="<?= htmlspecialchars($prof['foto']) ?>" alt="Foto">
                        <?php else: ?>
                            <?= strtoupper(substr($prof['nombre'], 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <h3><?= htmlspecialchars($prof['nombre'] . ' ' . $prof['apellido']) ?></h3>
                    <div class="profesion"><?= htmlspecialchars($prof['profesion']) ?></div>
                    <div class="ubicacion"><i class="fas fa-map-pin"></i> <?= htmlspecialchars($prof['ciudad'] ?? 'No especificada') ?></div>
                    <div class="rating"><i class="fas fa-star"></i> <?= number_format((float)$prof['calificacion'], 1) ?></div>
                    <a href="perfil.php?id=<?= (int)$prof['id'] ?>" class="btn">Ver perfil <i class="fas fa-arrow-right"></i></a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- CÓMO FUNCIONA -->
    <h2 class="section-title">🚀 ¿Cómo funciona?</h2>
    <div class="pasos-grid">
        <div class="paso-item">
            <span class="numero">1</span>
            <span class="icon-paso">📝</span>
            <h4>Regístrate</h4>
            <p>Crea tu cuenta gratis como cliente o profesional</p>
        </div>
        <div class="paso-item">
            <span class="numero">2</span>
            <span class="icon-paso">🔍</span>
            <h4>Busca</h4>
            <p>Encuentra al profesional perfecto para tu necesidad</p>
        </div>
        <div class="paso-item">
            <span class="numero">3</span>
            <span class="icon-paso">🤝</span>
            <h4>Contrata</h4>
            <p>Solicita el servicio y coordina con el profesional</p>
        </div>
        <div class="paso-item">
            <span class="numero">4</span>
            <span class="icon-paso">⭐</span>
            <h4>Califica</h4>
            <p>Comparte tu experiencia para ayudar a la comunidad</p>
        </div>
    </div>

</div>

<!-- ==========================================
     FOOTER
     ========================================== -->
<footer class="footer">
    <div class="footer-inner">
        <div>
            <div class="brand">Se<span>Le</span>Tiene</div>
            <p style="margin-top:8px; font-size:14px; max-width:280px;">Conectamos clientes con profesionales de confianza en toda Colombia.</p>
        </div>
        <div>
            <h4>Plataforma</h4>
            <a href="/se-le-tiene/buscar.php">🔍 Buscar profesionales</a>
            <a href="/se-le-tiene/registro.php">📝 Registrarse</a>
            <a href="/se-le-tiene/login.php">🔐 Iniciar sesión</a>
        </div>
        <div>
            <h4>Ayuda</h4>
            <a href="#">📖 Cómo funciona</a>
            <a href="#">❓ Preguntas frecuentes</a>
            <a href="#">📞 Contacto</a>
        </div>
        <div>
            <h4>Contacto</h4>
            <p style="font-size:14px;"><i class="fas fa-envelope"></i> info@seletiene.com</p>
            <p style="font-size:14px;"><i class="fas fa-phone"></i> +57 300 000 0000</p>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?= date("Y") ?> Se Le Tiene. Todos los derechos reservados. Hecho en Colombia 🇨🇴
    </div>
</footer>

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