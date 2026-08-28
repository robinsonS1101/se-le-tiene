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

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}
// =============================================

require_once "config/conexion.php";
require_once "includes/toast_functions.php";

$profesional_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($profesional_id <= 0) {
    die("ID de profesional no válido.");
}

// Obtener datos del profesional
$sql = "SELECT 
            p.*, 
            u.nombre, 
            u.apellido, 
            u.email,
            u.telefono,
            u.ciudad,
            u.departamento
        FROM profesionales p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $profesional_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Profesional no encontrado.");
}

$profesional = $result->fetch_assoc();
$stmt->close();

// Obtener datos del cliente
$cliente_id = $_SESSION["usuario_id"];
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result->fetch_assoc();
$stmt->close();

$error = "";
$exito = "";

// Procesar el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titulo = trim($_POST["titulo"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $ciudad = trim($_POST["ciudad"] ?? $cliente["ciudad"]);
    $direccion = trim($_POST["direccion"] ?? "");
    $fecha_preferida = trim($_POST["fecha_preferida"] ?? "");
    $presupuesto = (float)($_POST["presupuesto"] ?? 0);
    $acepta_exencion = isset($_POST["acepta_exencion"]) ? 1 : 0;
    
    if (empty($titulo) || empty($descripcion)) {
        $error = "El título y la descripción son obligatorios.";
    } elseif (!$acepta_exencion) {
        $error = "Debes aceptar la exención de responsabilidad para continuar.";
    } else {
        $ip_usuario = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        $sql = "INSERT INTO solicitudes (
                    cliente_id, 
                    profesional_id, 
                    titulo, 
                    descripcion, 
                    ciudad, 
                    direccion, 
                    fecha_preferida,
                    presupuesto,
                    acepta_exencion,
                    fecha_aceptacion_exencion,
                    ip_aceptacion_exencion,
                    estado
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'pendiente')";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "iisssssdis",
            $cliente_id,
            $profesional_id,
            $titulo,
            $descripcion,
            $ciudad,
            $direccion,
            $fecha_preferida,
            $presupuesto,
            $acepta_exencion,
            $ip_usuario
        );
        
        if ($stmt->execute()) {
            agregar_toast('✅ ¡Solicitud enviada con éxito! El profesional recibirá tu solicitud.', 'success', 4000);
            header("Location: client/mis_solicitudes.php");
            exit();
        } else {
            $error = "Error al enviar la solicitud: " . $conn->error;
        }
        $stmt->close();
    }
}

$precio_base = $profesional["precio_desde"] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar servicio - Se Le Tiene</title>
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
        .container { max-width: 700px; margin: 0 auto; padding: 24px; position: relative; z-index: 1; }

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

        .form-card {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: var(--radius);
            padding: 32px 36px;
            box-shadow: var(--shadow);
        }
        .form-card h1 {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
        }
        .form-card .subtitle {
            color: var(--text-secondary);
            font-size: 15px;
            margin: 4px 0 24px;
        }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
            margin-bottom: 5px;
        }
        .form-group .input-wrapper {
            position: relative;
        }
        .form-group .input-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 15px;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 14px 12px 44px;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            background: rgba(255,255,255,0.6);
            color: var(--text);
        }
        .form-group textarea {
            padding-left: 14px;
            resize: vertical;
            min-height: 120px;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }
        .form-group input::placeholder, .form-group textarea::placeholder {
            color: var(--text-light);
        }

        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .precio-sugerido {
            background: #eff6ff;
            padding: 14px 20px;
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--secondary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .precio-sugerido strong { color: var(--secondary); }
        .precio-sugerido .monto {
            font-weight: 700;
            font-size: 18px;
            color: var(--text);
        }

        .exencion-box {
            background: #fef3c7;
            padding: 16px 20px;
            border-radius: var(--radius-sm);
            border-left: 4px solid #f59e0b;
            margin-bottom: 20px;
        }
        .exencion-box .icono { font-size: 24px; margin-right: 12px; }
        .exencion-box p {
            color: #78350f;
            font-size: 13px;
            margin: 0;
            line-height: 1.5;
        }
        .exencion-box p strong { color: #92400e; }

        .terminos-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13px;
            color: var(--text-secondary);
            cursor: pointer;
            text-align: left;
            padding: 12px 16px;
            background: #f8fafc;
            border-radius: var(--radius-sm);
            border: 1px solid #e2e8f0;
            transition: var(--transition);
        }
        .terminos-checkbox:hover {
            border-color: var(--secondary);
            background: #f1f5f9;
        }
        .terminos-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-top: 2px;
            flex-shrink: 0;
            accent-color: var(--secondary);
            cursor: pointer;
        }
        .terminos-checkbox strong {
            color: var(--primary);
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--success);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-submit:hover {
            background: #059669;
            transform: scale(1.01);
        }

        .btn-cancel {
            padding: 14px 28px;
            background: var(--text-light);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-cancel:hover {
            background: var(--text-secondary);
        }

        .actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 8px; }

        .alert {
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            font-weight: 500;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-danger {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        .alert-success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .required { color: var(--danger); margin-left: 2px; }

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

            .form-card { padding: 24px 20px; }
            .row { grid-template-columns: 1fr; gap: 0; }
            .actions { flex-direction: column; }
            .btn-cancel { width: 100%; justify-content: center; }
            .container { padding: 16px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 12px; }
            .form-card { padding: 20px 16px; }
            .exencion-box { padding: 12px 16px; }
            .terminos-checkbox { font-size: 12px; padding: 10px 14px; }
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
            <?php if (isset($_SESSION["usuario_id"]) && $_SESSION["rol"] == "cliente"): ?>
                <a href="/se-le-tiene/buscar.php"><i class="fas fa-search"></i> Buscar</a>
                <a href="/se-le-tiene/client/mis_solicitudes.php"><i class="fas fa-list"></i> Mis solicitudes</a>
                <a href="/se-le-tiene/client/panel.php"><i class="fas fa-user"></i> Panel</a>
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

<!-- ========================================== -->
<!-- CONTENIDO                                  -->
<!-- ========================================== -->
<div class="container">

    <a href="perfil.php?id=<?= $profesional_id ?>" class="btn-volver">
        <i class="fas fa-arrow-left"></i> Volver al perfil
    </a>

    <div class="form-card">

        <h1><i class="fas fa-paper-plane" style="color:var(--secondary);"></i> Solicitar servicio</h1>
        <p class="subtitle">
            Estás solicitando a <strong><?= htmlspecialchars($profesional["nombre"] . " " . $profesional["apellido"]) ?></strong>
            (<?= htmlspecialchars($profesional["profesion"]) ?>)
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $exito ?>
                <br><br>
                <a href="client/mis_solicitudes.php" style="color:#059669; font-weight:600;">Ver mis solicitudes →</a>
            </div>
        <?php else: ?>

            <?php if ($precio_base > 0): ?>
                <div class="precio-sugerido">
                    <span>💡</span>
                    <div>
                        <strong>Precio de referencia del profesional:</strong>
                        <span class="monto">$<?= number_format($precio_base, 0) ?></span>
                        <br><small style="color:var(--text-secondary);">Este es un precio base. Puedes proponer un presupuesto diferente.</small>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ========================================== -->
            <!-- EXENCIÓN DE RESPONSABILIDAD                 -->
            <!-- ========================================== -->
            <div class="exencion-box">
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <span class="icono">⚠️</span>
                    <div>
                        <p style="font-weight: 700; color: #92400e; margin-bottom: 4px; font-size: 14px;">
                            Importante: Exención de Responsabilidad
                        </p>
                        <p style="font-size: 13px; color: #78350f; margin: 0;">
                            <strong>Se Le Tiene</strong> es una plataforma de conexión. 
                            <strong>No somos responsables</strong> por la calidad del servicio, 
                            daños a la propiedad, robo o extravío de objetos. 
                            El profesional es un <strong>contratista independiente</strong>.
                            Al enviar esta solicitud, aceptas estos términos.
                        </p>
                    </div>
                </div>
            </div>
            <!-- ========================================== -->

            <form method="POST" action="">

                <div class="form-group">
                    <label>Título del servicio <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-heading"></i>
                        <input type="text" name="titulo" placeholder="Ej: Necesito instalar un aire acondicionado" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Descripción <span class="required">*</span></label>
                    <textarea name="descripcion" rows="4" placeholder="Describe detalladamente el servicio que necesitas..." required></textarea>
                </div>

                <div class="row">
                    <div class="form-group">
                        <label>Ciudad</label>
                        <div class="input-wrapper">
                            <i class="fas fa-city"></i>
                            <input type="text" name="ciudad" value="<?= htmlspecialchars($cliente["ciudad"] ?? '') ?>" placeholder="Ciudad">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Dirección</label>
                        <div class="input-wrapper">
                            <i class="fas fa-map-marker-alt"></i>
                            <input type="text" name="direccion" placeholder="Dirección del servicio">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="form-group">
                        <label>💰 Presupuesto estimado (COP)</label>
                        <div class="input-wrapper">
                            <i class="fas fa-tag"></i>
                            <input type="number" name="presupuesto" placeholder="80000" min="0" step="1000">
                        </div>
                        <small style="color:var(--text-light); font-size:13px;">Puedes proponer un presupuesto para que el profesional lo considere</small>
                    </div>
                    <div class="form-group">
                        <label>📅 Fecha preferida</label>
                        <div class="input-wrapper">
                            <i class="fas fa-calendar-alt"></i>
                            <input type="datetime-local" name="fecha_preferida">
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- CHECKBOX DE EXENCIÓN                       -->
                <!-- ========================================== -->
                <div class="form-group" style="margin-top: 10px;">
                    <label class="terminos-checkbox">
                        <input type="checkbox" name="acepta_exencion" value="1" required>
                        <span>
                            <strong>Confirmo que he leído y acepto la exención de responsabilidad.</strong> 
                            Entiendo que Se Le Tiene no se hace responsable por daños, robos o pérdidas.
                        </span>
                    </label>
                </div>
                <!-- ========================================== -->

                <div class="actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Enviar solicitud
                    </button>
                    <a href="perfil.php?id=<?= $profesional_id ?>" class="btn-cancel">
                        <i class="fas fa-arrow-left"></i> Cancelar
                    </a>
                </div>

            </form>

        <?php endif; ?>

    </div>

</div>

<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html>