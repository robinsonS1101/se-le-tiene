<?php
// auth/cerrar_session.php
session_start();

// Destruir todas las variables de sesión
$_SESSION = array();

// Destruir la sesión
session_destroy();

// Redirigir al login
header("Location: /se-le-tiene/auth/login.php");
exit();
?>