<?php
require_once "../config/conexion.php";
session_start();

// ==========================================
// VERIFICAR SESIÓN - VERSIÓN CORREGIDA
// ==========================================
if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION["rol"] != "profesional") {
    header("Location: ../index.php");
    exit();
}

$usuario_id = (int)$_SESSION["usuario_id"];
// ==========================================

// ==========================================
// OBTENER DATOS DEL PROFESIONAL
// ==========================================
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
// ==========================================

$error = "";
$exito = "";

// ==========================================
// PROCESAR ACTUALIZACIÓN DEL PERFIL
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $ciudad = trim($_POST["ciudad"] ?? "");
    $departamento = trim($_POST["departamento"] ?? "");
    $profesion = trim($_POST["profesion"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $experiencia = (int)($_POST["experiencia"] ?? 0);
    $precio_desde = (float)($_POST["precio_desde"] ?? 0);
    $disponibilidad = trim($_POST["disponibilidad"] ?? "");
    
    $precio_anterior = $profesional["precio_desde"] ?? 0;
    
    if (empty($nombre) || empty($apellido) || empty($profesion)) {
        $error = "El nombre, apellido y profesión son obligatorios.";
    } else {
        // ==========================================
        // ACTUALIZAR USUARIO
        // ==========================================
        $sql = "UPDATE usuarios SET 
                    nombre = ?,
                    apellido = ?,
                    telefono = ?,
                    ciudad = ?,
                    departamento = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $nombre, $apellido, $telefono, $ciudad, $departamento, $usuario_id);
        $stmt->execute();
        $stmt->close();
        // ==========================================

        // ==========================================
        // ACTUALIZAR PROFESIONAL
        // ==========================================
        $sql = "UPDATE profesionales SET 
                    profesion = ?,
                    descripcion = ?,
                    experiencia = ?,
                    precio_desde = ?,
                    disponibilidad = ?
                WHERE usuario_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssidsi", $profesion, $descripcion, $experiencia, $precio_desde, $disponibilidad, $usuario_id);
        
        if ($stmt->execute()) {
            // ==========================================
            // ACTUALIZAR SESIÓN
            // ==========================================
            $_SESSION["nombre"] = $nombre . " " . $apellido;
            // ==========================================

            // ==========================================
            // GUARDAR HISTORIAL DE PRECIOS
            // ==========================================
            if ($precio_anterior != $precio_desde && $precio_desde > 0) {
                $sql_hist = "INSERT INTO historial_precios (profesional_id, precio_anterior, precio_nuevo, motivo) 
                             VALUES (?, ?, ?, 'Actualización desde panel')";
                $stmt_hist = $conn->prepare($sql_hist);
                $profesional_id = $profesional["id"];
                $stmt_hist->bind_param("idd", $profesional_id, $precio_anterior, $precio_desde);
                $stmt_hist->execute();
                $stmt_hist->close();
            }
            // ==========================================

            // ==========================================
            // ACTUALIZAR DATOS LOCALES
            // ==========================================
            $profesional["nombre"] = $nombre;
            $profesional["apellido"] = $apellido;
            $profesional["telefono"] = $telefono;
            $profesional["ciudad"] = $ciudad;
            $profesional["departamento"] = $departamento;
            $profesional["profesion"] = $profesion;
            $profesional["descripcion"] = $descripcion;
            $profesional["experiencia"] = $experiencia;
            $profesional["precio_desde"] = $precio_desde;
            $profesional["disponibilidad"] = $disponibilidad;
            // ==========================================

            $exito = "✅ Perfil actualizado con éxito.";
        } else {
            $error = "Error al actualizar: " . $conn->error;
        }
        $stmt->close();
    }
}
// ==========================================

$nombre_completo = $_SESSION["nombre"] ?? "Profesional";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "P", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar perfil profesional - Se Le Tiene</title>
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
            background: linear-gradient(135deg, var(--accent), #d97706);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 700;
            overflow: hidden;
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
            min-height: 100px;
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

        .email-disabled {
            background: rgba(255,255,255,0.6);
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            color: var(--text-secondary);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .email-disabled i { color: var(--text-light); }

        .foto-upload {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            padding: 12px 16px;
            background: rgba(255,255,255,0.6);
            border-radius: var(--radius-sm);
            border: 1px solid #e2e8f0;
        }
        .foto-upload .avatar-small {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #d97706);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            overflow: hidden;
            flex-shrink: 0;
        }
        .foto-upload .avatar-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .foto-upload .btn-foto {
            padding: 8px 20px;
            background: var(--secondary);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: var(--transition);
        }
        .foto-upload .btn-foto:hover {
            background: var(--secondary-dark);
            transform: scale(1.02);
        }

        .btn-submit {
            padding: 14px 32px;
            background: var(--secondary);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn-submit:hover {
            background: var(--secondary-dark);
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
            .nav-links .user-badge { width: 100%; justify-content: center; }

            .form-card { padding: 24px 20px; }
            .row { grid-template-columns: 1fr; gap: 0; }
            .actions { flex-direction: column; }
            .btn-submit, .btn-cancel { width: 100%; justify-content: center; }
            .foto-upload { flex-direction: column; text-align: center; }
            .container { padding: 16px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 12px; }
            .form-card { padding: 20px 16px; }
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

<!-- ========================================== -->
<!-- CONTENIDO                                  -->
<!-- ========================================== -->
<div class="container">

    <a href="panel.php" class="btn-volver">
        <i class="fas fa-arrow-left"></i> Volver al panel
    </a>

    <div class="form-card">

        <h1><i class="fas fa-user-cog" style="color:var(--accent);"></i> Editar perfil profesional</h1>
        <p class="subtitle">Actualiza tu información profesional</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $exito ?></div>
        <?php endif; ?>

        <form method="POST" action="">

            <!-- ========================================== -->
            <!-- FOTO DE PERFIL                             -->
            <!-- ========================================== -->
            <div class="form-group">
                <label>📸 Foto de perfil</label>
                <div class="foto-upload">
                    <div class="avatar-small">
                        <?php if (!empty($profesional["foto"]) && file_exists($profesional["foto"])): ?>
                            <img src="<?= htmlspecialchars($profesional["foto"]) ?>" alt="Foto">
                        <?php else: ?>
                            <?= $inicial ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <a href="../upload_foto_profesional.php" class="btn-foto">
                            <i class="fas fa-camera"></i> 
                            <?= !empty($profesional["foto"]) ? 'Cambiar foto' : 'Subir foto' ?>
                        </a>
                        <p style="color:var(--text-light); font-size:12px; margin-top:4px;">
                            JPG, PNG, GIF, WEBP · Máximo 5MB
                        </p>
                    </div>
                </div>
            </div>

            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">

            <!-- ========================================== -->
            <!-- DATOS PERSONALES                           -->
            <!-- ========================================== -->
            <h3 style="font-size:16px; font-weight:700; color:var(--primary); margin-bottom:16px;">
                <i class="fas fa-user" style="color:var(--secondary);"></i> Datos personales
            </h3>

            <div class="row">
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($profesional["nombre"]) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Apellido <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="apellido" value="<?= htmlspecialchars($profesional["apellido"]) ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <div class="email-disabled">
                    <i class="fas fa-envelope"></i>
                    <?= htmlspecialchars($profesional["email"]) ?>
                </div>
                <small style="color:var(--text-light); font-size:13px;">El email no se puede cambiar</small>
            </div>

            <div class="form-group">
                <label>Teléfono</label>
                <div class="input-wrapper">
                    <i class="fas fa-phone"></i>
                    <input type="text" name="telefono" value="<?= htmlspecialchars($profesional["telefono"] ?? '') ?>" placeholder="3001234567">
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Ciudad</label>
                    <div class="input-wrapper">
                        <i class="fas fa-city"></i>
                        <input type="text" name="ciudad" value="<?= htmlspecialchars($profesional["ciudad"] ?? '') ?>" placeholder="Bogotá">
                    </div>
                </div>
                <div class="form-group">
                    <label>Departamento</label>
                    <div class="input-wrapper">
                        <i class="fas fa-map-marker-alt"></i>
                        <input type="text" name="departamento" value="<?= htmlspecialchars($profesional["departamento"] ?? '') ?>" placeholder="Cundinamarca">
                    </div>
                </div>
            </div>

            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">

            <!-- ========================================== -->
            <!-- INFORMACIÓN PROFESIONAL                    -->
            <!-- ========================================== -->
            <h3 style="font-size:16px; font-weight:700; color:var(--primary); margin-bottom:16px;">
                <i class="fas fa-briefcase" style="color:var(--accent);"></i> Información profesional
            </h3>

            <div class="form-group">
                <label>Profesión u oficio <span class="required">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-tag"></i>
                    <input type="text" name="profesion" value="<?= htmlspecialchars($profesional["profesion"]) ?>" placeholder="Ej: Electricista, Plomero..." required>
                </div>
            </div>

            <div class="form-group">
                <label>Descripción</label>
                <textarea name="descripcion" placeholder="Describe tu experiencia, especialidades..."><?= htmlspecialchars($profesional["descripcion"] ?? '') ?></textarea>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Años de experiencia</label>
                    <div class="input-wrapper">
                        <i class="fas fa-calendar-alt"></i>
                        <input type="number" name="experiencia" value="<?= (int)($profesional["experiencia"] ?? 0) ?>" min="0" placeholder="5">
                    </div>
                </div>
                <div class="form-group">
                    <label>💰 Precio desde (COP)</label>
                    <div class="input-wrapper">
                        <i class="fas fa-tag"></i>
                        <input type="number" name="precio_desde" value="<?= (float)($profesional["precio_desde"] ?? 0) ?>" min="0" step="1000" placeholder="50000">
                    </div>
                    <small style="color:var(--text-light); font-size:13px;">Precio base de referencia para tus servicios</small>
                </div>
            </div>

            <div class="form-group">
                <label>Disponibilidad</label>
                <div class="input-wrapper">
                    <i class="fas fa-clock"></i>
                    <input type="text" name="disponibilidad" value="<?= htmlspecialchars($profesional["disponibilidad"] ?? '') ?>" placeholder="Ej: Lunes a viernes 8am-6pm">
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn-submit" id="btnGuardar">
                    <i class="fas fa-save"></i> Guardar cambios
                </button>
                <a href="panel.php" class="btn-cancel">
                    <i class="fas fa-arrow-left"></i> Cancelar
                </a>
            </div>

        </form>

    </div>

</div>

<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });

    // ==========================================
    // PREVENIR CIERRE DE SESIÓN AL GUARDAR
    // ==========================================
    document.getElementById('btnGuardar').addEventListener('click', function(e) {
        // No hace nada especial, solo asegura que el formulario se envíe normalmente
        // La sesión se mantiene porque no hay redirección a login
        console.log('Guardando perfil...');
    });
</script>

</body>
</html>/*CxMQq99DolfJUUOM*/