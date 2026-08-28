<?php
require_once "../config/conexion.php";
session_start();

// Solo admin
if (!isset($_SESSION["usuario_id"]) || $_SESSION["rol"] != "admin") {
    header("Location: ../login.php");
    exit();
}

// Incluir funciones de toasts
require_once "../includes/toast_functions.php";

$solicitud_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($solicitud_id <= 0) {
    die("ID de solicitud no válido.");
}

// Obtener datos de la solicitud
$sql = "SELECT 
            s.*,
            u.nombre as cliente_nombre,
            u.apellido as cliente_apellido,
            u.telefono as cliente_telefono,
            u.email as cliente_email,
            p.id as profesional_id,
            p.profesion,
            pu.nombre as prof_nombre,
            pu.apellido as prof_apellido
        FROM solicitudes s
        INNER JOIN usuarios u ON s.cliente_id = u.id
        INNER JOIN profesionales p ON s.profesional_id = p.id
        INNER JOIN usuarios pu ON p.usuario_id = pu.id
        WHERE s.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $solicitud_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Solicitud no encontrada.");
}

$solicitud = $result->fetch_assoc();
$stmt->close();

$error = "";
$exito = "";

// Obtener porcentaje de comisión
$sql = "SELECT valor FROM configuraciones WHERE clave = 'comision_porcentaje'";
$result = $conn->query($sql);
$config = $result->fetch_assoc();
$comision_porcentaje = (float)($config["valor"] ?? 10);

// Procesar acción
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST["accion"] ?? "";
    $precio_final = (float)($_POST["precio_final"] ?? 0);
    
    if ($accion == "aprobar") {
        if ($precio_final <= 0) {
            $error = "El precio final debe ser mayor a 0.";
        } else {
            // Calcular comisión
            $comision = ($precio_final * $comision_porcentaje) / 100;
            $monto_profesional = $precio_final - $comision;
            
            // Actualizar solicitud
            $sql = "UPDATE solicitudes SET 
                        estado = 'aprobada_admin', 
                        precio_acordado = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("di", $precio_final, $solicitud_id);
            
            if ($stmt->execute()) {
                // Registrar comisión
                $sql = "INSERT INTO comisiones 
                        (solicitud_id, profesional_id, cliente_id, monto_total, comision, monto_profesional, porcentaje_comision, estado) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    "iiidddd",
                    $solicitud_id,
                    $solicitud["profesional_id"],
                    $solicitud["cliente_id"],
                    $precio_final,
                    $comision,
                    $monto_profesional,
                    $comision_porcentaje
                );
                
                if ($stmt->execute()) {
                    $comision_id = $conn->insert_id;
                    
                    // Registrar ingreso de la plataforma
                    $sql = "INSERT INTO ingresos_plataforma (comision_id, monto, descripcion, estado) 
                            VALUES (?, ?, 'Comisión por servicio', 'registrado')";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("id", $comision_id, $comision);
                    $stmt->execute();
                    $stmt->close();
                    
                    // ==========================================
                    // TOAST DE APROBACIÓN
                    // ==========================================
                    $mensaje_toast = '✅ Solicitud aprobada con éxito.<br>';
                    $mensaje_toast .= '💰 Precio: $' . number_format($precio_final, 0) . ' | ';
                    $mensaje_toast .= 'Comisión: $' . number_format($comision, 0);
                    agregar_toast($mensaje_toast, 'success', 5000);
                    // ==========================================
                    
                    header("Location: panel.php");
                    exit();
                } else {
                    $error = "Error al registrar comisión: " . $conn->error;
                }
            } else {
                $error = "Error al aprobar: " . $conn->error;
            }
        }
        
    } elseif ($accion == "rechazar") {
        $sql = "UPDATE solicitudes SET estado = 'cancelada' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $solicitud_id);
        
        if ($stmt->execute()) {
            // ==========================================
            // TOAST DE RECHAZO
            // ==========================================
            agregar_toast('❌ Solicitud rechazada.', 'warning', 4000);
            // ==========================================
            header("Location: panel.php");
            exit();
        } else {
            $error = "Error al rechazar: " . $conn->error;
        }
        $stmt->close();
    }
}

$nombre_completo = $_SESSION["nombre"] ?? "Admin";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "A", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aprobar solicitud - Se Le Tiene</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        }
        .container { max-width: 720px; margin: 0 auto; padding: 24px; }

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
        }
        .card h1 {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
        }
        .card .subtitle {
            color: var(--text-secondary);
            font-size: 15px;
            margin: 4px 0 24px;
        }

        .info-box {
            background: #eff6ff;
            padding: 18px 22px;
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--secondary);
            margin-bottom: 24px;
        }
        .info-box p { margin: 4px 0; color: var(--text); }
        .info-box p strong { color: var(--secondary); }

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

        .resumen-comision {
            background: #f0fdf4;
            padding: 16px 20px;
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--success);
            margin: 16px 0 24px;
        }
        .resumen-comision p { margin: 4px 0; font-size: 14px; }

        .btn {
            padding: 12px 28px;
            border-radius: var(--radius-sm);
            border: none;
            font-size: 15px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-success { background: var(--success); color: white; }
        .btn-success:hover { background: #059669; transform: scale(1.01); }
        .btn-danger { background: var(--danger); color: white; }
        .btn-danger:hover { background: #dc2626; transform: scale(1.01); }
        .btn-secondary { background: var(--text-light); color: white; text-decoration: none; }
        .btn-secondary:hover { background: var(--text-secondary); }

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

        .precio-box {
            background: #fef3c7;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            margin: 12px 0 16px;
            border-left: 4px solid var(--accent);
        }
        .precio-box strong { color: #92400e; }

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

            .card { padding: 24px 20px; }
            .actions { flex-direction: column; }
            .btn { width: 100%; justify-content: center; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .card { padding: 20px 16px; }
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
            <a href="/se-le-tiene/admin/panel.php"><i class="fas fa-crown"></i> Dashboard</a>
            <a href="/se-le-tiene/admin/profesionales.php"><i class="fas fa-users"></i> Profesionales</a>
            <a href="/se-le-tiene/admin/comisiones.php"><i class="fas fa-coins"></i> Comisiones</a>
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

        <h1><i class="fas fa-check-double" style="color:var(--secondary);"></i> Aprobar Solicitud</h1>
        <p class="subtitle">Revisa los detalles y aprueba o rechaza esta solicitud</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= nl2br($exito) ?>
                <br><br>
                <a href="panel.php" class="btn btn-secondary" style="display:inline-block; padding:10px 24px;">
                    <i class="fas fa-arrow-left"></i> Volver al panel
                </a>
            </div>
        <?php else: ?>

            <!-- Información -->
            <div class="info-box">
                <p><strong>Título:</strong> <?= htmlspecialchars($solicitud["titulo"]) ?></p>
                <p><strong>Cliente:</strong> <?= htmlspecialchars($solicitud["cliente_nombre"] . " " . $solicitud["cliente_apellido"]) ?></p>
                <p><strong>Profesional:</strong> <?= htmlspecialchars($solicitud["prof_nombre"] . " " . $solicitud["prof_apellido"]) ?> (<?= htmlspecialchars($solicitud["profesion"]) ?>)</p>
                <p><strong>Descripción:</strong> <?= nl2br(htmlspecialchars($solicitud["descripcion"])) ?></p>
                <?php if (!empty($solicitud["ciudad"])): ?>
                    <p><strong>📍 Ubicación:</strong> <?= htmlspecialchars($solicitud["ciudad"]) ?>
                    <?php if (!empty($solicitud["direccion"])): ?>
                        - <?= htmlspecialchars($solicitud["direccion"]) ?>
                    <?php endif; ?>
                    </p>
                <?php endif; ?>
                <p><strong>📞 Teléfono cliente:</strong> <?= htmlspecialchars($solicitud["cliente_telefono"] ?? "No especificado") ?></p>
                <p><strong>📧 Email cliente:</strong> <?= htmlspecialchars($solicitud["cliente_email"]) ?></p>
            </div>

            <?php if (!empty($solicitud["presupuesto"]) && $solicitud["presupuesto"] > 0): ?>
                <div class="precio-box">
                    <strong>💰 Presupuesto sugerido por el cliente:</strong> 
                    $<?= number_format((float)$solicitud["presupuesto"], 0) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="formAprobar">
                <div class="form-group">
                    <label>💰 Precio final del servicio (COP) <span style="color:var(--danger);">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-tag"></i>
                        <input type="number" name="precio_final" 
                               value="<?= $solicitud["presupuesto"] ?? 0 ?>" 
                               min="0" step="1000" required
                               id="precioFinal">
                    </div>
                    <small style="color:var(--text-light); font-size:13px;">
                        Este es el precio que cobrarás al cliente. Tu comisión (<?= $comision_porcentaje ?>%) se calculará automáticamente.
                    </small>
                </div>

                <div class="resumen-comision" id="resumenComision">
                    <p>📊 <strong>Resumen de comisión:</strong></p>
                    <p>🔹 Precio final: <strong id="precioMostrar">$0</strong></p>
                    <p>🔹 Comisión (<?= $comision_porcentaje ?>%): <strong id="comisionMostrar">$0</strong></p>
                    <p>🔹 Profesional recibe: <strong id="profesionalMostrar">$0</strong></p>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-success" onclick="confirmarAprobacion(event)">
                        <i class="fas fa-check"></i> Aprobar
                    </button>
                    <button type="button" class="btn btn-danger" onclick="confirmarRechazo(event)">
                        <i class="fas fa-times"></i> Rechazar
                    </button>
                    <a href="panel.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Cancelar
                    </a>
                </div>
            </form>

            <script>
                document.getElementById('precioFinal').addEventListener('input', function() {
                    const precio = parseFloat(this.value) || 0;
                    const comision = precio * <?= $comision_porcentaje / 100 ?>;
                    const profesional = precio - comision;
                    
                    document.getElementById('precioMostrar').textContent = '$' + precio.toLocaleString();
                    document.getElementById('comisionMostrar').textContent = '$' + comision.toLocaleString();
                    document.getElementById('profesionalMostrar').textContent = '$' + profesional.toLocaleString();
                });
                document.getElementById('precioFinal').dispatchEvent(new Event('input'));
                
                // ==========================================
                // FUNCIONES DE CONFIRMACIÓN CON MODAL
                // ==========================================
                
                function confirmarAprobacion(event) {
                    event.preventDefault();
                    
                    const precio = document.getElementById('precioFinal').value;
                    if (!precio || parseInt(precio) <= 0) {
                        toast.error('⚠️ Por favor, ingresa un precio válido.');
                        return false;
                    }
                    
                    confirmModal({
                        title: '✅ Aprobar solicitud',
                        message: '¿Deseas aprobar esta solicitud con un precio de <strong>$' + parseInt(precio).toLocaleString() + '</strong>? Se generará una comisión del <?= $comision_porcentaje ?>% para la plataforma.',
                        icon: '✅',
                        type: 'success',
                        confirmText: 'Aprobar'
                    }).then(() => {
                        const form = document.getElementById('formAprobar');
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'accion';
                        input.value = 'aprobar';
                        form.appendChild(input);
                        form.submit();
                    }).catch(() => {});
                    return false;
                }
                
                function confirmarRechazo(event) {
                    event.preventDefault();
                    
                    confirmModal({
                        title: '❌ Rechazar solicitud',
                        message: '¿Estás seguro de rechazar esta solicitud? El cliente y el profesional serán notificados.',
                        icon: '❌',
                        type: 'danger',
                        confirmText: 'Rechazar'
                    }).then(() => {
                        const form = document.getElementById('formAprobar');
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'accion';
                        input.value = 'rechazar';
                        form.appendChild(input);
                        form.submit();
                    }).catch(() => {});
                    return false;
                }
            </script>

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