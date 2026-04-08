<?php
include 'conexion.php'; // Conexión a la base de datos

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = (int)$_POST['id_producto'];

    // Consulta para obtener el precio correcto (oferta o normal)
    $sql_precio = "SELECT precio_oferta, precio FROM productos WHERE id_producto = $id_producto";
    $result_precio = $conn->query($sql_precio);

    if ($result_precio && $row_precio = $result_precio->fetch_assoc()) {
        // Usar el precio de oferta si existe; de lo contrario, el precio normal
        $precio_correcto = $row_precio['precio_oferta'] > 0 ? $row_precio['precio_oferta'] : $row_precio['precio'];

        // Verificar si el producto ya está en el carrito
        $sql_check = "SELECT * FROM carrito WHERE id_producto = $id_producto";
        $result_check = $conn->query($sql_check);

        if ($result_check && $result_check->num_rows > 0) {
            // Si ya está en el carrito, aumentar la cantidad
            $sql_update = "UPDATE carrito SET cantidad = cantidad + 1 WHERE id_producto = $id_producto";
            $conn->query($sql_update);
        } else {
            // Si no está en el carrito, agregarlo con cantidad = 1
            $sql_insert = "INSERT INTO carrito (id_producto, cantidad) VALUES ($id_producto, 1)";
            $conn->query($sql_insert);
        }
    }

    // Redirigir a la página anterior (donde estaba el usuario)
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit();
}
?>
