<?php
require_once "config/conexion.php";
session_start();

if (isset($_SESSION["usuario_id"])) {
    header("Location: index.php");
    exit();
}

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmar_password = $_POST["confirmar_password"] ?? "";
    $tipo = $_POST["tipo"] ?? "cliente";
    $ciudad = trim($_POST["ciudad"] ?? "");
    $departamento = trim($_POST["departamento"] ?? "");
    $acepta_terminos = isset($_POST["acepta_terminos"]) ? 1 : 0;
    
    if (empty($nombre) || empty($apellido) || empty($email) || empty($password)) {
        $error = "Todos los campos obligatorios deben ser llenados.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } elseif ($password !== $confirmar_password) {
        $error = "Las contraseñas no coinciden.";
    } elseif (!$acepta_terminos) {
        $error = "⚠️ Debes aceptar los Términos y Condiciones para continuar.";
    } else {
        $sql = "SELECT id FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Este correo electrónico ya está registrado.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $ip_usuario = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            
            $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, password, tipo, ciudad, departamento, acepta_terminos, fecha_aceptacion_terminos, ip_aceptacion) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssis", $nombre, $apellido, $email, $telefono, $password_hash, $tipo, $ciudad, $departamento, $acepta_terminos, $ip_usuario);
            
            if ($stmt->execute()) {
                $usuario_id = $conn->insert_id;
                
                if ($tipo == "profesional") {
                    $sql = "INSERT INTO profesionales (usuario_id, profesion, descripcion) VALUES (?, 'Profesional', '')";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $usuario_id);
                    $stmt->execute();
                }
                
                require_once "includes/toast_functions.php";
                agregar_toast('✅ ¡Registro exitoso! Ahora puedes iniciar sesión.', 'success', 4000);
                header("Location: login.php");
                exit();
            } else {
                $error = "Error al registrar: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Se Le Tiene</title>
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
            --shadow: 0 4px 24px rgba(15, 23, 42, 0.06);
            --radius: 20px;
            --radius-sm: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            -webkit-font-smoothing: antialiased;
            position: relative;
        }

        .register-container {
            max-width: 520px;
            width: 100%;
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.20);
            border-radius: var(--radius);
            padding: 40px 36px;
            box-shadow: var(--shadow);
            position: relative;
            z-index: 1;
        }

        .register-container .logo {
            text-align: center;
            font-size: 28px;
            font-weight: 900;
            color: var(--primary);
            text-decoration: none;
            display: block;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }
        .register-container .logo span { color: var(--secondary); }
        .register-container .logo .dot {
            width: 6px;
            height: 6px;
            background: var(--accent);
            border-radius: 50%;
            display: inline-block;
            margin-left: 4px;
        }
        .register-container .subtitle {
            text-align: center;
            color: var(--text-secondary);
            font-size: 15px;
            margin-bottom: 24px;
        }

        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 13px;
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
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            background: rgba(255,255,255,0.6);
            color: var(--text);
            appearance: none;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }
        .form-group input::placeholder { color: var(--text-secondary); }
        .form-group select { padding-right: 36px; background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12"><path fill="%2364748b" d="M6 8L1 3h10z"/></svg>'); background-repeat: no-repeat; background-position: right 14px center; }

        .btn-register {
            width: 100%;
            padding: 14px;
            background: var(--secondary);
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
            margin-top: 8px;
        }
        .btn-register:hover {
            background: var(--secondary-dark);
            transform: scale(1.01);
        }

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

        .login-link {
            text-align: center;
            margin-top: 20px;
            color: var(--text-secondary);
            font-size: 14px;
        }
        .login-link a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .login-link a:hover { color: var(--secondary-dark); }

        .back-home {
            display: block;
            text-align: center;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 14px;
            margin-top: 14px;
            transition: var(--transition);
        }
        .back-home:hover { color: var(--primary); }

        .required { color: #ef4444; margin-left: 2px; }

        /* ==========================================
           CHECKBOX PERSONALIZADO
           ========================================== */
        .terminos-container {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            padding: 14px 16px;
            transition: var(--transition);
            margin-top: 4px;
        }
        .terminos-container:hover {
            border-color: var(--secondary);
            background: #f1f5f9;
        }
        .terminos-container.error {
            border-color: var(--danger);
            background: #fef2f2;
        }
        .terminos-container .checkbox-wrapper {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            cursor: pointer;
        }
        .terminos-container .checkbox-wrapper input[type="checkbox"] {
            display: none;
        }
        .terminos-container .custom-checkbox {
            width: 22px;
            height: 22px;
            min-width: 22px;
            border: 2px solid #94a3b8;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            background: white;
            margin-top: 1px;
        }
        .terminos-container .checkbox-wrapper input[type="checkbox"]:checked + .custom-checkbox {
            background: var(--secondary);
            border-color: var(--secondary);
        }
        .terminos-container .checkbox-wrapper input[type="checkbox"]:checked + .custom-checkbox::after {
            content: '✓';
            color: white;
            font-size: 16px;
            font-weight: 700;
        }
        .terminos-container .checkbox-text {
            font-size: 13px;
            color: var(--text-secondary);
            line-height: 1.5;
        }
        .terminos-container .checkbox-text strong {
            color: var(--text);
        }
        .terminos-container .checkbox-text a {
            color: var(--secondary);
            text-decoration: underline;
            font-weight: 600;
        }
        .terminos-container .checkbox-text a:hover {
            color: var(--secondary-dark);
        }
        .terminos-container .checkbox-text .highlight {
            color: var(--danger);
            font-weight: 600;
        }

        @media (max-width: 600px) {
            .register-container { padding: 28px 20px; }
            .row { grid-template-columns: 1fr; gap: 0; }
            .terminos-container { padding: 12px 14px; }
            .terminos-container .checkbox-text { font-size: 12px; }
        }
    </style>
</head>
<body>

<div class="register-container">
    <a href="index.php" class="logo">
        Se<span>Le</span>Tiene<span class="dot"></span>
    </a>
    <p class="subtitle">Crea tu cuenta gratis</p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <?php if ($exito): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $exito ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="registroForm">
        <div class="row">
            <div class="form-group">
                <label>Nombre <span class="required">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" name="nombre" value="<?= $_POST['nombre'] ?? '' ?>" placeholder="Tu nombre" required>
                </div>
            </div>
            <div class="form-group">
                <label>Apellido <span class="required">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" name="apellido" value="<?= $_POST['apellido'] ?? '' ?>" placeholder="Tu apellido" required>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label>Correo electrónico <span class="required">*</span></label>
            <div class="input-wrapper">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" value="<?= $_POST['email'] ?? '' ?>" placeholder="tucorreo@ejemplo.com" required>
            </div>
        </div>

        <div class="form-group">
            <label>Teléfono</label>
            <div class="input-wrapper">
                <i class="fas fa-phone"></i>
                <input type="text" name="telefono" value="<?= $_POST['telefono'] ?? '' ?>" placeholder="3001234567">
            </div>
        </div>

        <div class="row">
            <div class="form-group">
                <label>Ciudad</label>
                <div class="input-wrapper">
                    <i class="fas fa-city"></i>
                    <input type="text" name="ciudad" value="<?= $_POST['ciudad'] ?? '' ?>" placeholder="Bogotá">
                </div>
            </div>
            <div class="form-group">
                <label>Departamento</label>
                <div class="input-wrapper">
                    <i class="fas fa-map-marker-alt"></i>
                    <input type="text" name="departamento" value="<?= $_POST['departamento'] ?? '' ?>" placeholder="Cundinamarca">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label>Tipo de usuario <span class="required">*</span></label>
            <div class="input-wrapper">
                <i class="fas fa-user-tag"></i>
                <select name="tipo" required>
                    <option value="cliente" <?= ($_POST['tipo'] ?? '') == 'cliente' ? 'selected' : '' ?>>Cliente - Busco servicios</option>
                    <option value="profesional" <?= ($_POST['tipo'] ?? '') == 'profesional' ? 'selected' : '' ?>>Profesional - Ofrezco servicios</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="form-group">
                <label>Contraseña <span class="required">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="••••••••" required minlength="6">
                </div>
                <small style="color:var(--text-secondary); font-size:12px;">Mínimo 6 caracteres</small>
            </div>
            <div class="form-group">
                <label>Confirmar <span class="required">*</span></label>
                <div class="input-wrapper">
                    <i class="fas fa-check-circle"></i>
                    <input type="password" name="confirmar_password" placeholder="••••••••" required>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- CHECKBOX DE TÉRMINOS - VALIDACIÓN         -->
        <!-- ========================================== -->
        <div class="form-group" style="margin-top: 8px;">
            <div class="terminos-container <?= isset($error) && strpos($error, 'Términos') !== false ? 'error' : '' ?>" id="terminosContainer">
                <label class="checkbox-wrapper">
                    <input type="checkbox" name="acepta_terminos" value="1" id="terminosCheck">
                    <span class="custom-checkbox"></span>
                    <span class="checkbox-text">
                        <strong>Acepto los</strong> 
                        <a href="terminos.php" target="_blank">Términos y Condiciones</a>
                        <strong>y la</strong>
                        <a href="privacidad.php" target="_blank">Política de Privacidad</a>
                        . <span class="highlight">Entiendo que Se Le Tiene no es responsable por los servicios prestados por los profesionales.</span>
                    </span>
                </label>
            </div>
        </div>
        <!-- ========================================== -->

        <button type="submit" class="btn-register" id="btnRegistrar">
            <i class="fas fa-user-plus"></i> Registrarse
        </button>
    </form>

    <div class="login-link">
        ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
    </div>

    <a href="index.php" class="back-home">
        <i class="fas fa-arrow-left"></i> Volver al inicio
    </a>
</div>

<!-- ========================================== -->
<!-- VALIDACIÓN CON JAVASCRIPT                   -->
<!-- ========================================== -->
<script>
    document.getElementById('btnRegistrar').addEventListener('click', function(e) {
        var checkbox = document.getElementById('terminosCheck');
        var container = document.getElementById('terminosContainer');
        
        if (!checkbox.checked) {
            e.preventDefault();
            container.classList.add('error');
            container.scrollIntoView({ behavior: 'smooth', block: 'center' });
            alert('⚠️ Debes aceptar los Términos y Condiciones para continuar.');
            return false;
        }
        
        container.classList.remove('error');
        return true;
    });

    // Quitar el error cuando el usuario marca el checkbox
    document.getElementById('terminosCheck').addEventListener('change', function() {
        var container = document.getElementById('terminosContainer');
        if (this.checked) {
            container.classList.remove('error');
        }
    });
</script>

</body>
</html>