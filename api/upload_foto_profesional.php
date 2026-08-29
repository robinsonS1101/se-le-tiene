<?php
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION["rol"] != "profesional") {
    header("Location: index.php");
    exit();
}

require_once "config/conexion.php";

$usuario_id = $_SESSION["usuario_id"];

$sql = "SELECT p.id as profesional_id, p.foto, u.nombre, u.apellido 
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

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["foto"])) {
    $archivo = $_FILES["foto"];
    
    if ($archivo["error"] !== 0) {
        $error = "Error al subir el archivo. Código: " . $archivo["error"];
    } elseif ($archivo["size"] > 5 * 1024 * 1024) {
        $error = "El archivo es demasiado grande. Máximo 5MB.";
    } else {
        $tipos_permitidos = ["image/jpeg", "image/png", "image/gif", "image/webp"];
        $tipo = mime_content_type($archivo["tmp_name"]);
        
        if (!in_array($tipo, $tipos_permitidos)) {
            $error = "Formato no permitido. Usa JPG, PNG, GIF o WEBP.";
        } else {
            if (!is_dir("uploads/perfiles")) {
                mkdir("uploads/perfiles", 0777, true);
            }
            
            $extension = pathinfo($archivo["name"], PATHINFO_EXTENSION);
            $nombre_archivo = "profesional_" . $profesional["profesional_id"] . "_" . time() . "." . $extension;
            $ruta_destino = "uploads/perfiles/" . $nombre_archivo;
            
            if (move_uploaded_file($archivo["tmp_name"], $ruta_destino)) {
                $sql = "UPDATE profesionales SET foto = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $ruta_destino, $profesional["profesional_id"]);
                
                if ($stmt->execute()) {
                    $exito = "✅ Foto actualizada con éxito.";
                    $profesional["foto"] = $ruta_destino;
                } else {
                    $error = "Error al guardar en la base de datos: " . $conn->error;
                }
                $stmt->close();
            } else {
                $error = "Error al mover el archivo a la carpeta de destino.";
            }
        }
    }
}

$nombre_completo = $_SESSION["nombre"] ?? "Profesional";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "P", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir foto - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .container { max-width: 480px; width: 100%; }

        .card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 36px 32px;
            box-shadow: var(--shadow);
            text-align: center;
        }
        .card h1 {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
        }
        .card .subtitle {
            color: var(--text-secondary);
            font-size: 15px;
            margin: 4px 0 20px;
        }

        .foto-actual {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid var(--secondary);
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 700;
            color: white;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            overflow: hidden;
        }
        .foto-actual img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .foto-actual-sin {
            background: #e2e8f0;
            color: var(--text-secondary);
            font-size: 48px;
            font-weight: 700;
        }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
            margin-bottom: 8px;
        }
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #e2e8f0;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 14px;
            transition: var(--transition);
            background: var(--bg);
        }
        .form-group input[type="file"]:hover {
            border-color: var(--secondary);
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
            width: 100%;
            justify-content: center;
        }
        .btn-submit:hover {
            background: var(--secondary-dark);
            transform: scale(1.01);
        }
        .btn-secondary {
            padding: 14px 28px;
            background: var(--text-light);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            justify-content: center;
        }
        .btn-secondary:hover { background: var(--text-secondary); }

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

        .info-profesional {
            background: #eff6ff;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            color: var(--secondary);
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .limite {
            color: var(--text-light);
            font-size: 13px;
            margin-top: 6px;
        }

        .actions { display: flex; gap: 12px; flex-direction: column; margin-top: 8px; }

        @media (max-width: 480px) {
            .card { padding: 24px 20px; }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="card">

        <h1>📸 Foto de perfil</h1>
        <p class="subtitle"><?= htmlspecialchars($nombre_completo) ?></p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $exito ?></div>
        <?php endif; ?>

        <div class="foto-actual">
            <?php if (!empty($profesional["foto"]) && file_exists($profesional["foto"])): ?>
                <img src="<?= htmlspecialchars($profesional["foto"]) ?>" alt="Foto de perfil">
            <?php else: ?>
                <?= $inicial ?>
            <?php endif; ?>
        </div>

        <div class="info-profesional">
            <i class="fas fa-info-circle"></i> Sube una foto profesional para que los clientes te identifiquen
        </div>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label>Seleccionar foto</label>
                <input type="file" name="foto" accept="image/jpeg,image/png,image/gif,image/webp" required>
                <div class="limite">📌 JPG, PNG, GIF, WEBP · Máximo 5MB</div>
            </div>

            <div class="actions">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-upload"></i> Subir foto
                </button>
                <a href="professional/panel.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al panel
                </a>
            </div>
        </form>

    </div>

</div>

</body>
</html>