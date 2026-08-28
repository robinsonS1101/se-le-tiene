<?php
// config/conexion.php
$host = "localhost";
$user = "root";
$password = "";
$database = "se_le_tiene";

// Crear la conexión
$conn = new mysqli($host, $user, $password, $database);

// Verificar la conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Configurar charset para evitar problemas con caracteres especiales
$conn->set_charset("utf8mb4");

// Opcional: Descomentar para depuración
// echo "Conexión exitosa a la base de datos";
?>