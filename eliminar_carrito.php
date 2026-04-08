<?php
include 'conexion.php'; // Conexión a la base de datos

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_carrito = (int)$_POST['id_carrito'];

    // Eliminar el producto del carrito
    $sql_delete = "DELETE FROM carrito WHERE id_carrito = $id_carrito";
    if ($conn->query($sql_delete)) {
        header('Location: carrito.php?message=Producto eliminado correctamente');
        exit();
    } else {
        header('Location: carrito.php?message=Error al eliminar el producto');
        exit();
    }
}
?>
