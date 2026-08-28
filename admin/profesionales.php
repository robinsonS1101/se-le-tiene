<?php
session_start();

if (!isset($_SESSION["usuario_id"]) || $_SESSION["rol"] != "admin") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/conexion.php";
require_once "../includes/toast_functions.php";

// ==========================================
// PROCESAR ACCIONES
// ==========================================

// Verificar profesional
if (isset($_GET["verificar"]) && isset($_GET["id"])) {
    $id = (int)$_GET["id"];
    $sql = "UPDATE profesionales SET verificado = 1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        agregar_toast('✅ Profesional verificado con éxito.', 'success', 4000);
    } else {
        agregar_toast('❌ Error al verificar.', 'error', 4000);
    }
    $stmt->close();
    header("Location: profesionales.php");
    exit();
}

// Desverificar profesional
if (isset($_GET["desverificar"]) && isset($_GET["id"])) {
    $id = (int)$_GET["id"];
    $sql = "UPDATE profesionales SET verificado = 0 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        agregar_toast('⚠️ Profesional desverificado.', 'warning', 4000);
    } else {
        agregar_toast('❌ Error al desverificar.', 'error', 4000);
    }
    $stmt->close();
    header("Location: profesionales.php");
    exit();
}

// Eliminar profesional
if (isset($_GET["eliminar"]) && isset($_GET["id"])) {
    $id = (int)$_GET["id"];
    $sql = "DELETE FROM profesionales WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        agregar_toast('❌ Profesional eliminado.', 'error', 4000);
    } else {
        agregar_toast('❌ Error al eliminar.', 'error', 4000);
    }
    $stmt->close();
    header("Location: profesionales.php");
    exit();
}

// ==========================================
// OBTENER DATOS
// ==========================================

$sql = "SELECT p.*, 
        u.nombre, u.apellido, u.email, u.telefono, u.ciudad, u.departamento, u.fecha_registro
        FROM profesionales p
        INNER JOIN usuarios u ON p.usuario_id = u.id
        ORDER BY u.fecha_registro DESC";
$result = $conn->query($sql);
$profesionales = [];
while ($row = $result->fetch_assoc()) {
    $profesionales[] = $row;
}

$nombre_completo = $_SESSION["nombre"] ?? "Admin";
$inicial = strtoupper(substr($_SESSION["nombre"] ?? "A", 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profesionales - Admin</title>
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
        .container { max-width: 1200px; margin: 0 auto; padding: 24px; }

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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 28px 0 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-header h1 {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
        }
        .page-header a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .page-header a:hover { color: var(--secondary-dark); }

        .card {
            background: var(--card);
            padding: 24px 28px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            overflow-x: auto;
        }
        .card table { width: 100%; border-collapse: collapse; }
        .card td, .card th { padding: 12px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .card th { 
            font-weight: 600; 
            color: var(--text-secondary); 
            font-size: 13px; 
            text-transform: uppercase; 
            letter-spacing: 0.3px; 
        }
        .card tr:last-child td { border-bottom: none; }
        .card .badge {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-verificado { background: #d1fae5; color: #065f46; }
        .badge-no-verificado { background: #fee2e2; color: #991b1b; }
        .badge-activo { background: #dbeafe; color: #1e40af; }
        .badge-inactivo { background: #fee2e2; color: #991b1b; }

        .btn-sm {
            padding: 4px 14px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: var(--transition);
            display: inline-block;
            border: none;
            cursor: pointer;
            margin: 2px;
        }
        .btn-success-sm { background: var(--success); color: white; }
        .btn-success-sm:hover { background: #059669; transform: scale(1.02); }
        .btn-warning-sm { background: var(--accent); color: white; }
        .btn-warning-sm:hover { background: #d97706; transform: scale(1.02); }
        .btn-danger-sm { background: var(--danger); color: white; }
        .btn-danger-sm:hover { background: #dc2626; transform: scale(1.02); }

        .text-center { text-align: center; }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-light);
        }
        .empty-state .icon { font-size: 48px; margin-bottom: 16px; display: block; }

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

            .card { padding: 16px; }
            .card table { font-size: 13px; }
            .card td, .card th { padding: 8px 4px; }
            .btn-sm { font-size: 11px; padding: 3px 10px; }
        }

        @media (max-width: 480px) {
            .header { padding: 0 16px; }
            .container { padding: 16px; }
            .card { padding: 12px; }
            .page-header h1 { font-size: 20px; }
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

    <div class="page-header">
        <h1><i class="fas fa-users" style="color:var(--secondary);"></i> Gestionar Profesionales</h1>
        <a href="panel.php"><i class="fas fa-arrow-left"></i> Volver al panel</a>
    </div>

    <div class="card">
        <?php if (count($profesionales) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Profesión</th>
                        <th>Contacto</th>
                        <th>Calificación</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($profesionales as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nombre'] . " " . $p['apellido']) ?></strong>
                                <br>
                                <span style="font-size:12px; color:var(--text-light);">ID: #<?= $p['id'] ?></span>
                            </td>
                            <td><?= htmlspecialchars($p['profesion']) ?></td>
                            <td>
                                <?= htmlspecialchars($p['email']) ?><br>
                                <span style="font-size:12px; color:var(--text-light);"><?= htmlspecialchars($p['telefono'] ?? 'Sin teléfono') ?></span>
                            </td>
                            <td>
                                ⭐ <?= number_format((float)$p['calificacion'], 1) ?>
                                <br>
                                <span style="font-size:12px; color:var(--text-light);"><?= $p['trabajos_realizados'] ?? 0 ?> trabajos</span>
                            </td>
                            <td>
                                <?php if ($p['verificado']): ?>
                                    <span class="badge badge-verificado">✅ Verificado</span>
                                <?php else: ?>
                                    <span class="badge badge-no-verificado">⏳ Sin verificar</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                <?php if ($p['verificado']): ?>
                                    <a href="#" class="btn-sm btn-warning-sm" onclick="confirmarDesverificar(<?= $p['id'] ?>, '<?= addslashes($p['nombre'] . ' ' . $p['apellido']) ?>')">
                                        ⚠️ Desverificar
                                    </a>
                                <?php else: ?>
                                    <a href="#" class="btn-sm btn-success-sm" onclick="confirmarVerificar(<?= $p['id'] ?>, '<?= addslashes($p['nombre'] . ' ' . $p['apellido']) ?>')">
                                        ✅ Verificar
                                    </a>
                                <?php endif; ?>
                                <a href="#" class="btn-sm btn-danger-sm" onclick="confirmarEliminar(<?= $p['id'] ?>, '<?= addslashes($p['nombre'] . ' ' . $p['apellido']) ?>')">
                                    🗑️ Eliminar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="icon">👨‍🔧</span>
                <h3>No hay profesionales registrados</h3>
                <p>Los profesionales aparecerán aquí cuando se registren.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    // ==========================================
    // FUNCIONES DE CONFIRMACIÓN CON MODAL
    // ==========================================
    
        function confirmarVerificar(id, nombre) {
            confirmModal({
                title: '✅ Verificar profesional',
                message: '¿Deseas verificar a <strong>' + nombre + '</strong>? Esto le dará mayor visibilidad y confianza a los clientes.',
                icon: '✅',
                type: 'success',
                confirmText: 'Verificar'
            }).then(() => {
                window.location.href = '?verificar=1&id=' + id;
            }).catch(() => {});
            return false;
        }

        function confirmarDesverificar(id, nombre) {
            confirmModal({
                title: '⚠️ Desverificar profesional',
                message: '¿Deseas desverificar a <strong>' + nombre + '</strong>? Perderá su distintivo de verificado y su visibilidad disminuirá.',
                icon: '⚠️',
                type: 'warning',
                confirmText: 'Desverificar'
            }).then(() => {
                window.location.href = '?desverificar=1&id=' + id;
            }).catch(() => {});
            return false;
        }

        function confirmarEliminar(id, nombre) {
            confirmModal({
                title: '🗑️ Eliminar profesional',
                message: '¿Estás seguro de eliminar a <strong>' + nombre + '</strong>? Esta acción no se puede deshacer y se perderán todos sus datos.',
                icon: '🗑️',
                type: 'danger',
                confirmText: 'Eliminar'
            }).then(() => {
                window.location.href = '?eliminar=1&id=' + id;
            }).catch(() => {});
            return false;
        }
</script>

<script>
    document.getElementById('mobileToggle').addEventListener('click', function() {
        document.getElementById('navLinks').classList.toggle('open');
    });
</script>

</body>
</html>