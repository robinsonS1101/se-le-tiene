<?php
// api/login.php
session_start();

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../includes/toast_functions.php';

if (isset($_SESSION["usuario_id"])) {
    if ($_SESSION["rol"] == "profesional") {
        header("Location: /professional/panel");
        exit();
    } elseif ($_SESSION["rol"] == "admin") {
        header("Location: /admin/panel");
        exit();
    } else {
        header("Location: /client/panel");
        exit();
    }
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    
    if (empty($email) || empty($password)) {
        $error = "Por favor, ingresa tu correo y contraseña.";
    } else {
        $sql = "SELECT id, nombre, apellido, email, password, tipo, estado FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $usuario = $result->fetch_assoc();
            
            if (password_verify($password, $usuario["password"])) {
                $_SESSION["usuario_id"] = $usuario["id"];
                $_SESSION["nombre"] = $usuario["nombre"] . " " . $usuario["apellido"];
                $_SESSION["email"] = $usuario["email"];
                $_SESSION["rol"] = $usuario["tipo"];
                
                // ==== TOAST DE BIENVENIDA ====
                agregar_toast('✅ ¡Bienvenido, ' . $usuario["nombre"] . '! Has iniciado sesión correctamente.', 'success', 4000);
                // ==============================
                
                if ($usuario["tipo"] == "profesional") {
                    header("Location: /professional/panel");
                    exit();
                } elseif ($usuario["tipo"] == "admin") {
                    header("Location: /admin/panel");
                    exit();
                } else {
                    header("Location: /client/panel");
                    exit();
                }
            } else {
                $error = "Contraseña incorrecta.";
            }
        } else {
            $error = "No existe una cuenta con este correo.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require_once __DIR__ . '/../includes/particles.php'; ?>
    <?php require_once __DIR__ . '/../includes/toast.php'; ?>
    <?php require_once __DIR__ . '/../includes/modal_confirm.php'; ?>
    <style>
        :root {
            --primary: #0f172a;
            --secondary: #3b82f6;
            --secondary-dark: #2563eb;
            --accent: #f59e0b;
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

        .login-container {
            max-width: 420px;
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

        .login-container .logo {
            text-align: center;
            font-size: 28px;
            font-weight: 900;
            color: var(--primary);
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        .login-container .logo span { color: var(--secondary); }
        .login-container .logo .dot {
            width: 6px;
            height: 6px;
            background: var(--accent);
            border-radius: 50%;
            display: inline-block;
            margin-left: 4px;
        }
        .login-container .subtitle {
            text-align: center;
            color: var(--text-secondary);
            font-size: 15px;
            margin-bottom: 28px;
        }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
            margin-bottom: 6px;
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
            font-size: 16px;
        }
        .form-group input {
            width: 100%;
            padding: 14px 14px 14px 44px;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            background: rgba(255,255,255,0.6);
            color: var(--text);
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .form-group input::placeholder { color: var(--text-secondary); }

        .btn-login {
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
        }
        .btn-login:hover {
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

        .register-link {
            text-align: center;
            margin-top: 20px;
            color: var(--text-secondary);
            font-size: 14px;
        }
        .register-link a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .register-link a:hover { color: var(--secondary-dark); }

        .divider {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 24px 0 20px;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }
        .divider span {
            color: var(--text-secondary);
            font-size: 13px;
            font-weight: 500;
        }

        .back-home {
            display: block;
            text-align: center;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 14px;
            margin-top: 16px;
            transition: var(--transition);
        }
        .back-home:hover { color: var(--primary); }

        @media (max-width: 480px) {
            .login-container { padding: 28px 20px; }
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

<div class="login-container">
    <a href="/" class="logo">
        Se<span>Le</span>Tiene<span class="dot"></span>
    </a>
    <p class="subtitle">Inicia sesión en tu cuenta</p>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/login">
        <div class="form-group">
            <label>Correo electrónico</label>
            <div class="input-wrapper">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" value="<?= $_POST['email'] ?? '' ?>" placeholder="tucorreo@ejemplo.com" required>
            </div>
        </div>

        <div class="form-group">
            <label>Contraseña</label>
            <div class="input-wrapper">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
        </div>

        <button type="submit" class="btn-login">
            <i class="fas fa-sign-in-alt"></i> Iniciar sesión
        </button>
    </form>

    <div class="divider">
        <span>¿Nuevo aquí?</span>
    </div>

    <div class="register-link">
        <a href="/registro">📝 Crear una cuenta</a>
    </div>

    <a href="/" class="back-home">
        <i class="fas fa-arrow-left"></i> Volver al inicio
    </a>
</div>

</body>
</html>