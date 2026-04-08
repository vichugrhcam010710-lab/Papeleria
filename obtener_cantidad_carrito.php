<?php
// Guardar como obtener_cantidad_carrito.php
include 'conexion.php';

// Inicializar la cantidad total de productos
$total_items = 0;

try {
    // Consultar la cantidad total de productos en el carrito
    $sql = "SELECT SUM(cantidad) as total FROM carrito";
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        // Validar el resultado para evitar inconsistencias
        $total_items = isset($row['total']) && is_numeric($row['total']) ? (int)$row['total'] : 0;
    }
} catch (Exception $e) {
    // Registrar errores en el servidor para su depuración
    error_log("Error al obtener la cantidad de productos en el carrito: " . $e->getMessage());
}

// Establecer el encabezado para contenido JSON
header('Content-Type: application/json');

// Devolver la cantidad total de productos como JSON
echo json_encode(['total_items' => $total_items]);
?>
