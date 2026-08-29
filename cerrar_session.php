<?php
session_start();

// Guardar el toast en una variable ANTES de destruir la sesión
$mensaje_toast = '👋 Has cerrado sesión correctamente.';
$tipo_toast = 'info';
$duracion_toast = 3000;

// Destruir la sesión
session_destroy();

// Iniciar una nueva sesión para guardar el toast
session_start();
require_once "includes/toast_functions.php";
agregar_toast($mensaje_toast, $tipo_toast, $duracion_toast);

// Redirigir al login
header("Location: login.php");
exit();
?>