<?php
// auth/registro.php
require_once "../config/conexion.php";

session_start();

// Si ya está logueado, redirigir al index
if (isset($_SESSION["usuario_id"])) {
    header("Location: ../index.php");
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
    
    // Validaciones
    if (empty($nombre) || empty($apellido) || empty($email) || empty($password)) {
        $error = "Todos los campos obligatorios deben ser llenados.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } elseif ($password !== $confirmar_password) {
        $error = "Las contraseñas no coinciden.";
    } else {
        // Verificar si el email ya existe
        $sql = "SELECT id FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Este correo electrónico ya está registrado.";
        } else {
            // Encriptar contraseña
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insertar usuario
            $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, password, tipo, ciudad, departamento) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssss", $nombre, $apellido, $email, $telefono, $password_hash, $tipo, $ciudad, $departamento);
            
            if ($stmt->execute()) {
                $usuario_id = $conn->insert_id;
                
                // Si es profesional, crear registro en tabla profesionales
                if ($tipo == "profesional") {
                    $sql = "INSERT INTO profesionales (usuario_id, profesion, descripcion) VALUES (?, 'Profesional', '')";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $usuario_id);
                    $stmt->execute();
                }
                
                $exito = "¡Registro exitoso! Ahora puedes iniciar sesión.";
                // Redirigir al login después de 2 segundos
                echo '<meta http-equiv="refresh" content="2;url=login.php">';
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
            max-width: 500px;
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
        .form-group { margin-bottom: 20px; }
        label {
            display: block;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input:focus, select:focus {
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
        .btn:hover { background: #003d82; }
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
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .login-link a {
            color: #0056b3;
            text-decoration: none;
            font-weight: bold;
        }
        .login-link a:hover { text-decoration: underline; }
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        @media (max-width: 600px) {
            .row { grid-template-columns: 1fr; }
            .container { padding: 20px; }
        }
        .required { color: red; margin-left: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">Se <span>Le</span> Tiene</div>
        <p class="subtitle">Crea tu cuenta y comienza a usar la plataforma</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="alert alert-success"><?= $exito ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="row">
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <input type="text" name="nombre" value="<?= $_POST['nombre'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label>Apellido <span class="required">*</span></label>
                    <input type="text" name="apellido" value="<?= $_POST['apellido'] ?? '' ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Correo electrónico <span class="required">*</span></label>
                <input type="email" name="email" value="<?= $_POST['email'] ?? '' ?>" required>
            </div>

            <div class="form-group">
                <label>Teléfono</label>
                <input type="text" name="telefono" value="<?= $_POST['telefono'] ?? '' ?>">
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Ciudad</label>
                    <input type="text" name="ciudad" value="<?= $_POST['ciudad'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label>Departamento</label>
                    <input type="text" name="departamento" value="<?= $_POST['departamento'] ?? '' ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Tipo de usuario <span class="required">*</span></label>
                <select name="tipo" required>
                    <option value="cliente" <?= ($_POST['tipo'] ?? '') == 'cliente' ? 'selected' : '' ?>>Cliente - Busco servicios</option>
                    <option value="profesional" <?= ($_POST['tipo'] ?? '') == 'profesional' ? 'selected' : '' ?>>Profesional - Ofrezco servicios</option>
                </select>
            </div>

            <div class="form-group">
                <label>Contraseña <span class="required">*</span></label>
                <input type="password" name="password" required minlength="6">
                <small style="color:#999;">Mínimo 6 caracteres</small>
            </div>

            <div class="form-group">
                <label>Confirmar contraseña <span class="required">*</span></label>
                <input type="password" name="confirmar_password" required>
            </div>

            <button type="submit" class="btn">Registrarse</button>
        </form>

        <div class="login-link">
            ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
        </div>
    </div>
</body>
</html>