<?php
// api/perfil.php
require_once __DIR__ . '/../config/conexion.php';
session_start();

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$profesional = null;

if ($id > 0) {
    $sql = "SELECT 
                p.*, 
                u.nombre, 
                u.apellido, 
                u.email,
                u.telefono,
                u.ciudad, 
                u.departamento,
                p.foto,
                u.fecha_registro
            FROM profesionales p
            INNER JOIN usuarios u ON p.usuario_id = u.id
            WHERE p.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $profesional = $result->fetch_assoc();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil profesional - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/css/responsive.css">
    <?php require_once __DIR__ . '/../includes/particles.php'; ?>
    <?php require_once __DIR__ . '/../includes/toast.php'; ?>
    <?php require_once __DIR__ . '/../includes/modal_confirm.php'; ?>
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
        }
        .container { max-width: 900px; margin: 0 auto; padding: 24px; position: relative; z-index: 1; }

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
           PROFILE
           ============================================ */
        .profile-card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-top: 28px;
        }

        .profile-cover {
            height: 140px;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            position: relative;
        }

        .profile-body {
            padding: 0 32px 32px;
            margin-top: -50px;
            position: relative;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 4px solid var(--card);
            background: var(--card);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: 700;
            color: white;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-name {
            margin-top: 16px;
        }
        .profile-name h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .profile-name .profesion {
            font-size: 18px;
            color: var(--text-secondary);
            font-weight: 500;
            margin-top: 4px;
        }
        .profile-name .verificado {
            background: var(--success);
            color: white;
            font-size: 13px;
            font-weight: 600;
            padding: 4px 14px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .profile-stats {
            display: flex;
            gap: 32px;
            margin: 20px 0 24px;
            flex-wrap: wrap;
        }
        .profile-stats .stat {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .profile-stats .stat .icon {
            font-size: 20px;
            color: var(--text-light);
        }
        .profile-stats .stat .value {
            font-weight: 600;
            color: var(--text);
        }
        .profile-stats .stat .label {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .profile-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin: 20px 0 24px;
            background: rgba(255,255,255,0.6);
            padding: 20px 24px;
            border-radius: var(--radius-sm);
            border: 1px solid #e2e8f0;
        }
        .profile-details .item .label {
            font-size: 13px;
            color: var(--text-secondary);
            font-weight: 500;
        }
        .profile-details .item .value {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
            margin-top: 2px;
        }

        .profile-description {
            background: rgba(255,255,255,0.6);
            padding: 20px 24px;
            border-radius: var(--radius-sm);
            margin: 16px 0 24px;
            border: 1px solid #e2e8f0;
        }
        .profile-description h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--primary);
        }
        .profile-description p {
            color: var(--text-secondary);
            line-height: 1.8;
            font-size: 15px;
        }

        .profile-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .profile-actions .btn {
            padding: 12px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-success {
            background: var(--success);
            color: white;
        }
        .btn-success:hover {
            background: #059669;
            transform: scale(1.02);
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

        .not-found {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            margin-top: 28px;
        }
        .not-found .icon { font-size: 48px; margin-bottom: 16px; display: block; }
        .not-found h2 { font-size: 24px; color: var(--primary); }
        .not-found p { color: var(--text-secondary); margin-top: 8px; }
        .not-found .btn {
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
        .btn-volver:hover { color: var(--secondary-dark); }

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

            .profile-body { padding: 0 20px 24px; }
            .profile-avatar { width: 80px; height: 80px; font-size: 32px; }
            .profile-name h1 { font-size: 22px; }
            .profile-details { grid-template-columns: 1fr; }
            .profile-stats { gap: 16px; }
            .profile-actions .btn { width: 100%; justify-content: center; }
            .container { padding: 16px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 12px; }
            .profile-body { padding: 0 16px 20px; }
        }
    </style>
</head>
<body>

<!-- ========================================== -->
<!-- FONDO DE PARTÍCULAS                        -->
<!-- ========================================== -->
<?php require_once __DIR__ . '/../includes/particles.php'; ?>

<!-- ========================================== -->
<!-- TOAST NOTIFICACIONES                         -->
<!-- ========================================== -->
<?php require_once __DIR__ . '/../includes/toast.php'; ?>

<!-- ========================================== -->
<!-- MODAL DE CONFIRMACIÓN                       -->
<!-- ========================================== -->
<?php require_once __DIR__ . '/../includes/modal_confirm.php'; ?>

<!-- ==========================================
     HEADER
     ========================================== -->
<header class="header">
    <div class="header-inner">
        <a href="/" class="logo">
            Se<span>Le</span>Tiene<span class="dot"></span>
        </a>

        <button class="mobile-toggle" id="mobileToggle" aria-label="Menú">
            <i class="fas fa-bars"></i>
        </button>

        <nav class="nav-links" id="navLinks">
            <?php if (isset($_SESSION["usuario_id"])): ?>
                <?php if ($_SESSION["rol"] == "cliente"): ?>
                    <a href="/buscar"><i class="fas fa-search"></i> Buscar</a>
                    <a href="/client/mis_solicitudes"><i class="fas fa-list"></i> Mis solicitudes</a>
                    <a href="/client/panel"><i class="fas fa-user"></i> Panel</a>
                <?php elseif ($_SESSION["rol"] == "profesional"): ?>
                    <a href="/professional/panel"><i class="fas fa-chart-pie"></i> Panel</a>
                    <a href="/professional/mis_solicitudes"><i class="fas fa-inbox"></i> Solicitudes</a>
                <?php endif; ?>
                <div class="user-badge">
                    <span class="avatar-mini"><?= strtoupper(substr($_SESSION["nombre"] ?? "U", 0, 1)) ?></span>
                    <?= htmlspecialchars($_SESSION["nombre"] ?? "Usuario") ?>
                </div>
                <a href="/cerrar_session" class="btn-primary"><i class="fas fa-sign-out-alt"></i> Salir</a>
            <?php else: ?>
                <a href="/login" class="btn-primary"><i class="fas fa-sign-in-alt"></i> Iniciar sesión</a>
                <a href="/registro"><i class="fas fa-user-plus"></i> Registrarse</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<!-- ==========================================
     CONTENIDO
     ========================================== -->
<div class="container">

    <a href="/buscar" class="btn-volver">
        <i class="fas fa-arrow-left"></i> Volver a buscar
    </a>

    <?php if ($profesional): ?>

        <div class="profile-card">

            <!-- COVER -->
            <div class="profile-cover"></div>

            <!-- BODY -->
            <div class="profile-body">

                <!-- AVATAR -->
                <div class="profile-avatar">
                    <?php if (!empty($profesional["foto"]) && file_exists($profesional["foto"])): ?>
                        <img src="<?= htmlspecialchars($profesional["foto"]) ?>" alt="Foto">
                    <?php else: ?>
                        <?= strtoupper(substr($profesional["nombre"], 0, 1)) ?>
                    <?php endif; ?>
                </div>

                <!-- NAME -->
                <div class="profile-name">
                    <h1>
                        <?= htmlspecialchars($profesional["nombre"] . " " . $profesional["apellido"]) ?>
                        <?php if ($profesional["verificado"]): ?>
                            <span class="verificado"><i class="fas fa-check-circle"></i> Verificado</span>
                        <?php endif; ?>
                    </h1>
                    <div class="profesion"><?= htmlspecialchars($profesional["profesion"]) ?></div>
                </div>

                <!-- STATS -->
                <div class="profile-stats">
                    <div class="stat">
                        <span class="icon"><i class="fas fa-star"></i></span>
                        <span class="value"><?= number_format((float)$profesional["calificacion"], 1) ?></span>
                        <span class="label">Calificación</span>
                    </div>
                    <div class="stat">
                        <span class="icon"><i class="fas fa-briefcase"></i></span>
                        <span class="value"><?= (int)$profesional["trabajos_realizados"] ?></span>
                        <span class="label">Trabajos realizados</span>
                    </div>
                    <?php if (!empty($profesional["experiencia"]) && $profesional["experiencia"] > 0): ?>
                        <div class="stat">
                            <span class="icon"><i class="fas fa-calendar-alt"></i></span>
                            <span class="value"><?= (int)$profesional["experiencia"] ?></span>
                            <span class="label">Años de experiencia</span>
                        </div>
                    <?php endif; ?>
                    <div class="stat">
                        <span class="icon"><i class="fas fa-calendar-plus"></i></span>
                        <span class="value"><?= date("d/m/Y", strtotime($profesional["fecha_registro"])) ?></span>
                        <span class="label">Miembro desde</span>
                    </div>
                </div>

                <!-- DETAILS -->
                <div class="profile-details">
                    <div class="item">
                        <div class="label"><i class="fas fa-map-pin"></i> Ubicación</div>
                        <div class="value">
                            <?= htmlspecialchars($profesional["ciudad"] ?? "No especificada") ?>
                            <?php if (!empty($profesional["departamento"])): ?>
                                , <?= htmlspecialchars($profesional["departamento"]) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="item">
                        <div class="label"><i class="fas fa-phone"></i> Teléfono</div>
                        <div class="value"><?= htmlspecialchars($profesional["telefono"] ?? "No disponible") ?></div>
                    </div>
                    <div class="item">
                        <div class="label"><i class="fas fa-envelope"></i> Email</div>
                        <div class="value"><?= htmlspecialchars($profesional["email"]) ?></div>
                    </div>
                    <?php if (!empty($profesional["precio_desde"]) && $profesional["precio_desde"] > 0): ?>
                        <div class="item">
                            <div class="label"><i class="fas fa-tag"></i> Precio desde</div>
                            <div class="value" style="color:var(--success);">$<?= number_format((float)$profesional["precio_desde"], 0) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($profesional["disponibilidad"])): ?>
                        <div class="item">
                            <div class="label"><i class="fas fa-clock"></i> Disponibilidad</div>
                            <div class="value"><?= htmlspecialchars($profesional["disponibilidad"]) ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- DESCRIPTION -->
                <?php if (!empty($profesional["descripcion"])): ?>
                    <div class="profile-description">
                        <h3><i class="fas fa-quote-left" style="color:var(--secondary);"></i> Sobre mí</h3>
                        <p><?= nl2br(htmlspecialchars($profesional["descripcion"])) ?></p>
                    </div>
                <?php endif; ?>

                <!-- ACTIONS -->
                <div class="profile-actions">
                    <?php if (isset($_SESSION["usuario_id"]) && $_SESSION["rol"] == "cliente"): ?>
                        <a href="/solicitar_servicio?id=<?= (int)$profesional['id'] ?>" class="btn btn-success">
                            <i class="fas fa-paper-plane"></i> Solicitar servicio
                        </a>
                        <a href="#" class="btn btn-outline-custom">
                            <i class="fas fa-comment"></i> Contactar
                        </a>
                    <?php elseif (!isset($_SESSION["usuario_id"])): ?>
                        <a href="/login" class="btn btn-primary-custom">
                            <i class="fas fa-sign-in-alt"></i> Iniciar sesión para solicitar
                        </a>
                        <a href="/registro" class="btn btn-outline-custom">
                            <i class="fas fa-user-plus"></i> Registrarse
                        </a>
                    <?php endif; ?>

                    <?php if (isset($_SESSION["usuario_id"]) && $_SESSION["usuario_id"] == $profesional["usuario_id"]): ?>
                        <a href="/professional/editar_perfil" class="btn btn-primary-custom">
                            <i class="fas fa-user-edit"></i> Editar perfil
                        </a>
                    <?php endif; ?>

                    <a href="/buscar" class="btn btn-outline-custom">
                        <i class="fas fa-arrow-left"></i> Volver a buscar
                    </a>
                </div>

            </div>
        </div>

    <?php else: ?>

        <div class="not-found">
            <span class="icon">😕</span>
            <h2>Profesional no encontrado</h2>
            <p>El profesional que estás buscando no existe o ha sido eliminado.</p>
            <a href="/buscar" class="btn"><i class="fas fa-search"></i> Buscar profesionales</a>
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