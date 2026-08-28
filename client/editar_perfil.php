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

$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result->fetch_assoc();
$stmt->close();

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $ciudad = trim($_POST["ciudad"] ?? "");
    $departamento = trim($_POST["departamento"] ?? "");
    
    if (empty($nombre) || empty($apellido)) {
        $error = "El nombre y apellido son obligatorios.";
    } else {
        $sql = "UPDATE usuarios SET 
                    nombre = ?,
                    apellido = ?,
                    telefono = ?,
                    ciudad = ?,
                    departamento = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $nombre, $apellido, $telefono, $ciudad, $departamento, $usuario_id);
        
        if ($stmt->execute()) {
            $_SESSION["nombre"] = $nombre . " " . $apellido;
            $exito = "✅ Perfil actualizado con éxito.";
            $cliente["nombre"] = $nombre;
            $cliente["apellido"] = $apellido;
            $cliente["telefono"] = $telefono;
            $cliente["ciudad"] = $ciudad;
            $cliente["departamento"] = $departamento;
        } else {
            $error = "Error al actualizar: " . $conn->error;
        }
        $stmt->close();
    }
}

$nombre_completo = $_SESSION["nombre"] ?? "Cliente";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "C", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar perfil - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        .container { max-width: 600px; margin: 0 auto; padding: 24px; }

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
           FORM
           ============================================ */
        .form-card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 32px 36px;
            box-shadow: var(--shadow);
            margin-top: 28px;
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
        .form-group input {
            width: 100%;
            padding: 12px 14px 12px 44px;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            background: var(--bg);
            color: var(--text);
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }
        .form-group input::placeholder {
            color: var(--text-light);
        }
        .form-group input:disabled {
            background: #f1f5f9;
            color: var(--text-secondary);
            cursor: not-allowed;
        }

        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .email-disabled {
            background: #f1f5f9;
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            color: var(--text-secondary);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .email-disabled i { color: var(--text-light); }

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

            .form-card { padding: 24px 20px; }
            .row { grid-template-columns: 1fr; gap: 0; }
            .actions { flex-direction: column; }
            .btn-submit, .btn-cancel { width: 100%; justify-content: center; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .form-card { padding: 20px 16px; }
        }
    </style>
</head>
<body>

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
            <a href="/se-le-tiene/buscar.php"><i class="fas fa-search"></i> Buscar</a>
            <a href="/se-le-tiene/client/mis_solicitudes.php"><i class="fas fa-list"></i> Mis solicitudes</a>
            <a href="/se-le-tiene/client/panel.php"><i class="fas fa-user"></i> Panel</a>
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

    <div class="form-card">

        <h1><i class="fas fa-user-edit" style="color:var(--secondary);"></i> Editar perfil</h1>
        <p class="subtitle">Actualiza tu información personal</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $exito ?></div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="row">
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($cliente["nombre"]) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Apellido <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="apellido" value="<?= htmlspecialchars($cliente["apellido"]) ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <div class="email-disabled">
                    <i class="fas fa-envelope"></i>
                    <?= htmlspecialchars($cliente["email"]) ?>
                </div>
                <small style="color:var(--text-light); font-size:13px;">El email no se puede cambiar</small>
            </div>

            <div class="form-group">
                <label>Teléfono</label>
                <div class="input-wrapper">
                    <i class="fas fa-phone"></i>
                    <input type="text" name="telefono" value="<?= htmlspecialchars($cliente["telefono"] ?? '') ?>" placeholder="3001234567">
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Ciudad</label>
                    <div class="input-wrapper">
                        <i class="fas fa-city"></i>
                        <input type="text" name="ciudad" value="<?= htmlspecialchars($cliente["ciudad"] ?? '') ?>" placeholder="Bogotá">
                    </div>
                </div>
                <div class="form-group">
                    <label>Departamento</label>
                    <div class="input-wrapper">
                        <i class="fas fa-map-marker-alt"></i>
                        <input type="text" name="departamento" value="<?= htmlspecialchars($cliente["departamento"] ?? '') ?>" placeholder="Cundinamarca">
                    </div>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Guardar cambios
                </button>
                <a href="panel.php" class="btn-cancel">
                    <i class="fas fa-arrow-left"></i> Cancelar
                </a>
            </div>

        </form>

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