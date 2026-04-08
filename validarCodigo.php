<?php
session_start();
include 'conexion.php';

// Capturar la clave de acceso
$clave_acceso = $_POST['clave_acceso'] ?? '';

// Verificar si la clave de acceso es válida
$sql = "SELECT * FROM claves_acceso WHERE clave = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $clave_acceso);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Código válido
    echo json_encode(["status" => "success"]);
} else {
    // Código inválido
    echo json_encode(["status" => "error", "message" => "Código de acceso inválido."]);
}
