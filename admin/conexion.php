<?php
// Archivo de conexión: conexion.php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "papeleria";

$conn = new mysqli($host, $user, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// La conexión está lista
?>
