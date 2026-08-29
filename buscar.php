<?php
session_start();

// =============================================
// BLOQUEAR ACCESO A PROFESIONALES Y ADMINS
// =============================================
if (isset($_SESSION["usuario_id"])) {
    if ($_SESSION["rol"] == "profesional" || $_SESSION["rol"] == "admin") {
        header("Location: index.php");
        exit();
    }
}
// =============================================

require_once "config/conexion.php";

$busqueda = "";
$categoria = "";
$professionals = [];
$resultados = false;

// Si se envía solo categoría (desde el index)
if (isset($_GET["categoria"]) && !empty($_GET["categoria"]) && empty($_GET["buscar"])) {
    $categoria = $_GET["categoria"];
    $busqueda = $categoria;
    $resultados = true;
    
    $sql = "SELECT 
                p.*, 
                u.nombre, 
                u.apellido, 
                u.ciudad, 
                u.departamento,
                p.foto
            FROM profesionales p
            INNER JOIN usuarios u ON p.usuario_id = u.id
            WHERE p.profesion LIKE ?
            ORDER BY p.calificacion DESC";
    
    $stmt = $conn->prepare($sql);
    $like = "%" . $categoria . "%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $professionals[] = $row;
    }
    $stmt->close();
}

// Búsqueda normal con texto
if (isset($_GET["buscar"]) && !empty($_GET["buscar"])) {
    $busqueda = $_GET["buscar"];
    $resultados = true;
    $categoria = isset($_GET["categoria"]) ? $_GET["categoria"] : "";
    
    if (!empty($categoria)) {
        $sql = "SELECT 
                    p.*, 
                    u.nombre, 
                    u.apellido, 
                    u.ciudad, 
                    u.departamento,
                    p.foto
                FROM profesionales p
                INNER JOIN usuarios u ON p.usuario_id = u.id
                WHERE (p.profesion LIKE ? 
                OR u.nombre LIKE ? 
                OR u.apellido LIKE ?)
                AND p.profesion LIKE ?
                ORDER BY p.calificacion DESC";
        
        $stmt = $conn->prepare($sql);
        $like = "%" . $busqueda . "%";
        $like_categoria = "%" . $categoria . "%";
        $stmt->bind_param("ssss", $like, $like, $like, $like_categoria);
    } else {
        $sql = "SELECT 
                    p.*, 
                    u.nombre, 
                    u.apellido, 
                    u.ciudad, 
                    u.departamento,
                    p.foto
                FROM profesionales p
                INNER JOIN usuarios u ON p.usuario_id = u.id
                WHERE p.profesion LIKE ? 
                OR u.nombre LIKE ? 
                OR u.apellido LIKE ?
                ORDER BY p.calificacion DESC";
        
        $stmt = $conn->prepare($sql);
        $like = "%" . $busqueda . "%";
        $stmt->bind_param("sss", $like, $like, $like);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $professionals[] = $row;
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar profesionales - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/se-le-tiene/css/responsive.css">
    <?php require_once "includes/particles.php"; ?>
    <?php require_once "includes/toast.php"; ?>
    <?php require_once "includes/modal_confirm.php"; ?>
    <style>
        :root {
            --primary: #0f172a;
            --secondary: #3b82f6;
            --secondary-dark: #2563eb;
            --accent: #f59e0b;
            --success: #10b981;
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

        .search-section {
            margin: 28px 0 32px;
        }
        .search-box {
            display: flex;
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: 60px;
            padding: 6px;
            box-shadow: var(--shadow);
            max-width: 700px;
            margin: 0 auto;
        }
        .search-box input {
            flex: 1;
            padding: 16px 24px;
            border: none;
            background: transparent;
            font-size: 16px;
            font-family: 'Inter', sans-serif;
            color: var(--text);
        }
        .search-box input::placeholder { color: var(--text-light); }
        .search-box input:focus { outline: none; }
        .search-box button {
            padding: 14px 32px;
            background: var(--secondary);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .search-box button:hover {
            background: var(--secondary-dark);
            transform: scale(1.02);
        }

        .result-count {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 16px;
            text-align: center;
        }
        .result-count strong { color: var(--primary); }

        .categoria-indicador {
            margin-bottom: 16px;
            padding: 12px 20px;
            background: rgba(59, 130, 246, 0.08);
            border-radius: 12px;
            border-left: 4px solid var(--secondary);
        }
        .categoria-indicador .label {
            font-weight: 600;
            color: var(--secondary);
        }
        .categoria-indicador .value {
            font-weight: 700;
            color: var(--primary);
        }

        .profesional-card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: var(--radius-sm);
            padding: 24px 28px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            display: flex;
            gap: 24px;
            align-items: center;
            flex-wrap: wrap;
        }
        .profesional-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }
        .profesional-card .avatar {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            flex-shrink: 0;
            overflow: hidden;
        }
        .profesional-card .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profesional-card .info {
            flex: 1;
            min-width: 180px;
        }
        .profesional-card .info h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 2px;
        }
        .profesional-card .info .profesion {
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
        }
        .profesional-card .info .ubicacion {
            color: var(--text-light);
            font-size: 13px;
            margin: 4px 0 6px;
        }
        .profesional-card .info .rating {
            color: var(--accent);
            font-weight: 600;
            font-size: 14px;
        }
        .profesional-card .info .precio {
            color: var(--success);
            font-weight: 700;
            font-size: 15px;
            margin-top: 4px;
        }
        .profesional-card .info .descripcion {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 6px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .profesional-card .btn {
            padding: 10px 28px;
            background: var(--secondary);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.25);
        }
        .profesional-card .btn:hover {
            background: var(--secondary-dark);
            transform: scale(1.03);
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
        }
        .no-results .icon { font-size: 48px; margin-bottom: 16px; display: block; }
        .no-results h3 { font-size: 20px; color: var(--primary); }
        .no-results p { color: var(--text-secondary); margin-top: 8px; }
        .no-results .btn {
            display: inline-block;
            margin-top: 16px;
            padding: 12px 32px;
            background: var(--secondary);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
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
        .btn-volver:hover {
            color: var(--secondary-dark);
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

            .search-box { flex-direction: column; background: transparent; box-shadow: none; gap: 12px; }
            .search-box input { border-radius: 50px; background: rgba(255,255,255,0.85); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.20); box-shadow: var(--shadow); }
            .search-box button { width: 100%; justify-content: center; }

            .profesional-card {
                flex-direction: column;
                text-align: center;
                padding: 20px;
            }
            .profesional-card .btn { width: 100%; justify-content: center; }
            .container { padding: 16px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 12px; }
        }
    </style>
</head>
<body>

<!-- ========================================== -->
<!-- FONDO DE ONDAS                             -->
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
            <?php if (isset($_SESSION["usuario_id"]) && $_SESSION["rol"] == "cliente"): ?>
                <a href="/se-le-tiene/client/mis_solicitudes.php"><i class="fas fa-list"></i> Mis solicitudes</a>
                <a href="/se-le-tiene/client/panel.php"><i class="fas fa-user"></i> Panel</a>
                <div class="user-badge">
                    <span class="avatar-mini"><?= strtoupper(substr($_SESSION["nombre"] ?? "U", 0, 1)) ?></span>
                    <?= htmlspecialchars($_SESSION["nombre"] ?? "Usuario") ?>
                </div>
                <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
            <?php elseif (isset($_SESSION["usuario_id"])): ?>
                <a href="/se-le-tiene/index.php"><i class="fas fa-home"></i> Inicio</a>
                <div class="user-badge">
                    <span class="avatar-mini"><?= strtoupper(substr($_SESSION["nombre"] ?? "U", 0, 1)) ?></span>
                    <?= htmlspecialchars($_SESSION["nombre"] ?? "Usuario") ?>
                </div>
                <a href="/se-le-tiene/cerrar_session.php" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
            <?php else: ?>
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

    <!-- ========================================== -->
    <!-- BOTÓN VOLVER AL INICIO                      -->
    <!-- ========================================== -->
    <a href="index.php" class="btn-volver">
        <i class="fas fa-arrow-left"></i> Volver al inicio
    </a>

    <!-- ========================================== -->
    <!-- SEARCH                                      -->
    <!-- ========================================== -->
    <div class="search-section">
        <form method="GET" action="buscar.php" class="search-box">
            <input type="text" name="buscar" placeholder="¿Qué profesional necesitas?" value="<?= htmlspecialchars($busqueda) ?>" required>
            <button type="submit"><i class="fas fa-search"></i> Buscar</button>
        </form>
    </div>

    <!-- ========================================== -->
    <!-- INDICADOR DE CATEGORÍA                      -->
    <!-- ========================================== -->
    <?php if (!empty($categoria)): ?>
        <div class="categoria-indicador">
            <span class="label">📂 Categoría:</span>
            <span class="value"><?= htmlspecialchars($categoria) ?></span>
        </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- RESULTADOS                                  -->
    <!-- ========================================== -->
    <?php if ($resultados && count($professionals) > 0): ?>
        <p class="result-count">
            <strong><?= count($professionals) ?></strong> profesionales encontrados
        </p>

        <?php foreach ($professionals as $professional): ?>
            <div class="profesional-card">
                <div class="avatar">
                    <?php if (!empty($professional["foto"]) && file_exists($professional["foto"])): ?>
                        <img src="<?= htmlspecialchars($professional["foto"]) ?>" alt="Foto">
                    <?php else: ?>
                        <?= strtoupper(substr($professional["nombre"], 0, 1)) ?>
                    <?php endif; ?>
                </div>

                <div class="info">
                    <h3><?= htmlspecialchars($professional["nombre"] . " " . $professional["apellido"]) ?></h3>
                    <div class="profesion"><?= htmlspecialchars($professional["profesion"]) ?></div>
                    <div class="ubicacion">
                        <i class="fas fa-map-pin"></i> <?= htmlspecialchars($professional["ciudad"] ?? "No especificada") ?>
                        <?php if (!empty($professional["departamento"])): ?>
                            , <?= htmlspecialchars($professional["departamento"]) ?>
                        <?php endif; ?>
                    </div>
                    <div class="rating">
                        <i class="fas fa-star"></i> <?= number_format((float)$professional["calificacion"], 1) ?>
                        · <?= (int)$professional["trabajos_realizados"] ?> trabajos
                    </div>
                    <?php if (!empty($professional["precio_desde"]) && $professional["precio_desde"] > 0): ?>
                        <div class="precio">💰 Desde $<?= number_format((float)$professional["precio_desde"], 0) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($professional["descripcion"])): ?>
                        <div class="descripcion"><?= htmlspecialchars($professional["descripcion"]) ?></div>
                    <?php endif; ?>
                </div>

                <a href="perfil.php?id=<?= (int)$professional["id"] ?>" class="btn">
                    Ver perfil <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        <?php endforeach; ?>

    <?php elseif ($resultados): ?>
        <div class="no-results">
            <span class="icon">😕</span>
            <h3>No encontramos profesionales</h3>
            <p>Intenta con otros términos como: electricista, plomero, carpintero, etc.</p>
            <a href="buscar.php" class="btn"><i class="fas fa-arrow-left"></i> Nueva búsqueda</a>
        </div>
    <?php else: ?>
        <div class="no-results">
            <span class="icon">🔍</span>
            <h3>Busca profesionales</h3>
            <p>Escribe una profesión u oficio para encontrar al profesional que necesitas.</p>
        </div>
    <?php endif; ?>

</div>

<!-- ========================================== -->
<!-- FOOTER                                      -->
<!-- ========================================== -->
<footer style="background:#0f172a; color:rgba(255,255,255,0.6); padding:30px 20px 20px; margin-top:40px; border-radius:20px 20px 0 0;">
    <div style="max-width:900px; margin:0 auto; text-align:center; font-size:14px;">
        <p>&copy; <?= date("Y") ?> Se Le Tiene - Todos los derechos reservados</p>
        <p style="font-size:12px; opacity:0.5; margin-top:4px;">Hecho en Colombia 🇨🇴</p>
    </div>
</footer>

<!-- ========================================== -->
<!-- JAVASCRIPT                                  -->
<!-- ========================================== -->
<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html>