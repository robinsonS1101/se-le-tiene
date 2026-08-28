<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Incluir sistema de toasts
require_once __DIR__ . '/toast.php';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Se Le Tiene</title>
    <style>
        /* ==========================================
            RESPONSIVE MEJORADO
            ========================================== */
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                background: #f1f5f9;
                color: #0f172a;
                line-height: 1.6;
                -webkit-font-smoothing: antialiased;
                min-height: 100vh;
                position: relative;
                overflow-x: hidden;
            }

            /* Glassmorphism para tarjetas */
            .card-glass {
                background: rgba(255, 255, 255, 0.80);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.20);
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.04);
            }

            /* Scrollbar personalizada */
            ::-webkit-scrollbar {
                width: 6px;
                height: 6px;
            }

            ::-webkit-scrollbar-track {
                background: #f1f5f9;
            }

            ::-webkit-scrollbar-thumb {
                background: #3b82f6;
                border-radius: 10px;
            }

            ::-webkit-scrollbar-thumb:hover {
                background: #2563eb;
            }

            /* Responsive container */
            .container {
                max-width: 1200px;
                margin: 0 auto;
                padding: 24px;
                position: relative;
                z-index: 1;
            }

            @media (max-width: 992px) {
                .container { padding: 20px; }
            }

            @media (max-width: 768px) {
                .container { padding: 16px; }
            }

            @media (max-width: 480px) {
                .container { padding: 12px; }
            }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar {
            background: #0056b3;
            padding: 15px 20px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .navbar .logo {
            font-size: 28px;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }
        .navbar .logo span { color: #ff6b00; }
        .navbar .nav-links {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .navbar .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
            font-size: 15px;
        }
        .navbar .nav-links a:hover {
            background: rgba(255,255,255,0.15);
        }
        .navbar .nav-links .btn-nav {
            background: #ff6b00;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
        }
        .navbar .nav-links .btn-nav:hover {
            background: #e05e00;
        }
        .navbar .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .navbar .user-info span {
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            flex: 1;
            width: 100%;
        }
        .footer {
            background: #1a1a2e;
            color: #aaa;
            padding: 40px 20px 20px;
            margin-top: 40px;
        }
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
        }
        .footer h4 { color: white; margin-bottom: 15px; }
        .footer a {
            color: #aaa;
            text-decoration: none;
            display: block;
            margin: 8px 0;
            transition: color 0.3s;
        }
        .footer a:hover { color: #ff6b00; }
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            margin-top: 20px;
            border-top: 1px solid #333;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
            font-size: 14px;
        }
        @media (max-width: 768px) {
            .navbar { flex-direction: column; text-align: center; }
            .navbar .nav-links { justify-content: center; }
        }

    </style>
</head>
<body>
    <body>
        <!-- ========================================== -->
    <!-- FONDO DE PARTÍCULAS                        -->
    <!-- ========================================== -->
    <?php require_once __DIR__ . '/particles.php'; ?>
    <!-- ========================================== -->
    <!-- ========================================== -->
    <!-- TOAST NOTIFICATIONS                         -->
    <!-- ========================================== -->
    <?php require_once __DIR__ . '/toast.php'; ?>
    <!-- ========================================== -->
         <!-- ========================================== -->
    <!-- MODAL DE CONFIRMACIÓN                       -->
    <!-- ========================================== -->
    <?php require_once __DIR__ . '/modal_confirm.php'; ?>
    <!-- ========================================== -->
    
    <nav class="navbar">
        <!-- ... resto del header ... -->
    <nav class="navbar">
        <a href="/se-le-tiene/index.php" class="logo">Se <span>Le</span> Tiene</a>
        <div class="nav-links">
            <a href="/se-le-tiene/buscar.php">🔍 Buscar</a>
            
            <?php if (isset($_SESSION["usuario_id"])): ?>
                <?php if ($_SESSION["rol"] == "profesional"): ?>
                    <a href="/se-le-tiene/professional/panel.php">📊 Mi panel</a>
                <?php elseif ($_SESSION["rol"] == "cliente"): ?>
                    <a href="/se-le-tiene/client/panel.php">📊 Mi panel</a>
                <?php elseif ($_SESSION["rol"] == "admin"): ?>
                    <a href="/se-le-tiene/admin/panel.php">📊 Admin</a>
                <?php endif; ?>
                
                <span>👋 <?= htmlspecialchars($_SESSION["nombre"] ?? "Usuario") ?></span>
                <a href="/se-le-tiene/cerrar_session.php" class="btn-nav">Cerrar sesión</a>
            <?php else: ?>
                <a href="/se-le-tiene/login.php">Iniciar sesión</a>
                <a href="/se-le-tiene/registro.php" class="btn-nav">Registrarse</a>
            <?php endif; ?>
        </div>
    </nav>