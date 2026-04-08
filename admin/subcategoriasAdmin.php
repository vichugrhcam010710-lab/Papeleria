<?php
include("conexion.php");

$mensaje = "";
$tipo_mensaje = "";

// Crear subcategoría
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["crear"])) {
    $nombre = $_POST["nombre_subcategoria"];
    $id_categoria = $_POST["id_categoria"];

    $conn->query("INSERT INTO subcategorias (nombre_subcategoria, id_categoria) VALUES ('$nombre', '$id_categoria')");
    $mensaje = "✅ Subcategoría creada correctamente.";
    $tipo_mensaje = "exito";
}

// Editar subcategoría
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["editar"])) {
    $id = $_POST["id_subcategoria"];
    $nombre = $_POST["nombre_subcategoria"];
    $id_categoria = $_POST["id_categoria"];

    $conn->query("UPDATE subcategorias SET nombre_subcategoria='$nombre', id_categoria=$id_categoria WHERE id_subcategoria=$id");
    $mensaje = "✅ Subcategoría actualizada.";
    $tipo_mensaje = "exito";
}

// Eliminar subcategoría con verificación de relaciones
if (isset($_GET["eliminar"])) {
    $id = $_GET["eliminar"];

    // Verificar relaciones en productos
    $checkProductos = $conn->query("SELECT COUNT(*) AS total FROM productos WHERE id_subcategoria = $id");
    $hasProductos = $checkProductos->fetch_assoc()["total"];

    if ($hasProductos > 0) {
        $mensaje = "❌ No se puede eliminar. La subcategoría tiene productos asociados.";
        $tipo_mensaje = "error";
    } else {
        $conn->query("DELETE FROM subcategorias WHERE id_subcategoria = $id");
        $mensaje = "🗑️ Subcategoría eliminada correctamente.";
        $tipo_mensaje = "exito";
    }
}

// Obtener todas las categorías para el filtro
$todas_categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre_categoria");

// Filtro de búsqueda
$busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
$filtro_categoria = isset($_GET['filtro_categoria']) ? $_GET['filtro_categoria'] : '';

// Construir la consulta SQL con filtros
$sql = "SELECT s.*, c.nombre_categoria 
        FROM subcategorias s 
        INNER JOIN categorias c ON s.id_categoria = c.id_categoria 
        WHERE 1=1";

if (!empty($busqueda)) {
    $sql .= " AND s.nombre_subcategoria LIKE '%$busqueda%'";
}

if (!empty($filtro_categoria)) {
    $sql .= " AND s.id_categoria = $filtro_categoria";
}

$sql .= " ORDER BY c.nombre_categoria, s.nombre_subcategoria";
$subcategorias = $conn->query($sql);

// Obtener categorías agrupadas con sus subcategorías para la vista de tarjetas
$categorias_con_subcategorias = [];
if (empty($busqueda) && empty($filtro_categoria)) {
    $query = "SELECT c.id_categoria, c.nombre_categoria, 
             s.id_subcategoria, s.nombre_subcategoria
             FROM categorias c
             LEFT JOIN subcategorias s ON c.id_categoria = s.id_categoria
             ORDER BY c.nombre_categoria, s.nombre_subcategoria";
    $result = $conn->query($query);

    while ($row = $result->fetch_assoc()) {
        $cat_id = $row['id_categoria'];
        if (!isset($categorias_con_subcategorias[$cat_id])) {
            $categorias_con_subcategorias[$cat_id] = [
                'nombre' => $row['nombre_categoria'],
                'subcategorias' => []
            ];
        }
        if ($row['id_subcategoria']) {
            $categorias_con_subcategorias[$cat_id]['subcategorias'][] = [
                'id' => $row['id_subcategoria'],
                'nombre' => $row['nombre_subcategoria']
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Gestión de Subcategorías - PAPELERÍA UPEM</title>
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
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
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
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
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
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            font-weight: 500;
            position: relative;
        }

        .menu-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .menu-item.active {
            background-color: rgba(255, 255, 255, 0.1);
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
            border-top: 1px solid rgba(255, 255, 255, 0.1);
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
            color: rgba(255, 255, 255, 0.6);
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
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
            cursor: pointer;
            border: 1px solid rgba(0, 0, 0, 0.05);
            text-decoration: none;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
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

        .icon-categorias {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .icon-subcategorias {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .icon-productos {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
        }

        .icon-ventas {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .icon-admins {
            background: linear-gradient(135deg, #f1c40f, #f39c12);
        }

        .icon-salir {
            background: linear-gradient(135deg, #34495e, #2c3e50);
        }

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
            border-top: 1px solid rgba(0, 0, 0, 0.05);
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
            top: 30px;
            /* Se cambia de bottom a top */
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
            top: 30px;
            /* Se cambia de bottom a top */
            right: 30px;
        }

        .floating-button-container:hover .tooltip {
            opacity: 1;
        }
    </style>

    <style>
        .empty-state i {
            font-size: 60px;
            color: #bbc3ce;
            margin-bottom: 20px;
            background: linear-gradient(45deg, #c9d3f7, #e2e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Estilos generales */
        .content {
            padding: 25px;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }

        .mensaje {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            animation: slideInDown 0.5s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .mensaje.exito {
            background-color: #e3f8e5;
            color: #0c6b26;
            border-left: 5px solid #0c6b26;
        }

        .mensaje.error {
            background-color: #ffecee;
            color: #d01d32;
            border-left: 5px solid #d01d32;
        }

        @keyframes slideInDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Sección de filtros y búsqueda */
        .filtros-container {
            background-color: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(230, 230, 230, 0.7);
        }

        .search-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }

        .search-bar input,
        .search-bar select {
            flex: 1;
            min-width: 200px;
            padding: 14px 18px;
            border: 1px solid #e8e8e8;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: #f9fafc;
        }

        .search-bar input:focus,
        .search-bar select:focus {
            border-color: #4a6cf7;
            box-shadow: 0 0 0 4px rgba(74, 108, 247, 0.15);
            outline: none;
            background-color: #fff;
        }

        .search-bar button {
            padding: 14px 24px;
            background: linear-gradient(45deg, #4a6cf7, #6a88ff);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            letter-spacing: 0.3px;
            box-shadow: 0 4px 12px rgba(74, 108, 247, 0.25);
        }

        .search-bar button:hover {
            background: linear-gradient(45deg, #3a5ce5, #5a78ef);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(74, 108, 247, 0.35);
        }

        /* Tarjetas de subcategorías */
        .view-toggle {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 25px;
        }

        .view-toggle button {
            background-color: #f0f0f0;
            border: none;
            padding: 10px 20px;
            margin-left: 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .view-toggle button.active {
            background-color: #4a6cf7;
            color: white;
            box-shadow: 0 4px 12px rgba(74, 108, 247, 0.25);
        }

        .view-toggle button:not(.active):hover {
            background-color: #e6e6e6;
            transform: translateY(-2px);
        }

        .categoria-container {
            background-color: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
            transition: all 0.3s;
            border: 1px solid rgba(230, 230, 230, 0.7);
        }

        .categoria-container:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transform: translateY(-3px);
        }

        .categoria-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eaeaea;
        }

        .categoria-icon {
            background: linear-gradient(45deg, #4a6cf7, #6a88ff);
            color: white;
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 18px;
            font-size: 20px;
            box-shadow: 0 4px 10px rgba(74, 108, 247, 0.25);
        }

        .categoria-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            letter-spacing: 0.3px;
        }

        .subcategorias-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .subcategoria-card {
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            position: relative;
            transition: all 0.4s;
            border-left: 4px solid #4a6cf7;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
        }

        .subcategoria-card:hover {
            background-color: #f0f4ff;
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(74, 108, 247, 0.12);
        }

        .subcategoria-name {
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
            font-size: 16px;
            letter-spacing: 0.2px;
        }

        .subcategoria-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .subcategoria-actions button {
            padding: 8px 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 7px;
            font-weight: 500;
        }

        .edit-btn {
            background-color: #fff8e6;
            color: #b88200;
            border: 1px solid #ffd980;
        }

        .edit-btn:hover {
            background-color: #ffc107;
            color: #644800;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 193, 7, 0.3);
        }

        .delete-btn {
            background-color: #ffebee;
            color: #d32f2f;
            border: 1px solid #ffcdd2;
        }

        .delete-btn:hover {
            background-color: #dc3545;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
        }

        /* Modal para crear/editar */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: white;
            border-radius: 16px;
            width: 90%;
            max-width: 550px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: zoomIn 0.4s ease;
            border: 1px solid rgba(230, 230, 230, 0.8);
        }

        @keyframes zoomIn {
            from {
                transform: scale(0.95);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eaeaea;
        }

        .modal-title {
            font-size: 22px;
            font-weight: 600;
            color: #333;
            letter-spacing: 0.3px;
        }

        .modal-close {
            background: #f0f0f0;
            border: none;
            font-size: 22px;
            cursor: pointer;
            color: #555;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .modal-close:hover {
            background-color: #e0e0e0;
            color: #333;
            transform: rotate(90deg);
        }

        .modal-form input,
        .modal-form select {
            width: 100%;
            padding: 15px 18px;
            margin-bottom: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            background-color: #f9fafc;
            transition: all 0.3s;
        }

        .modal-form input:focus,
        .modal-form select:focus {
            border-color: #4a6cf7;
            box-shadow: 0 0 0 4px rgba(74, 108, 247, 0.15);
            outline: none;
            background-color: #fff;
        }

        .modal-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
            font-size: 14px;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 25px;
        }

        .modal-actions button {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            letter-spacing: 0.3px;
        }

        .cancel-btn {
            background-color: #f5f5f5;
            color: #555;
            border: 1px solid #e0e0e0;
        }

        .save-btn {
            background: linear-gradient(45deg, #4a6cf7, #6a88ff);
            color: white;
            box-shadow: 0 4px 12px rgba(74, 108, 247, 0.25);
        }

        .cancel-btn:hover {
            background-color: #e6e6e6;
            transform: translateY(-2px);
        }

        .save-btn:hover {
            background: linear-gradient(45deg, #3a5ce5, #5a78ef);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(74, 108, 247, 0.35);
        }

        /* Vista de tabla */
        .subcategorias-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background-color: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(230, 230, 230, 0.7);
        }

        .subcategorias-table th {
            background-color: #f8f9fa;
            padding: 18px 20px;
            text-align: left;
            font-weight: 600;
            color: #444;
            border-bottom: 2px solid #eaeaea;
            letter-spacing: 0.3px;
        }

        .subcategorias-table td {
            padding: 18px 20px;
            border-bottom: 1px solid #eaeaea;
            vertical-align: middle;
            transition: all 0.2s;
        }

        .subcategorias-table tr:hover td {
            background-color: #f7f9ff;
        }

        .subcategorias-table tr:last-child td {
            border-bottom: none;
        }

        .badges {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 500;
            background-color: #e9f0ff;
            color: #2563eb;
            border: 1px solid rgba(37, 99, 235, 0.2);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(230, 230, 230, 0.7);
        }



        .empty-state h3 {
            font-size: 22px;
            color: #444;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .empty-state p {
            color: #777;
            margin-bottom: 25px;
            font-size: 15px;
        }

        /* Botón flotante */
        .add-new-btn {
            position: fixed;
            bottom: 35px;
            right: 35px;
            width: 65px;
            height: 65px;
            border-radius: 50%;
            background: linear-gradient(45deg, #4a6cf7, #6a88ff);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(74, 108, 247, 0.5);
            border: none;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 100;
        }

        .add-new-btn:hover {
            transform: translateY(-8px) rotate(360deg);
            box-shadow: 0 8px 25px rgba(74, 108, 247, 0.6);
        }

        .add-new-btn:before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            animation: pulse 2s infinite;
            z-index: -1;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 0.8;
            }

            70% {
                transform: scale(1.3);
                opacity: 0;
            }

            100% {
                transform: scale(1.3);
                opacity: 0;
            }
        }

        /* Modal de confirmación para eliminar */
        #confirmarEliminarModal .modal-content {
            max-width: 450px;
            text-align: center;
            padding: 35px;
        }

        #confirmarEliminarModal .modal-header {
            justify-content: center;
            border-bottom: none;
            margin-bottom: 15px;
            padding-bottom: 0;
        }

        #confirmarEliminarModal .modal-title {
            color: #d32f2f;
        }

        #confirmarEliminarModal .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        #confirmarEliminarModal p {
            margin-bottom: 30px;
            font-size: 16px;
            line-height: 1.6;
            color: #555;
        }

        #confirmarEliminarModal .modal-actions {
            justify-content: center;
            margin-top: 30px;
        }

        #confirmarEliminarModal #btn_confirmar_eliminar {
            background-color: #dc3545;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 10px;
            color: white;
            font-weight: 500;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
            letter-spacing: 0.3px;
        }

        #confirmarEliminarModal #btn_confirmar_eliminar:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(220, 53, 69, 0.4);
        }

        #confirmarEliminarModal #nombre_subcategoria_eliminar {
            font-weight: 700;
            color: #333;
        }

        /* Mejoras para los modales */
        #crearModal .modal-title:before,
        #editarModal .modal-title:before {
            font-family: 'Font Awesome 6 Free';
            margin-right: 12px;
            font-weight: 900;
            color: #4a6cf7;
        }

        #crearModal .modal-title:before {
            content: '\f067';
        }

        #editarModal .modal-title:before {
            content: '\f044';
        }

        /* Animaciones adicionales */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .subcategorias-grid {
                grid-template-columns: 1fr;
            }

            .search-bar {
                flex-direction: column;
            }

            .search-bar input,
            .search-bar select,
            .search-bar button {
                width: 100%;
            }

            .modal-content {
                padding: 25px 20px;
            }

            .add-new-btn {
                bottom: 25px;
                right: 25px;
                width: 55px;
                height: 55px;
            }

            .categoria-container {
                padding: 20px;
            }

            .subcategoria-card {
                padding: 15px;
            }
        }

        /* Efecto hover para botones generales */
        button:not(.modal-close):hover {
            transform: translateY(-2px);
            transition: transform 0.3s;
        }

        /* Efecto de transición suave global */
        * {
            transition: background-color 0.3s, box-shadow 0.3s, transform 0.3s;
        }
    </style>

</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="logo-container">
                <div class="logo">PAPELERÍA <span>UPEM</span></div>
            </div>
            <nav class="menu">
                <a href="dashboard.php" class="menu-item">
                    <div class="icon">🏠</div><span>Inicio</span>
                </a>
                <a href="categoriasAdmin.php" class="menu-item">
                    <div class="icon">📁</div><span>Categorías</span>
                </a>
                <a href="subcategoriasAdmin.php" class="menu-item active">
                    <div class="icon">📂</div><span>Subcategorías</span>
                </a>
                <a href="productosAdmin.php" class="menu-item">
                    <div class="icon">📦</div><span>Productos</span>
                </a>
                <a href="historialDeVentas.php" class="menu-item">
                    <div class="icon">📊</div><span>Historial de Ventas</span>
                </a>
                <a href="administradores.php" class="menu-item">
                    <div class="icon">👤</div><span>Administradores</span>
                </a>
                <a href="login.php" class="menu-item">
                    <div class="icon">🚪</div><span>Salir</span>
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

        <div class="main-content">
            <div class="header">
                <h1 class="welcome">Gestión de Subcategorías</h1>
                <p class="date"></p>

            </div>

            <div class="content">
                <?php if ($mensaje): ?>
                    <div class="mensaje <?= $tipo_mensaje ?> animate__animated animate__fadeIn">
                        <?= $mensaje ?>
                    </div>
                <?php endif; ?>

                <!-- Sección de filtros y búsqueda -->
                <div class="filtros-container animate__animated animate__fadeIn">
                    <form method="get" class="search-bar">
                        <input type="text" name="busqueda" placeholder="Buscar subcategoría..."
                            value="<?= htmlspecialchars($busqueda) ?>">
                        <select name="filtro_categoria">
                            <option value="">Todas las categorías</option>
                            <?php while ($cat = $todas_categorias->fetch_assoc()): ?>
                                <option value="<?= $cat['id_categoria'] ?>" <?= ($filtro_categoria == $cat['id_categoria']) ? 'selected' : '' ?>>
                                    <?= $cat['nombre_categoria'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <button type="submit"><i class="fas fa-search"></i> Buscar</button>
                        <?php if (!empty($busqueda) || !empty($filtro_categoria)): ?>
                            <a href="subcategoriasAdmin.php"
                                style="padding: 12px 20px; background-color: #f2f2f2; color: #333; border-radius: 6px; text-decoration: none;">
                                <i class="fas fa-times"></i> Limpiar filtros
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Toggle para cambiar entre vista de tarjetas y tabla -->
                <div class="view-toggle">
                    <button id="card-view-btn" class="active"><i class="fas fa-th"></i> Tarjetas</button>
                    <button id="table-view-btn"><i class="fas fa-list"></i> Lista</button>
                </div>

                <!-- Vista de tarjetas agrupadas por categoría -->
                <div id="card-view" class="animate__animated animate__fadeIn">
                    <?php if (!empty($busqueda) || !empty($filtro_categoria)): ?>
                        <!-- Mostrar resultados de búsqueda -->
                        <div class="categoria-container">
                            <div class="categoria-header">
                                <div class="categoria-icon"><i class="fas fa-search"></i></div>
                                <div class="categoria-title">Resultados de búsqueda</div>
                            </div>

                            <?php if ($subcategorias->num_rows > 0): ?>
                                <div class="subcategorias-grid">
                                    <?php while ($subcat = $subcategorias->fetch_assoc()): ?>
                                        <div class="subcategoria-card animate__animated animate__fadeIn">
                                            <div class="subcategoria-name"><?= $subcat['nombre_subcategoria'] ?></div>
                                            <div class="badges"><?= $subcat['nombre_categoria'] ?></div>
                                            <div class="subcategoria-actions">
                                                <button class="edit-btn"
                                                    onclick="abrirModalEditar(<?= $subcat['id_subcategoria'] ?>, '<?= htmlspecialchars($subcat['nombre_subcategoria']) ?>', <?= $subcat['id_categoria'] ?>)">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <button class="delete-btn"
                                                    onclick="confirmarEliminar(<?= $subcat['id_subcategoria'] ?>, '<?= htmlspecialchars($subcat['nombre_subcategoria']) ?>')">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </button>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-search"></i>
                                    <h3>No se encontraron resultados</h3>
                                    <p>Intenta con otros términos de búsqueda o filtros</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- Mostrar vista agrupada por categorías -->
                        <?php if (count($categorias_con_subcategorias) > 0): ?>
                            <?php foreach ($categorias_con_subcategorias as $cat_id => $categoria): ?>
                                <div class="categoria-container animate__animated animate__fadeIn">
                                    <div class="categoria-header">
                                        <div class="categoria-icon"><i class="fas fa-folder"></i></div>
                                        <div class="categoria-title"><?= $categoria['nombre'] ?></div>
                                    </div>

                                    <?php if (count($categoria['subcategorias']) > 0): ?>
                                        <div class="subcategorias-grid">
                                            <?php foreach ($categoria['subcategorias'] as $subcat): ?>
                                                <div class="subcategoria-card animate__animated animate__fadeIn">
                                                    <div class="subcategoria-name"><?= $subcat['nombre'] ?></div>
                                                    <div class="subcategoria-actions">
                                                        <button class="edit-btn"
                                                            onclick="abrirModalEditar(<?= $subcat['id'] ?>, '<?= htmlspecialchars($subcat['nombre']) ?>', <?= $cat_id ?>)">
                                                            <i class="fas fa-edit"></i> Editar
                                                        </button>
                                                        <button class="delete-btn"
                                                            onclick="confirmarEliminar(<?= $subcat['id'] ?>, '<?= htmlspecialchars($subcat['nombre']) ?>')">
                                                            <i class="fas fa-trash"></i> Eliminar
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <i class="fas fa-folder-open"></i>
                                            <h3>Sin subcategorías</h3>
                                            <p>Esta categoría aún no tiene subcategorías</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-folder-open"></i>
                                <h3>No hay subcategorías</h3>
                                <p>Comienza agregando tu primera subcategoría</p>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Vista de tabla -->
                <div id="table-view" style="display: none;">
                    <?php if ($subcategorias->num_rows > 0): ?>
                        <?php
                        // Reiniciar el puntero de resultados
                        $subcategorias->data_seek(0);
                        ?>
                        <table class="subcategorias-table animate__animated animate__fadeIn">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Categoría</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($subcat = $subcategorias->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $subcat['nombre_subcategoria'] ?></td>
                                        <td><span class="badges"><?= $subcat['nombre_categoria'] ?></span></td>
                                        <td>
                                            <div class="subcategoria-actions">
                                                <button class="edit-btn"
                                                    onclick="abrirModalEditar(<?= $subcat['id_subcategoria'] ?>, '<?= htmlspecialchars($subcat['nombre_subcategoria']) ?>', <?= $subcat['id_categoria'] ?>)">
                                                    <i class="fas fa-edit"></i> Editar
                                                </button>
                                                <button class="delete-btn"
                                                    onclick="confirmarEliminar(<?= $subcat['id_subcategoria'] ?>, '<?= htmlspecialchars($subcat['nombre_subcategoria']) ?>')">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <h3>No hay subcategorías</h3>
                            <p>Comienza agregando tu primera subcategoría</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Botón flotante para agregar nueva subcategoría -->
                <button class="add-new-btn" onclick="abrirModalCrear()">
                    <i class="fas fa-plus"></i>
                </button>

                <!-- Modal para crear subcategoría -->
                <div id="crearModal" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title">Nueva Subcategoría</h2>
                            <button class="modal-close" onclick="cerrarModal('crearModal')">&times;</button>
                        </div>
                        <form method="post" class="modal-form">
                            <input type="text" name="nombre_subcategoria" placeholder="Nombre de la subcategoría"
                                required>
                            <select name="id_categoria" required>
                                <option value="">Seleccionar categoría</option>
                                <?php
                                $todas_categorias->data_seek(0);
                                while ($cat = $todas_categorias->fetch_assoc()):
                                    ?>
                                    <option value="<?= $cat['id_categoria'] ?>"><?= $cat['nombre_categoria'] ?></option>
                                <?php endwhile; ?>
                            </select>
                            <div class="modal-actions">
                                <button type="button" class="cancel-btn"
                                    onclick="cerrarModal('crearModal')">Cancelar</button>
                                <button type="submit" name="crear" class="save-btn">Crear Subcategoría</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Modal para editar subcategoría -->
                <div id="editarModal" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title">Editar Subcategoría</h2>
                            <button class="modal-close" onclick="cerrarModal('editarModal')">&times;</button>
                        </div>
                        <form method="post" class="modal-form" id="formEditar">
                            <input type="hidden" id="id_subcategoria_edit" name="id_subcategoria">
                            <input type="text" id="nombre_subcategoria_edit" name="nombre_subcategoria"
                                placeholder="Nombre de la subcategoría" required>
                            <select id="id_categoria_edit" name="id_categoria" required>
                                <?php
                                $todas_categorias->data_seek(0);
                                while ($cat = $todas_categorias->fetch_assoc()):
                                    ?>
                                    <option value="<?= $cat['id_categoria'] ?>"><?= $cat['nombre_categoria'] ?></option>
                                <?php endwhile; ?>
                            </select>
                            <div class="modal-actions">
                                <button type="button" class="cancel-btn"
                                    onclick="cerrarModal('editarModal')">Cancelar</button>
                                <button type="submit" name="editar" class="save-btn">Guardar Cambios</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Modal de confirmación para eliminar -->
                <div id="confirmarEliminarModal" class="modal">
                    <div class="modal-content" style="max-width: 400px;">
                        <div class="modal-header">
                            <h2 class="modal-title">Confirmar eliminación</h2>
                            <button class="modal-close" onclick="cerrarModal('confirmarEliminarModal')">&times;</button>
                        </div>
                        <p style="margin-bottom: 20px;">¿Estás seguro de que deseas eliminar la subcategoría <span
                                id="nombre_subcategoria_eliminar" style="font-weight: bold;"></span>?</p>
                        <div class="modal-actions">
                            <button type="button" class="cancel-btn"
                                onclick="cerrarModal('confirmarEliminarModal')">Cancelar</button>
                            <a href="#" id="btn_confirmar_eliminar" class="delete-btn"
                                style="text-decoration: none; padding: 10px 20px; text-align: center;">Eliminar</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>

        // Funciones para cambiar entre vistas
        document.getElementById('card-view-btn').addEventListener('click', function () {
            document.getElementById('card-view').style.display = 'block';
            document.getElementById('table-view').style.display = 'none';
            this.classList.add('active');
            document.getElementById('table-view-btn').classList.remove('active');
        });

        document.getElementById('table-view-btn').addEventListener('click', function () {
            document.getElementById('card-view').style.display = 'none';
            document.getElementById('table-view').style.display = 'block';
            this.classList.add('active');
            document.getElementById('card-view-btn').classList.remove('active');
        });

        // Funciones para los modales
        function abrirModalCrear() {
            document.getElementById('crearModal').style.display = 'flex';
        }

        function abrirModalEditar(id, nombre, id_categoria) {
            document.getElementById('id_subcategoria_edit').value = id;
            document.getElementById('nombre_subcategoria_edit').value = nombre;
            document.getElementById('id_categoria_edit').value = id_categoria;
            document.getElementById('editarModal').style.display = 'flex';
        }

        function confirmarEliminar(id, nombre) {
            document.getElementById('nombre_subcategoria_eliminar').textContent = nombre;
            document.getElementById('btn_confirmar_eliminar').href = `subcategoriasAdmin.php?eliminar=${id}`;
            document.getElementById('confirmarEliminarModal').style.display = 'flex';
        }

        function cerrarModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Cerrar modales al hacer clic fuera del contenido
        window.onclick = function (event) {
            const modales = document.getElementsByClassName('modal');
            for (let i = 0; i < modales.length; i++) {
                if (event.target == modales[i]) {
                    modales[i].style.display = 'none';
                }
            }
        }

        // Animar la aparición de las tarjetas
        document.addEventListener('DOMContentLoaded', function () {
            const cards = document.querySelectorAll('.subcategoria-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('animate__fadeIn');
                }, index * 100);
            });
        });

        const date = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        let formattedDate = date.toLocaleDateString('es-ES', options);

        // Capitalizar solo el día de la semana
        formattedDate = formattedDate.replace(/^(\w+)/, c => c.charAt(0).toUpperCase() + c.slice(1));

        document.querySelector('.date').textContent = formattedDate;


    </script>

</body>

</html>