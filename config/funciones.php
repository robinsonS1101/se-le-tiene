<?php
// config/funciones.php
// Funciones auxiliares para toda la plataforma

/**
 * Redirige a una URL específica
 */
function redirigir($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Verifica si el usuario está logueado
 */
function esta_logueado() {
    return isset($_SESSION["usuario_id"]);
}

/**
 * Verifica si el usuario tiene un rol específico
 */
function tiene_rol($rol) {
    return isset($_SESSION["rol"]) && $_SESSION["rol"] == $rol;
}

/**
 * Genera un token CSRF para seguridad
 */
function generar_token_csrf() {
    if (!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

/**
 * Verifica el token CSRF
 */
function verificar_token_csrf($token) {
    return isset($_SESSION["csrf_token"]) && $_SESSION["csrf_token"] === $token;
}

/**
 * Sanitiza entrada de usuario
 */
function sanitizar($input) {
    if (is_array($input)) {
        return array_map('sanitizar', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Muestra mensaje de alerta
 */
function mostrar_alerta($tipo, $mensaje) {
    $clases = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    $clase = $clases[$tipo] ?? 'alert-info';
    return "<div class='alert $clase'>$mensaje</div>";
}

/**
 * Valida un correo electrónico
 */
function validar_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Obtiene la IP del usuario
 */
function obtener_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Verifica si el usuario es admin
 */
function es_admin() {
    return tiene_rol("admin");
}

/**
 * Verifica si el usuario es profesional
 */
function es_profesional() {
    return tiene_rol("profesional");
}

/**
 * Verifica si el usuario es cliente
 */
function es_cliente() {
    return tiene_rol("cliente");
}

/**
 * Obtiene el ID del usuario actual
 */
function obtener_usuario_id() {
    return $_SESSION["usuario_id"] ?? null;
}

/**
 * Obtiene el nombre del usuario actual
 */
function obtener_nombre_usuario() {
    return $_SESSION["nombre"] ?? "Usuario";
}

/**
 * Genera una contraseña aleatoria
 */
function generar_contraseña($longitud = 8) {
    $caracteres = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=';
    return substr(str_shuffle($caracteres), 0, $longitud);
}

/**
 * Formatea un precio en pesos colombianos
 */
function formato_precio($precio) {
    return '$ ' . number_format((float)$precio, 0, ',', '.');
}

/**
 * Obtiene la URL base del sistema
 */
function obtener_url_base() {
    $protocolo = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $ruta = dirname($_SERVER['SCRIPT_NAME']);
    return $protocolo . '://' . $host . $ruta;
}

/**
 * Verifica si hay sesión activa y redirige según rol
 */
function verificar_acceso($rol_requerido = null) {
    if (!esta_logueado()) {
        redirigir("auth/login.php");
    }
    
    if ($rol_requerido && !tiene_rol($rol_requerido)) {
        redirigir("index.php");
    }
}

/**
 * Obtiene la URL de la página actual
 */
function obtener_url_actual() {
    $protocolo = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocolo . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Crea un slug a partir de un texto
 */
function crear_slug($texto) {
    $texto = strtolower($texto);
    $texto = preg_replace('/[^a-z0-9-]/', '-', $texto);
    $texto = preg_replace('/-+/', '-', $texto);
    return trim($texto, '-');
}

/**
 * Verifica si un string es JSON válido
 */
function es_json($string) {
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

/**
 * Obtiene la fecha actual en formato MySQL
 */
function fecha_actual() {
    return date('Y-m-d H:i:s');
}

/**
 * Valida que una fecha sea válida
 */
function validar_fecha($fecha, $formato = 'Y-m-d H:i:s') {
    $d = DateTime::createFromFormat($formato, $fecha);
    return $d && $d->format($formato) === $fecha;
}

/**
 * Convierte fecha MySQL a fecha legible
 */
function formatear_fecha($fecha_mysql) {
    $timestamp = strtotime($fecha_mysql);
    return date('d/m/Y H:i', $timestamp);
}

/**
 * Verifica si el usuario está autenticado y tiene el rol requerido
 */
function autenticar($rol = null) {
    session_start();
    
    if (!isset($_SESSION['usuario_id'])) {
        redirigir('auth/login.php');
    }
    
    if ($rol && $_SESSION['rol'] !== $rol) {
        redirigir('index.php');
    }
}

/**
 * Obtiene el rol del usuario actual
 */
function obtener_rol() {
    return $_SESSION['rol'] ?? null;
}
?>