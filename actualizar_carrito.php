<?php
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_carrito = (int)$_POST['id_carrito'];
    $cantidad = (int)$_POST['cantidad'];

    if ($cantidad >= 1) {
        $sql_update = "UPDATE carrito SET cantidad = $cantidad WHERE id_carrito = $id_carrito";
        if ($conn->query($sql_update)) {
            echo json_encode(["success" => true, "message" => "Producto actualizado correctamente"]);
        } else {
            echo json_encode(["success" => false, "message" => "Error al actualizar el producto"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "La cantidad debe ser mayor o igual a 1"]);
    }
    exit();
}

?>
