<?php
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION["rol"] != "cliente") {
    header("Location: index.php");
    exit();
}

require_once "config/conexion.php";

$solicitud_id = isset($_GET["solicitud_id"]) ? (int)$_GET["solicitud_id"] : 0;
$profesional_id = isset($_GET["profesional_id"]) ? (int)$_GET["profesional_id"] : 0;

if ($solicitud_id <= 0 || $profesional_id <= 0) {
    die("Parámetros inválidos.");
}

$cliente_id = $_SESSION["usuario_id"];

$sql = "SELECT s.*, p.id as prof_id, p.profesion, u.nombre, u.apellido, p.foto
        FROM solicitudes s
        INNER JOIN profesionales p ON s.profesional_id = p.id
        INNER JOIN usuarios u ON p.usuario_id = u.id
        WHERE s.id = ? AND s.cliente_id = ? AND s.estado = 'finalizada'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $solicitud_id, $cliente_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Solicitud no encontrada o no está finalizada.");
}

$solicitud = $result->fetch_assoc();
$stmt->close();

$sql = "SELECT id FROM calificaciones WHERE solicitud_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $solicitud_id);
$stmt->execute();
$result = $stmt->get_result();
$ya_calificada = $result->num_rows > 0;
$stmt->close();

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && !$ya_calificada) {
    $puntuacion = (int)($_POST["puntuacion"] ?? 0);
    $comentario = trim($_POST["comentario"] ?? "");
    
    if ($puntuacion < 1 || $puntuacion > 5) {
        $error = "La puntuación debe ser entre 1 y 5 estrellas.";
    } else {
        $sql = "INSERT INTO calificaciones (solicitud_id, cliente_id, profesional_id, puntuacion, comentario) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiss", $solicitud_id, $cliente_id, $profesional_id, $puntuacion, $comentario);
        
        if ($stmt->execute()) {
            $sql = "UPDATE profesionales p
                    SET p.calificacion = (
                        SELECT AVG(c.puntuacion) 
                        FROM calificaciones c 
                        WHERE c.profesional_id = ?
                    )
                    WHERE p.id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $profesional_id, $profesional_id);
            $stmt->execute();
            $stmt->close();
            
            $exito = "✅ ¡Gracias por tu calificación! El profesional ha sido puntuado.";
            $ya_calificada = true;
        } else {
            $error = "Error al guardar la calificación: " . $conn->error;
        }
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
    <title>Calificar servicio - Se Le Tiene</title>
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

        .card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 32px 36px;
            box-shadow: var(--shadow);
            margin-top: 28px;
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

        .profesional-info {
            display: flex;
            align-items: center;
            gap: 16px;
            justify-content: center;
            margin-bottom: 24px;
        }
        .profesional-info .avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), #8b5cf6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            overflow: hidden;
        }
        .profesional-info .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profesional-info .info { text-align: left; }
        .profesional-info .info h3 { font-size: 18px; font-weight: 700; color: var(--primary); }
        .profesional-info .info p { color: var(--text-secondary); font-size: 14px; }

        .stars {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin: 20px 0 24px;
            flex-wrap: wrap;
        }
        .stars label {
            cursor: pointer;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 20px;
            transition: var(--transition);
            background: var(--bg);
            user-select: none;
        }
        .stars label:hover {
            border-color: var(--accent);
            transform: scale(1.05);
        }
        .stars input[type="radio"] {
            display: none;
        }
        .stars input[type="radio"]:checked + label {
            border-color: var(--accent);
            background: #fef3c7;
            transform: scale(1.05);
        }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
            margin-bottom: 5px;
            text-align: left;
        }
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            background: var(--bg);
            color: var(--text);
            resize: vertical;
            min-height: 100px;
        }
        .form-group textarea:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        .btn-submit {
            padding: 14px 32px;
            background: var(--accent);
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
            background: #d97706;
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

        .ya-calificado {
            padding: 30px 20px;
        }
        .ya-calificado .icon { font-size: 48px; margin-bottom: 16px; display: block; }
        .ya-calificado h3 { font-size: 20px; color: var(--primary); }
        .ya-calificado p { color: var(--text-secondary); margin-top: 8px; }

        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 8px; }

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

            .card { padding: 24px 20px; }
            .stars label { padding: 10px 14px; font-size: 18px; }
            .actions { flex-direction: column; }
            .btn-submit, .btn-secondary { width: 100%; justify-content: center; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .card { padding: 20px 16px; }
            .profesional-info { flex-direction: column; text-align: center; }
            .profesional-info .info { text-align: center; }
        }
    </style>
</head>
<body>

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

<div class="container">

    <div class="card">

        <h1><i class="fas fa-star" style="color:var(--accent);"></i> Calificar servicio</h1>
        <p class="subtitle">Califica el servicio de <strong><?= htmlspecialchars($solicitud["nombre"] . " " . $solicitud["apellido"]) ?></strong></p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $exito ?>
                <br><br>
                <a href="client/mis_solicitudes.php" style="color:#059669; font-weight:600;">Ver mis solicitudes →</a>
            </div>
        <?php elseif ($ya_calificada): ?>
            <div class="ya-calificado">
                <span class="icon">⭐</span>
                <h3>¡Ya has calificado este servicio!</h3>
                <p>Gracias por tu aporte a la comunidad.</p>
                <br>
                <a href="client/mis_solicitudes.php" class="btn-secondary">Ver mis solicitudes</a>
            </div>
        <?php else: ?>

            <div class="profesional-info">
                <div class="avatar">
                    <?php if (!empty($solicitud["foto"]) && file_exists($solicitud["foto"])): ?>
                        <img src="<?= htmlspecialchars($solicitud["foto"]) ?>" alt="Foto">
                    <?php else: ?>
                        <?= strtoupper(substr($solicitud["nombre"], 0, 1)) ?>
                    <?php endif; ?>
                </div>
                <div class="info">
                    <h3><?= htmlspecialchars($solicitud["nombre"] . " " . $solicitud["apellido"]) ?></h3>
                    <p><?= htmlspecialchars($solicitud["profesion"]) ?></p>
                    <p style="font-size:13px; color:var(--text-light);">
                        <?= htmlspecialchars($solicitud["titulo"]) ?>
                    </p>
                </div>
            </div>

            <form method="POST" action="">
                <label style="display:block; font-weight:600; font-size:14px; color:var(--text); margin-bottom:8px;">
                    ¿Cómo calificas este servicio?
                </label>
                <div class="stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="puntuacion" id="star<?= $i ?>" value="<?= $i ?>" required <?= ($_POST['puntuacion'] ?? 0) == $i ? 'checked' : '' ?>>
                        <label for="star<?= $i ?>"><?= $i ?> ⭐</label>
                    <?php endfor; ?>
                </div>

                <div class="form-group">
                    <label>Comentario (opcional)</label>
                    <textarea name="comentario" placeholder="Cuéntanos tu experiencia con este profesional..."><?= htmlspecialchars($_POST['comentario'] ?? '') ?></textarea>
                </div>

                <div class="actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-star"></i> Enviar calificación
                    </button>
                    <a href="client/mis_solicitudes.php" class="btn-secondary">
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