<?php
include 'conexion.php'; // Conexión a la base de datos

// Consultar la cantidad total de productos en el carrito
$sql = "SELECT SUM(cantidad) AS total FROM carrito";
$result = $conn->query($sql);
$total = 0;

if ($result && $row = $result->fetch_assoc()) {
    $total = $row['total'] ?: 0;
}

// Devolver el resultado como JSON
header('Content-Type: application/json');
echo json_encode(['total' => $total]);
?>