<?php
// auth/login.php
require_once "../config/conexion.php";

session_start();

// Si ya está logueado, redirigir según rol
if (isset($_SESSION["usuario_id"])) {
    if (isset($_SESSION["rol"]) && $_SESSION["rol"] == "admin") {
        header("Location: ../admin/panel.php");
        exit();
    } elseif (isset($_SESSION["rol"]) && $_SESSION["rol"] == "profesional") {
        header("Location: ../professional/panel.php");
        exit();
    } else {
        header("Location: ../client/panel.php");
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
        // Buscar usuario
        $sql = "SELECT id, nombre, apellido, email, password, tipo, estado FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $usuario = $result->fetch_assoc();
            
            // Verificar contraseña
            if (password_verify($password, $usuario["password"])) {
                // Verificar estado
                if ($usuario["estado"] != "activo") {
                    $error = "Tu cuenta está inactiva. Contacta al administrador.";
                } else {
                    // Iniciar sesión
                    $_SESSION["usuario_id"] = $usuario["id"];
                    $_SESSION["nombre"] = $usuario["nombre"] . " " . $usuario["apellido"];
                    $_SESSION["email"] = $usuario["email"];
                    $_SESSION["rol"] = $usuario["tipo"];
                    
                    // Redirigir según rol
                    if ($usuario["tipo"] == "admin") {
                        header("Location: ../admin/panel.php");
                        exit();
                    } elseif ($usuario["tipo"] == "profesional") {
                        header("Location: ../professional/panel.php");
                        exit();
                    } else {
                        header("Location: ../client/panel.php");
                        exit();
                    }
                }
            } else {
                $error = "Contraseña incorrecta.";
            }
        } else {
            $error = "No existe una cuenta con este correo electrónico.";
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
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #0056b3, #003d82);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 400px;
            width: 100%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .logo {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            color: #0056b3;
            margin-bottom: 10px;
        }
        .logo span { color: #ff6b00; }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input:focus {
            border-color: #0056b3;
            outline: none;
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: #0056b3;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #003d82;
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .register-link a {
            color: #0056b3;
            text-decoration: none;
            font-weight: bold;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">Se <span>Le</span> Tiene</div>
        <p class="subtitle">Inicia sesión para continuar</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Correo electrónico</label>
                <input type="email" name="email" value="<?= $_POST['email'] ?? '' ?>" required>
            </div>

            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" required>
            </div>

            <button type="submit" class="btn">Iniciar sesión</button>
        </form>

        <div class="register-link">
            ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
        </div>
    </div>
</body>
</html>