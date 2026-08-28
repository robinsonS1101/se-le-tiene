<?php
// actualizar_password.php
require_once "config/conexion.php";

// La nueva contraseña
$password = "123456";
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Actualizar la contraseña para el profesional
$email = "xilojos731@prodbits.com";

$sql = "UPDATE usuarios SET password = ? WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $password_hash, $email);

if ($stmt->execute()) {
    echo "✅ Contraseña actualizada con éxito!<br>";
    echo "Email: " . $email . "<br>";
    echo "Nueva contraseña: " . $password . "<br>";
    echo "Hash: " . $password_hash . "<br>";
    echo "<br><a href='/se-le-tiene/auth/login.php'>Ir al login</a>";
} else {
    echo "❌ Error al actualizar: " . $conn->error;
}

$stmt->close();
$conn->close();
?>