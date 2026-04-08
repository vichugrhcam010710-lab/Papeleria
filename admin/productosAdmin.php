<?php
// Incluir archivo de conexión
include("conexion.php");

// Iniciar sesión si no está iniciada
session_start();

// Procesar formularios
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Procesar eliminación
    if (isset($_POST['delete_id'])) {
        $id = intval($_POST['delete_id']);

        // Verificar si el producto está relacionado con ventas
        $check_ventas = $conn->query("SELECT COUNT(*) as total FROM ventas WHERE id_producto = $id");
        $ventas_relacionadas = $check_ventas->fetch_assoc()['total'];

        if ($ventas_relacionadas > 0) {
            // El producto tiene ventas relacionadas
            $error = "No se puede eliminar el producto porque tiene " . $ventas_relacionadas . " venta(s) asociada(s). Para mantener la integridad de los registros históricos, los productos vendidos no pueden ser eliminados.";
        } else {
            // No hay ventas relacionadas, proceder con la eliminación
            $sql = "DELETE FROM productos WHERE id_producto = $id";
            if ($conn->query($sql) === TRUE) {
                $mensaje = "Producto eliminado correctamente";
            } else {
                $error = "Error al eliminar: " . $conn->error;
            }
        }
    }

    // Procesar agregar/editar producto
    if (isset($_POST['submit_producto'])) {
        $id = $_POST['id_producto'] ?? '';
        $nombre = $conn->real_escape_string($_POST['nombre_producto']);
        $descripcion = $conn->real_escape_string($_POST['descripcion']);
        $precio = floatval($_POST['precio']);
        $en_oferta = isset($_POST['en_oferta']) ? 1 : 0;
        $precio_oferta = $en_oferta ? floatval($_POST['precio_oferta']) : null;
        $id_categoria = intval($_POST['id_categoria']);
        $id_subcategoria = intval($_POST['id_subcategoria']);
        $es_popular = isset($_POST['es_popular']) ? 1 : 0;
        $es_popular = isset($_POST['es_popular']) ? 1 : 0;
        $activo = isset($_POST['activo']) ? 1 : 0;  // Añadir esta línea        

        // Verificar límite de productos populares cuando se intenta marcar como popular
        if (isset($_POST['submit_producto'])) {
            $es_popular = isset($_POST['es_popular']) ? 1 : 0;

            if ($es_popular) {
                // Verificar cuántos productos populares hay actualmente (excluyendo el actual si es edición)
                $id_actual = isset($_POST['id_producto']) ? (int) $_POST['id_producto'] : 0;

                $query = "SELECT COUNT(*) as total FROM productos WHERE es_popular = 1";
                if ($id_actual > 0) {
                    $query .= " AND id_producto != $id_actual";
                }

                $result = $conn->query($query);
                $row = $result->fetch_assoc();

                if ($row['total'] >= 4) {
                    $error = "Solo se permiten 4 productos populares. Desmarque otro producto primero.";
                    $es_popular = 0; // Resetear a 0 para no marcarlo como popular
                }
            }
        }

        // Manejo de imagen
        $imagen = "";
        if ($_FILES['imagen']['size'] > 0) {
            $target_dir = "../imagenes/productos/";
            $file_name = basename($_FILES["imagen"]["name"]);
            $target_file = $target_dir . $file_name;
            $uploadOk = 1;
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            // Verificar si es una imagen real
            $check = getimagesize($_FILES["imagen"]["tmp_name"]);
            if ($check !== false) {
                $uploadOk = 1;
            } else {
                $error = "El archivo no es una imagen.";
                $uploadOk = 0;
            }

            // Verificar tamaño
            if ($_FILES["imagen"]["size"] > 5000000) {
                $error = "El archivo es demasiado grande.";
                $uploadOk = 0;
            }

            // Permitir ciertos formatos
            if (
                $imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
                && $imageFileType != "gif" && $imageFileType != "webp"
            ) {
                $error = "Solo se permiten archivos JPG, JPEG, PNG, GIF y WEBP.";
                $uploadOk = 0;
            }

            // Subir archivo si no hay errores
            if ($uploadOk == 1) {
                if (move_uploaded_file($_FILES["imagen"]["tmp_name"], $target_file)) {
                    $imagen = "imagenes/productos/" . $file_name;
                } else {
                    $error = "Hubo un error al subir el archivo.";
                }
            }
        } else if (isset($_POST['imagen_actual'])) {
            $imagen = $_POST['imagen_actual'];
        }

        // Insertar o actualizar en la base de datos
        if (!empty($id)) {
            // Actualizar producto existente
            $sql = "UPDATE productos SET 
                nombre_producto = '$nombre', 
                descripcion = '$descripcion', 
                precio = $precio, 
                en_oferta = $en_oferta, 
                precio_oferta = " . ($precio_oferta ? "$precio_oferta" : "NULL") . ", 
                id_categoria = $id_categoria, 
                id_subcategoria = $id_subcategoria, 
                es_popular = $es_popular,
                activo = $activo";


            // Solo actualizar la imagen si se subió una nueva
            if (!empty($imagen)) {
                $sql .= ", imagen = '$imagen'";
            }

            $sql .= " WHERE id_producto = $id";

            if ($conn->query($sql) === TRUE) {
                $mensaje = "Producto actualizado correctamente";
            } else {
                $error = "Error al actualizar: " . $conn->error;
            }
        } else {
            // Insertar nuevo producto
            if (empty($imagen)) {
                $error = "Debe seleccionar una imagen para el producto";
            } else {
                $sql = "INSERT INTO productos (nombre_producto, descripcion, precio, en_oferta, precio_oferta, imagen, id_categoria, id_subcategoria, es_popular, activo) 
       VALUES ('$nombre', '$descripcion', $precio, $en_oferta, " . ($precio_oferta ? "$precio_oferta" : "NULL") . ", '$imagen', $id_categoria, $id_subcategoria, $es_popular, $activo)";

                if ($conn->query($sql) === TRUE) {
                    $mensaje = "Producto agregado correctamente";
                } else {
                    $error = "Error al agregar: " . $conn->error;
                }
            }
        }
    }
}

// Obtener datos para editar
$producto_edit = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM productos WHERE id_producto = $edit_id");
    if ($result->num_rows > 0) {
        $producto_edit = $result->fetch_assoc();
    }
}

// Consultar categorías para el formulario
$categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre_categoria");

// Consultar subcategorías para el formulario
$subcategorias = $conn->query("SELECT * FROM subcategorias ORDER BY nombre_subcategoria");

// Guardar todas las subcategorías en un array asociativo por categoría
$subcategorias_por_categoria = [];
$subcategorias->data_seek(0);
while ($subcat = $subcategorias->fetch_assoc()) {
    if (!isset($subcategorias_por_categoria[$subcat['id_categoria']])) {
        $subcategorias_por_categoria[$subcat['id_categoria']] = [];
    }
    $subcategorias_por_categoria[$subcat['id_categoria']][] = $subcat;
}

// Consultar productos con nombres de categoría y subcategoría
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$where = '';
if (!empty($search)) {
    $where = " WHERE p.nombre_producto LIKE '%$search%' OR 
               p.descripcion LIKE '%$search%' OR 
               c.nombre_categoria LIKE '%$search%' OR 
               s.nombre_subcategoria LIKE '%$search%'";
}

$sql = "SELECT p.*, c.nombre_categoria, s.nombre_subcategoria 
        FROM productos p
        LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
        LEFT JOIN subcategorias s ON p.id_subcategoria = s.id_subcategoria
        $where
        ORDER BY p.id_producto DESC";
$productos = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos - PAPELERÍA UPEM</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

:root {
    --primary: #3498db;
    --secondary: #c01414;
    --accent: #9b59b6;
    --dark: #34495e;
    --light: #ecf0f1;
    --hover: #2980b9;
}

body {
    background-color: #f5f7fa;
    color: #333;
    min-height: 100vh;
}

.container {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 280px;
    background-color: var(--dark);
    color: white;
    padding: 2rem 0;
    transition: all 0.3s;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
}

.main-content {
    flex: 1;
    padding: 2rem;
    overflow-y: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.logo-container {
    display: flex;
    align-items: center;
    justify-content: center;
    padding-bottom: 2rem;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    margin-bottom: 2rem;
}

.logo {
    font-size: 1.6rem;
    font-weight: 700;
    color: white;
    letter-spacing: 1px;
}

.logo span {
    color: var(--secondary);
}

.menu {
    display: flex;
    flex-direction: column;
    flex: 1;
}

.menu-item {
    padding: 1rem 2rem;
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    display: flex;
    align-items: center;
    transition: all 0.3s;
    font-weight: 500;
    position: relative;
}

.menu-item:hover {
    background-color: rgba(255,255,255,0.1);
    color: white;
}

.menu-item.active {
    background-color: rgba(255,255,255,0.1);
    color: var(--secondary);
    border-left: 4px solid var(--secondary);
}

.menu-item .icon {
    margin-right: 1rem;
    font-size: 1.2rem;
}

.profile {
    margin-top: auto;
    padding: 1.5rem 2rem;
    border-top: 1px solid rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
}

.avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-weight: bold;
}

.user-info {
    display: flex;
    flex-direction: column;
}

.user-name {
    font-weight: 600;
    font-size: 0.9rem;
}

.user-role {
    font-size: 0.8rem;
    color: rgba(255,255,255,0.6);
}

.welcome {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--dark);
}

.date {
    color: #888;
    font-size: 0.9rem;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.dashboard-card {
    background-color: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
    cursor: pointer;
    border: 1px solid rgba(0,0,0,0.05);
    text-decoration: none;
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.1);
}

.card-header {
    padding: 1.5rem;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.card-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
}

.icon-categorias { background: linear-gradient(135deg, #3498db, #2980b9); }
.icon-subcategorias { background: linear-gradient(135deg, #2ecc71, #27ae60); }
.icon-productos { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
.icon-ventas { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.icon-admins { background: linear-gradient(135deg, #f1c40f, #f39c12); }
.icon-salir { background: linear-gradient(135deg, #34495e, #2c3e50); }

.card-title {
    font-weight: 600;
    color: var(--dark);
    font-size: 1.1rem;
}

.card-body {
    padding: 1.5rem;
    flex: 1;
}

.card-description {
    color: #777;
    font-size: 0.9rem;
    line-height: 1.5;
}

.card-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid rgba(0,0,0,0.05);
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

.btn {
    padding: 0.5rem 1rem;
    border-radius: 5px;
    border: none;
    font-weight: 600;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background-color: var(--primary);
    color: white;
}

.btn-primary:hover {
    background-color: var(--hover);
}

.btn-danger {
    background-color: #e74c3c;
    color: white;
}

.btn-danger:hover {
    background-color: #c0392b;
}

.search-container {
    position: relative;
    width: 300px;
}

.search-input {
    width: 100%;
    padding: 0.6rem 1rem 0.6rem 2.5rem;
    border-radius: 8px;
    border: 1px solid #ddd;
    font-size: 0.9rem;
    transition: all 0.3s;
    outline: none;
}

.search-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
}

.search-icon {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #aaa;
}

@media (max-width: 768px) {
    .container {
        flex-direction: column;
    }
    
    .sidebar {
        width: 100%;
        padding: 1rem;
    }
    
    .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .search-container {
        width: 100%;
    }
}


        /* Estilos para el botón flotante */
        .floating-button {
            position: fixed;
            top: 30px; /* Se cambia de bottom a top */
            right: 30px;
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #ff6b6b, #ff3d3d);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 6px 16px rgba(255, 59, 59, 0.4);
            font-size: 24px;
            z-index: 1000;
            transition: all 0.3s ease;
            animation: pulse 2s infinite;
        }
        
        .floating-button:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(255, 59, 59, 0.6);
        }
        
        /* Animación de pulso para hacer el botón más llamativo */
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 59, 59, 0.7);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(255, 59, 59, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(255, 59, 59, 0);
            }
        }
        
        /* Tooltip para el botón flotante */
        .tooltip {
            position: absolute;
            top: -40px;
            right: 0;
            background-color: #333;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            opacity: 0;
            transition: opacity 0.3s;
            white-space: nowrap;
        }
        
        .floating-button-container {
            position: fixed;
            top: 30px; /* Se cambia de bottom a top */
            right: 30px;
        }
        
        .floating-button-container:hover .tooltip {
            opacity: 1;
        }
        
    </style>


    <style>

/* Estilos generales específicos para productos */
.main-content {
    padding: 2rem;
    background-color: #f8f9fb;
}

/* Cabecera y botones de acción */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, #ffffff 0%, #f5f7fa 100%);
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.welcome {
    font-size: 1.8rem;
    font-weight: 700;
    color: #2d3748;
    margin: 0;
}

.date {
    color: #718096;
    font-size: 0.95rem;
    margin-top: 0.3rem;
}

.header-actions {
    display: flex;
    gap: 0.75rem;
}

.btn-primary {
    background: linear-gradient(135deg, #4776E6 0%, #8E54E9 100%);
    color: white;
    border: none;
    padding: 0.75rem 1.25rem;
    border-radius: 8px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(71, 118, 230, 0.2);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(71, 118, 230, 0.3);
}

.btn-primary:active {
    transform: translateY(0);
}

/* Mensajes de alerta */
.mensaje-alerta {
    padding: 1rem;
    margin-bottom: 1.5rem;
    border-radius: 8px;
    animation: fadeIn 0.5s ease;
    display: flex;
    align-items: center;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
}

.mensaje-exito {
    background-color: #ebfbee;
    color: #276749;
    border-left: 4px solid #48bb78;
}

.mensaje-error {
    background-color: #fef2f2;
    color: #c53030;
    border-left: 4px solid #f56565;
}

@keyframes fadeIn {
    0% { opacity: 0; transform: translateY(-10px); }
    100% { opacity: 1; transform: translateY(0); }
}

/* Barra de búsqueda y filtros */
.search-filters-container {
    margin-bottom: 1.75rem;
    background: #ffffff;
    padding: 1rem;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
}

.search-product {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.search-input-container {
    flex-grow: 1;
    position: relative;
}

.search-input-container i {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #a0aec0;
}

.search-input-container input {
    width: 100%;
    padding: 0.875rem 1rem 0.875rem 2.5rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.2s ease;
    background-color: #f8fafc;
}

.search-input-container input:focus {
    outline: none;
    border-color: #4776E6;
    box-shadow: 0 0 0 3px rgba(71, 118, 230, 0.15);
    background-color: #ffffff;
}

.btn-search {
    background-color: #4776E6;
    color: white;
    border: none;
    padding: 0.875rem 1.25rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-search:hover {
    background-color: #3b67c7;
}

.btn-secondary {
    background-color: #e2e8f0;
    color: #4a5568;
    border: none;
    padding: 0.875rem 1.25rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-secondary:hover {
    background-color: #cbd5e0;
}

/* Cuadrícula de productos */
.productos-grid-container {
    background-color: #ffffff;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
}

.productos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.producto-card {
    background: #ffffff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    border: 1px solid #f0f0f0;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.producto-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.producto-img-container {
    height: 200px;
    overflow: hidden;
    position: relative;
    background-color: #f8fafc;
}

.producto-img-container img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform 0.3s ease;
}

.producto-card:hover .producto-img-container img {
    transform: scale(1.05);
}

.badge-popular {
    position: absolute;
    top: 12px;
    right: 12px;
    background: linear-gradient(135deg, #ff9f43 0%, #ff7e5f 100%);
    color: white;
    padding: 0.35rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    box-shadow: 0 2px 5px rgba(255, 126, 95, 0.3);
    z-index: 1;
}

.no-img {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #a0aec0;
    font-style: italic;
    background-color: #f1f5f9;
}

.producto-info {
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    height: 100%;
}



.categoria {
    font-size: 0.9rem;
    color: #718096;
    margin: 0 0 0.75rem 0;
}

.precio-container {
    margin-bottom: 1rem;
    display: flex;
    align-items: baseline;
    gap: 0.5rem;
}

.precio {
    font-size: 1.25rem;
    font-weight: 700;
    color: #2d3748;
}

.precio-original {
    font-size: 1rem;
    color: #a0aec0;
    text-decoration: line-through;
}

.precio-oferta {
    font-size: 1.25rem;
    font-weight: 700;
    color: #e53e3e;
}

.producto-actions {
    margin-top: auto;
    display: flex;
    gap: 0.5rem;
}

.btn-edit {
    flex: 1;
    background-color: #edf2f7;
    color: #4a5568;
    border: none;
    padding: 0.65rem;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
}

.btn-edit:hover {
    background-color: #e2e8f0;
    color: #2d3748;
}

.btn-delete {
    flex: 1;
    background-color: #fff5f5;
    color: #c53030;
    border: none;
    padding: 0.65rem;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
}

.btn-delete:hover {
    background-color: #fed7d7;
}

/* Estado sin productos */
.no-productos {
    padding: 3rem 1rem;
    text-align: center;
    color: #718096;
}

.no-productos i {
    font-size: 3.5rem;
    color: #cbd5e0;
    margin-bottom: 1rem;
    display: block;
}

.no-productos p {
    font-size: 1.1rem;
    margin-bottom: 1.5rem;
}

/* Modales */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
    animation: fadeInModal 0.3s ease;
}

@keyframes fadeInModal {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: #ffffff;
    margin: 2rem auto;
    width: 80%;
    max-width: 900px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    animation: slideInModal 0.3s ease;
    overflow: hidden;
}

.modal-small {
    max-width: 500px;
}

@keyframes slideInModal {
    from { transform: translateY(-30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.modal-header {
    padding: 1.25rem 1.5rem;
    background-color: #f8fafc;
    border-bottom: 1px solid #edf2f7;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    font-size: 1.4rem;
    color: #2d3748;
    font-weight: 600;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.25rem;
    color: #2d3748;
    font-weight: 600;
}

.close {
    color: #a0aec0;
    font-size: 1.75rem;
    font-weight: 700;
    cursor: pointer;
    transition: color 0.2s ease;
}

.close:hover {
    color: #4a5568;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    padding: 1.25rem 1.5rem;
    background-color: #f8fafc;
    border-top: 1px solid #edf2f7;
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
}

/* Formulario de producto */
.form-columns {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

@media (max-width: 768px) {
    .form-columns {
        grid-template-columns: 1fr;
    }
}

.form-group {
    margin-bottom: 1.25rem;
}

.form-row {
    display: flex;
    gap: 1rem;
    align-items: flex-end;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: #4a5568;
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.2s ease;
}

.form-control:focus {
    outline: none;
    border-color: #4776E6;
    box-shadow: 0 0 0 3px rgba(71, 118, 230, 0.15);
}

select.form-control {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%234a5568' viewBox='0 0 16 16'%3E%3Cpath d='M8 11.5l-6-6h12l-6 6z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    padding-right: 2.5rem;
}

textarea.form-control {
    resize: vertical;
    min-height: 100px;
}

.checkbox-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.checkbox-group label {
    margin-bottom: 0;
    cursor: pointer;
}

.checkbox-group input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

/* Subida de imágenes */
.imagen-upload {
    margin-bottom: 1.5rem;
}

.imagen-preview-container {
    position: relative;
    width: 100%;
    margin-top: 0.5rem;
}

.imagen-preview {
    width: 100%;
    height: 200px;
    border: 2px dashed #cbd5e0;
    border-radius: 8px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #a0aec0;
    cursor: pointer;
    overflow: hidden;
    transition: all 0.2s ease;
    background-color: #f8fafc;
}

.imagen-preview:hover {
    border-color: #4776E6;
    color: #4776E6;
}

.imagen-preview i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.imagen-preview img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.imagen-preview-container input[type="file"] {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}

/* Modal de confirmación */
.confirmacion-icon {
    text-align: center;
    margin-bottom: 1.5rem;
}

.confirmacion-icon i {
    font-size: 3rem;
    color: #f56565;
}

.floating-button {
    position: fixed;
    right: 2rem;
    bottom: 2rem;
    width: 3.5rem;
    height: 3.5rem;
    border-radius: 50%;
    background: linear-gradient(135deg, #4776E6 0%, #8E54E9 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(71, 118, 230, 0.3);
    transition: all 0.3s ease;
    opacity: 0.9;
    z-index: 9999; /* Aumentamos z-index para asegurar que está por encima de todo */
}

.floating-button:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(71, 118, 230, 0.4);
    opacity: 1;
}

/* Estilos responsivos adicionales */
@media (max-width: 992px) {
    .productos-grid {
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    }
}

@media (max-width: 768px) {
    .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .header-actions {
        width: 100%;
    }
    
    .btn-primary {
        width: 100%;
        justify-content: center;
    }
    
    .search-product {
        flex-direction: column;
    }
    
    .search-input-container {
        width: 100%;
    }
    
    .btn-search, .btn-secondary {
        width: 100%;
    }
    
    .modal-content {
        width: 95%;
        margin: 1rem auto;
    }
}

@media (max-width: 576px) {
    .productos-grid {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        flex-direction: column;
        gap: 1rem;
    }
    
    .producto-actions {
        flex-direction: column;
    }
}

/* Animaciones para mejorar la interacción */
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.btn-primary:focus {
    animation: pulse 0.5s;
}
    </style>

    <style>
        .producto-info h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d3748;
            margin: 0 0 0.5rem 0;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Estilo para el icono de alerta en modal de confirmación */
        .confirmacion-icon {
            font-size: 3rem;
            color: #e74c3c;
            text-align: center;
            margin-bottom: 1rem;
        }

        /* Estilos para el mensaje de alerta mejorado */
        .mensaje-alerta {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: relative;
            padding-right: 40px;
            /* Espacio para el botón cerrar */
        }

        .mensaje-exito {
            background-color: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }

        .mensaje-error {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }

        .mensaje-warning {
            background-color: #fff3cd;
            color: #856404;
            border-left: 5px solid #ffc107;
        }

        .mensaje-alerta .cerrar-alerta {
            position: absolute;
            right: 10px;
            top: 10px;
            cursor: pointer;
            font-size: 1.2rem;
            color: inherit;
            opacity: 0.7;
        }

        .mensaje-alerta .cerrar-alerta:hover {
            opacity: 1;
        }

        /* Estilo para destacar productos con ventas relacionadas */
        .producto-con-ventas {
            position: absolute;
            bottom: 10px;
            /* Lo movemos a la parte inferior */
            right: 10px;
            /* Se mantiene en la derecha */
            background-color: #3498db;
            color: white;
            border-radius: 4px;
            padding: 2px 8px;
            font-size: 0.75rem;
            font-weight: 500;
        }


        .producto-inactivo {
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: #e74c3c;
            color: white;
            border-radius: 4px;
            padding: 2px 8px;
            font-size: 0.75rem;
            font-weight: 500;
            z-index: 2;
        }

        .producto-card.inactivo {
            opacity: 0.7;
        }

        .badge-oferta {
    position: absolute;
    bottom: 10px;
    left: 10px;
    background-color: #2ecc71; /* Verde */
    color: white;
    border-radius: 4px;
    padding: 2px 8px;
    font-size: 0.75rem;
    font-weight: 500;
    z-index: 2;
}

    </style>
</head>

<body>
    <div class="container">
        <!-- Sidebar - Se mantiene exactamente igual -->
        <div class="sidebar">
            <div class="logo-container">
                <div class="logo">PAPELERÍA <span>UPEM</span></div>
            </div>

            <nav class="menu">
                <a href="dashboard.php" class="menu-item">
                    <div class="icon">🏠</div><span>Inicio</span>
                </a>
                <a href="categoriasAdmin.php" class="menu-item">
                    <div class="icon">📁</div>
                    <span>Categorías</span>
                </a>
                <a href="subcategoriasAdmin.php" class="menu-item">
                    <div class="icon">📂</div>
                    <span>Subcategorías</span>
                </a>
                <a href="productosAdmin.php" class="menu-item active">
                    <div class="icon">📦</div>
                    <span>Productos</span>
                </a>
                <a href="historialDeVentas.php" class="menu-item">
                    <div class="icon">📊</div>
                    <span>Historial de Ventas</span>
                </a>
                <a href="administradores.php" class="menu-item">
                    <div class="icon">👤</div>
                    <span>Administradores</span>
                </a>
                <a href="login.php" class="menu-item">
                    <div class="icon">🚪</div>
                    <span>Salir</span>
                </a>
            </nav>

            <div class="profile">
                <div class="avatar">A</div>
                <div class="user-info">
                    <div class="user-name">Administrador</div>
                    <div class="user-role">Super Admin</div>
                </div>
            </div>
        </div>

        <!-- Contenido principal - Rediseñado -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h1 class="welcome">Gestión de Productos</h1>
                    <p class="date"></p>
                </div>
                <div class="header-actions">
                    <button id="btnAgregarProducto" class="btn-primary">
                        <i class="fas fa-plus"></i> Agregar Producto
                    </button>
                </div>
            </div>

            <!-- Mensajes de éxito o error -->
            <?php if (isset($mensaje)): ?>
                <div id="mensajeAlerta" class="mensaje-alerta mensaje-exito">
                    <i class="fas fa-check-circle"></i> <?php echo $mensaje; ?>
                    <span class="cerrar-alerta" onclick="this.parentElement.style.display='none';">&times;</span>
                </div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div id="mensajeAlerta" class="mensaje-alerta mensaje-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <span class="cerrar-alerta" onclick="this.parentElement.style.display='none';">&times;</span>
                </div>
            <?php endif; ?>

            <!-- Barra de búsqueda y filtros -->
            <div class="search-filters-container">
                <form class="search-product" method="GET" action="productosAdmin.php">
                    <div class="search-input-container">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Buscar productos..."
                            value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn-search">Buscar</button>
                    <?php if (!empty($search)): ?>
                        <a href="productosAdmin.php" class="btn-secondary">Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Vista en cuadrícula de productos -->
            <div class="productos-grid-container">
                <?php if ($productos->num_rows > 0): ?>
                    <div class="productos-grid">
                        <?php while ($producto = $productos->fetch_assoc()):
                            // Verificar si el producto tiene ventas relacionadas
                            $prod_id = $producto['id_producto'];
                            $check_ventas = $conn->query("SELECT COUNT(*) as total FROM ventas WHERE id_producto = $prod_id");
                            $tiene_ventas = $check_ventas->fetch_assoc()['total'] > 0;
                            ?>
                            <div class="producto-card" <?php if ($tiene_ventas): ?>style="position: relative;" <?php endif; ?>>
                                <div class="producto-img-container">
                                    <?php if (!empty($producto['imagen'])): ?>
                                        <img src="../<?php echo $producto['imagen']; ?>"
                                            alt="<?php echo htmlspecialchars($producto['nombre_producto']); ?>">
                                    <?php else: ?>
                                        <div class="no-img">Sin imagen</div>
                                    <?php endif; ?>
                                    <?php if ($producto['es_popular']): ?>
                                        <span class="badge-popular">Popular</span>
                                    <?php endif; ?>
                                    <?php if ($producto['en_oferta']): ?>
                                        <span class="badge-oferta">Oferta</span>
                                    <?php endif; ?>
                                    <?php if ($tiene_ventas): ?>
                                        <span class="producto-con-ventas" title="Este producto tiene registros de venta">
                                            <i class="fas fa-shopping-cart"></i> Con ventas
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!$producto['activo']): ?>
                                        <div class="producto-inactivo">
                                            <span><i class="fas fa-eye-slash"></i> No visible</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="producto-info">
                                    <h3><?php echo htmlspecialchars($producto['nombre_producto']); ?></h3>
                                    <p class="categoria"><?php echo htmlspecialchars($producto['nombre_categoria']); ?> ›
                                        <?php echo htmlspecialchars($producto['nombre_subcategoria']); ?>
                                    </p>

                                    <div class="precio-container">
                                        <?php if ($producto['en_oferta'] == 1): ?>
                                            <p class="precio-original">$<?php echo number_format($producto['precio'], 2); ?></p>
                                            <p class="precio-oferta">$<?php echo number_format($producto['precio_oferta'], 2); ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="precio">$<?php echo number_format($producto['precio'], 2); ?></p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="producto-actions">
                                        <button type="button" class="btn-edit"
                                            onclick="abrirModalEditar(<?php echo $producto['id_producto']; ?>)">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                        <?php if ($tiene_ventas): ?>
                                            <button type="button" class="btn-delete"
                                                onclick="mostrarMensajeVentasRelacionadas(<?php echo $producto['id_producto']; ?>)">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn-delete"
                                                onclick="confirmarEliminar(<?php echo $producto['id_producto']; ?>)">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-productos">
                        <i class="fas fa-box-open"></i>
                        <p>No se encontraron productos</p>
                        <button id="btnNoProductosAgregar" class="btn-primary">Agregar el primer producto</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal para agregar/editar producto -->
    <div id="modalProducto" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitulo">Agregar Nuevo Producto</h2>
                <span class="close" onclick="cerrarModal('modalProducto')">&times;</span>
            </div>
            <form id="formProducto" method="POST" action="productosAdmin.php" enctype="multipart/form-data">
                <input type="hidden" id="id_producto" name="id_producto" value="">
                <input type="hidden" id="imagen_actual" name="imagen_actual" value="">

                <div class="modal-body">
                    <div class="form-columns">
                        <div class="form-column">
                            <div class="form-group">
                                <label for="nombre_producto">Nombre del Producto:</label>
                                <input type="text" id="nombre_producto" name="nombre_producto" class="form-control"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="precio">Precio:</label>
                                <input type="number" id="precio" name="precio" class="form-control" step="0.01" min="0"
                                    required>
                            </div>

                            <div class="form-row">
                                <div class="form-group checkbox-group">
                                    <input type="checkbox" id="en_oferta" name="en_oferta" value="1">
                                    <label for="en_oferta">En oferta</label>
                                </div>

                                <div class="form-group">
                                    <label for="precio_oferta">Precio de oferta:</label>
                                    <input type="number" id="precio_oferta" name="precio_oferta" class="form-control"
                                        step="0.01" min="0" disabled>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="descripcion">Descripción:</label>
                                <textarea id="descripcion" name="descripcion" class="form-control" rows="4"
                                    required></textarea>
                            </div>
                        </div>

                        <div class="form-column">
                            <div class="form-group">
                                <label for="id_categoria">Categoría:</label>
                                <select id="id_categoria" name="id_categoria" class="form-control" required>
                                    <option value="">-- Seleccionar Categoría --</option>
                                    <?php
                                    $categorias->data_seek(0);
                                    while ($cat = $categorias->fetch_assoc()): ?>
                                        <option value="<?php echo $cat['id_categoria']; ?>">
                                            <?php echo htmlspecialchars($cat['nombre_categoria']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="id_subcategoria">Subcategoría:</label>
                                <select id="id_subcategoria" name="id_subcategoria" class="form-control" required>
                                    <option value="">-- Seleccionar Subcategoría --</option>
                                </select>
                            </div>

                            <div class="form-group imagen-upload">
                                <label for="imagen">Imagen del producto:</label>
                                <div class="imagen-preview-container">
                                    <div id="imagenPreview" class="imagen-preview">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <p>Haga clic o arrastre para subir</p>
                                    </div>
                                    <input type="file" id="imagen" name="imagen" class="form-control">
                                </div>
                            </div>

                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="es_popular" name="es_popular" value="1">
                                <label for="es_popular">Marcar como producto popular <small>(máximo 4)</small></label>
                            </div>

                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="activo" name="activo" value="1" checked>
                                <label for="activo">Producto activo <small>(visible para clientes)</small></label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" name="submit_producto" class="btn-primary">
                        <i class="fas fa-save"></i> <span id="btnAccionTexto">Guardar Producto</span>
                    </button>
                    <button type="button" onclick="cerrarModal('modalProducto')" class="btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de confirmación para eliminar -->
    <div id="modalConfirmacion" class="modal">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h3>Confirmar Eliminación</h3>
                <span class="close" onclick="cerrarModal('modalConfirmacion')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="confirmacion-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <p>¿Estás seguro que deseas eliminar este producto?</p>
                <p>Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button id="btnConfirmarEliminar" class="btn-delete">
                    <i class="fas fa-trash"></i> Eliminar
                </button>
                <button onclick="cerrarModal('modalConfirmacion')" class="btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal para avisar que no se puede eliminar por ventas relacionadas -->
    <div id="modalVentasRelacionadas" class="modal">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h3>No se puede eliminar</h3>
                <span class="close" onclick="cerrarModal('modalVentasRelacionadas')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="confirmacion-icon" style="color: #f39c12;">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <p>Este producto no puede ser eliminado porque tiene ventas asociadas en el sistema.</p>
                <p>Para mantener la integridad de los registros históricos de ventas, los productos vendidos no pueden
                    ser eliminados.</p>
                <p><strong>Alternativa:</strong> Si ya no desea mostrar este producto a los clientes, puede actualizarlo
                    o desactivarlo.</p>
            </div>
            <div class="modal-footer">
                <button onclick="cerrarModal('modalVentasRelacionadas')" class="btn-secondary">
                    <i class="fas fa-check"></i> Entendido
                </button>
            </div>
        </div>
    </div>

    <!-- Formulario oculto para eliminar -->
    <form id="formEliminar" method="POST" action="productosAdmin.php" style="display: none;">
        <input type="hidden" id="delete_id" name="delete_id" value="">
    </form>

    <!-- Botón flotante para volver arriba -->
    <a href="#" class="floating-button" title="Volver arriba">
        <i class="fas fa-arrow-up"></i>
    </a>

    <script>
        // Ocultar mensajes de alerta después de 5 segundos
        if (document.getElementById('mensajeAlerta')) {
            setTimeout(function () {
                document.getElementById('mensajeAlerta').style.display = 'none';
            }, 5000);
        }

        // Función para abrir el modal de agregar producto
        document.getElementById('btnAgregarProducto').addEventListener('click', function () {
            document.getElementById('modalTitulo').textContent = 'Agregar Nuevo Producto';
            document.getElementById('btnAccionTexto').textContent = 'Guardar Producto';
            document.getElementById('formProducto').reset();
            document.getElementById('id_producto').value = '';
            document.getElementById('imagen_actual').value = '';
            document.getElementById('imagenPreview').innerHTML = '<i class="fas fa-cloud-upload-alt"></i><p>Haga clic o arrastre para subir</p>';
            document.getElementById('modalProducto').style.display = 'block';
        });

        // Si existe el botón para agregar desde la vista vacía
        if (document.getElementById('btnNoProductosAgregar')) {
            document.getElementById('btnNoProductosAgregar').addEventListener('click', function () {
                document.getElementById('btnAgregarProducto').click();
            });
        }

        // Función para abrir modal de edición
        function abrirModalEditar(id) {
            // Aquí haremos una petición AJAX para obtener los datos del producto
            // Por simplicidad, usaremos la redirección actual y luego mostraremos el modal
            window.location.href = 'productosAdmin.php?edit=' + id + '#editar';
        }

        // Función para mostrar mensaje de ventas relacionadas
        function mostrarMensajeVentasRelacionadas(id) {
            document.getElementById('modalVentasRelacionadas').style.display = 'block';
        }

        // Verificar si venimos de una petición de edición
        window.addEventListener('DOMContentLoaded', function () {
            // Si hay un hash #editar y un producto para editar, abrir el modal
            if (window.location.hash === '#editar' && <?php echo isset($producto_edit) ? 'true' : 'false'; ?>) {
                abrirModalEdicion();
            }

            // Manejar la lógica del checkbox en oferta
            document.getElementById('en_oferta').addEventListener('change', function () {
                const precioOferta = document.getElementById('precio_oferta');
                precioOferta.disabled = !this.checked;
                if (!this.checked) {
                    precioOferta.value = '';
                }
            });

            // Manejar el cambio de categoría para cargar subcategorías relacionadas
            document.getElementById('id_categoria').addEventListener('change', function () {
                cargarSubcategorias(this.value);
            });

            // Vista previa de imagen
            document.getElementById('imagen').addEventListener('change', function (e) {
                mostrarVistaPreviaImagen(e.target);
            });
        });

        // Función para confirmar eliminación
        function confirmarEliminar(id) {
            document.getElementById('delete_id').value = id;
            document.getElementById('modalConfirmacion').style.display = 'block';
        }

        // Función para cerrar cualquier modal
        function cerrarModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Configurar el botón de eliminar en el modal de confirmación
        document.getElementById('btnConfirmarEliminar').addEventListener('click', function () {
            document.getElementById('formEliminar').submit();
        });

        // Función para abrir el modal con datos de edición
        function abrirModalEdicion() {
            // Establecer título y botón
            document.getElementById('modalTitulo').textContent = 'Editar Producto';
            document.getElementById('btnAccionTexto').textContent = 'Actualizar Producto';

            // Rellenar el formulario con los datos del producto
            const producto = <?php echo isset($producto_edit) ? json_encode($producto_edit) : 'null'; ?>;
            if (producto) {
                document.getElementById('id_producto').value = producto.id_producto;
                document.getElementById('nombre_producto').value = producto.nombre_producto;
                document.getElementById('descripcion').value = producto.descripcion;
                document.getElementById('precio').value = producto.precio;

                // Manejar checkbox de oferta
                const enOfertaCheckbox = document.getElementById('en_oferta');
                const precioOfertaInput = document.getElementById('precio_oferta');

                enOfertaCheckbox.checked = producto.en_oferta == 1;
                precioOfertaInput.disabled = !enOfertaCheckbox.checked;
                if (enOfertaCheckbox.checked && producto.precio_oferta) {
                    precioOfertaInput.value = producto.precio_oferta;
                }

                // Establecer categoría y subcategoría
                document.getElementById('id_categoria').value = producto.id_categoria;
                cargarSubcategorias(producto.id_categoria, producto.id_subcategoria);

                // Manejar checkbox producto popular
                document.getElementById('es_popular').checked = producto.es_popular == 1;
                // Manejar checkbox producto activo
                document.getElementById('activo').checked = producto.activo == 1;

                // Manejar imagen
                document.getElementById('imagen_actual').value = producto.imagen || '';
                if (producto.imagen) {
                    const imagenPreview = document.getElementById('imagenPreview');
                    imagenPreview.innerHTML = `<img src="../${producto.imagen}" alt="Vista previa">`;
                    imagenPreview.classList.add('con-imagen');
                }

                // Mostrar el modal
                document.getElementById('modalProducto').style.display = 'block';
            }
        }

        // Función para cargar subcategorías dependiendo de la categoría seleccionada
        function cargarSubcategorias(idCategoria, idSubcategoriaSeleccionada = null) {
            const subcatSelect = document.getElementById('id_subcategoria');
            subcatSelect.innerHTML = '<option value="">-- Seleccionar Subcategoría --</option>';

            if (!idCategoria) return;

            // Utilizamos el array asociativo que ya preparamos en PHP
            const subcategorias = <?php echo json_encode($subcategorias_por_categoria); ?>;

            if (subcategorias[idCategoria]) {
                subcategorias[idCategoria].forEach(subcat => {
                    const option = document.createElement('option');
                    option.value = subcat.id_subcategoria;
                    option.textContent = subcat.nombre_subcategoria;

                    if (idSubcategoriaSeleccionada && subcat.id_subcategoria == idSubcategoriaSeleccionada) {
                        option.selected = true;
                    }

                    subcatSelect.appendChild(option);
                });
            }
        }

        // Función para mostrar vista previa de imagen
        function mostrarVistaPreviaImagen(input) {
            const preview = document.getElementById('imagenPreview');

            if (input.files && input.files[0]) {
                const reader = new FileReader();

                reader.onload = function (e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Vista previa">`;
                    preview.classList.add('con-imagen');
                };

                reader.readAsDataURL(input.files[0]);
            } else {
                preview.innerHTML = '<i class="fas fa-cloud-upload-alt"></i><p>Haga clic o arrastre para subir</p>';
                preview.classList.remove('con-imagen');
            }
        }

        // Función para actualizar la fecha actual
        function actualizarFecha() {
            const fechaElement = document.querySelector('.date');
            if (fechaElement) {
                const opciones = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                const fecha = new Date().toLocaleDateString('es-ES', opciones);
                fechaElement.textContent = fecha.charAt(0).toUpperCase() + fecha.slice(1);
            }
        }

        // Actualizar fecha al cargar
        actualizarFecha();

        // Botón flotante para volver arriba
        const botonFlotante = document.querySelector('.floating-button');

        window.addEventListener('scroll', function () {
            if (window.pageYOffset > 300) {
                botonFlotante.style.display = 'flex';
            } else {
                botonFlotante.style.display = 'none';
            }
        });

        botonFlotante.addEventListener('click', function (e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        // JavaScript adicional si es necesario

    </script>
</body>

</html>
<?php
// Cerrar la conexión a la base de datos si es necesario
$conn->close();
?>