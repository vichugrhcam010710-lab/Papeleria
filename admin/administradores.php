<?php
include 'conexion.php';

function listarAdministradores($conn)
{
    $sql = "SELECT * FROM administradores";
    $result = $conn->query($sql);

    echo '<div class="admin-cards-container">';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Determinar el estado para mostrar un indicador visual
            $estadoClase = ($row['estado'] == 1) ? 'estado-activo' : 'estado-inactivo';
            $estadoTexto = ($row['estado'] == 1) ? 'Activo' : 'Inactivo';

            // Formatear la fecha de registro y último acceso
            $fechaRegistro = date('d/m/Y', strtotime($row['fecha_registro']));
            $ultimoAcceso = $row['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($row['ultimo_acceso'])) : 'Nunca';

            echo "<div class='admin-card'>
                    <div class='admin-avatar'>" . strtoupper(substr($row['nombre'], 0, 1)) . "</div>
                    <div class='admin-info'>
                        <h3>{$row['nombre']} {$row['apellido']}</h3>
                        <p><i class='fas fa-envelope'></i> {$row['correo']}</p>
                        <p><i class='fas fa-phone'></i> " . ($row['telefono'] ? $row['telefono'] : 'No disponible') . "</p>
                        <p><i class='fas fa-map-marker-alt'></i> " . ($row['direccion'] ? $row['direccion'] : 'No disponible') . "</p>
                        <p><i class='fas fa-user-tag'></i> Rol: {$row['rol']}</p>
                        <p><i class='fas fa-calendar-alt'></i> Registro: {$fechaRegistro}</p>
                        <p><i class='fas fa-clock'></i> Último acceso: {$ultimoAcceso}</p>
                        <div class='admin-footer'>
                            <span class='admin-role'>{$row['rol']}</span>
                            <span class='admin-estado {$estadoClase}'>{$estadoTexto}</span>
                        </div>
                        <div class='admin-actions'>
                            <button class='btn-edit' onclick='abrirModalEditar({$row['id']}, \"{$row['correo']}\", \"{$row['nombre']}\", \"{$row['apellido']}\", \"{$row['telefono']}\", \"{$row['direccion']}\", {$row['estado']}, \"{$row['rol']}\")'>
                                <i class='fas fa-edit'></i> Editar
                            </button>
                            <button class='btn-delete' onclick='confirmarEliminar({$row['id']}, \"{$row['nombre']} {$row['apellido']}\")'>
                                <i class='fas fa-trash'></i> Eliminar
                            </button>
                        </div>
                    </div>
                  </div>";
        }
    } else {
        echo "<div class='no-data'>No hay administradores registrados.</div>";
    }
    echo "</div>";
}

// Editar administrador
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["editar"])) {
    $id = $_POST['id'];
    $correo_actual = $_POST['correo_actual'];
    $correo_nuevo = $_POST['correo'];
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $telefono = $_POST['telefono'] ?? NULL;
    $direccion = $_POST['direccion'] ?? NULL;
    $estado = isset($_POST['estado']) ? 1 : 0;
    $rol = $_POST['rol'];

    // Verificación para cambio de correo
    if ($correo_actual != $correo_nuevo) {
        // Si el correo ingresado no coincide con el actual, verificar
        if ($_POST['verificar_correo'] != $correo_actual) {
            $mensaje = "El correo actual ingresado no es correcto.";
            $tipo = "error";
        } else {
            // Verificar si el nuevo correo ya existe
            $check_email = "SELECT id FROM administradores WHERE correo = '$correo_nuevo' AND id != $id";
            $result_email = $conn->query($check_email);
            if ($result_email->num_rows > 0) {
                $mensaje = "El correo nuevo ya está en uso por otro administrador.";
                $tipo = "error";
            } else {
                // Proceder con la actualización incluyendo el correo
                $sql = "UPDATE administradores 
                        SET correo='$correo_nuevo', nombre='$nombre', apellido='$apellido', 
                            telefono='$telefono', direccion='$direccion', estado='$estado', rol='$rol' 
                        WHERE id=$id";

                if ($conn->query($sql) === TRUE) {
                    $mensaje = "Administrador actualizado exitosamente.";
                    $tipo = "success";
                } else {
                    $mensaje = "Error al actualizar: " . $conn->error;
                    $tipo = "error";
                }
            }
        }
    } else {
        // No hay cambio de correo, actualizar normalmente
        $sql = "UPDATE administradores 
                SET nombre='$nombre', apellido='$apellido', telefono='$telefono', 
                    direccion='$direccion', estado='$estado', rol='$rol' 
                WHERE id=$id";

        if ($conn->query($sql) === TRUE) {
            $mensaje = "Administrador actualizado exitosamente.";
            $tipo = "success";
        } else {
            $mensaje = "Error al actualizar: " . $conn->error;
            $tipo = "error";
        }
    }

    // Actualizar contraseña si se proporcionó una nueva
    if (!empty($_POST['nueva_contrasena'])) {
        // Verificar contraseña actual
        $contrasena_actual = $_POST['contrasena_actual'];
        $check_password = "SELECT contrasena FROM administradores WHERE id = $id";
        $result_password = $conn->query($check_password);
        $admin_data = $result_password->fetch_assoc();

        if (password_verify($contrasena_actual, $admin_data['contrasena'])) {
            // La contraseña actual es correcta, actualizar con la nueva
            $nueva_contrasena = password_hash($_POST['nueva_contrasena'], PASSWORD_DEFAULT);
            $sql_password = "UPDATE administradores SET contrasena='$nueva_contrasena' WHERE id=$id";

            if ($conn->query($sql_password) === TRUE) {
                $mensaje = "Administrador y contraseña actualizados exitosamente.";
                $tipo = "success";
            } else {
                $mensaje = "Error al actualizar la contraseña: " . $conn->error;
                $tipo = "error";
            }
        } else {
            $mensaje = "La contraseña actual ingresada no es correcta.";
            $tipo = "error";
        }
    }
}

// Eliminar administrador
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["eliminar"])) {
    $id = $_POST['id'];
    $sql = "DELETE FROM administradores WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        $mensaje = "Administrador eliminado exitosamente.";
        $tipo = "success";
    } else {
        $mensaje = "Error al eliminar: " . $conn->error;
        $tipo = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administradores - PAPELERÍA UPEM</title>
    <link rel="stylesheet" href="estilos/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">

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
        /* Estilos para la sección de administradores */
        .admin-container {
            padding: 20px;
        }

        .admin-cards-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: flex-start;
        }

        .admin-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            width: calc(33.33% - 20px);
            display: flex;
            overflow: hidden;
            transition: all 0.3s ease;
            min-height: 160px;
        }

        .admin-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .admin-avatar {
            background: linear-gradient(135deg, #3498db, #1a5276);
            color: white;
            font-size: 2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 80px;
            min-width: 80px;
            height: 100%;
        }

        .admin-info {
            padding: 15px;
            flex-grow: 1;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            width: calc(100% - 80px);
        }

        .admin-info h3 {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 1.2rem;
        }

        .admin-info p {
            margin: 5px 0;
            color: #666;
            font-size: 0.9rem;
        }

        .admin-info p i {
            width: 20px;
            color: #3498db;
        }

        .admin-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            font-size: 0.85rem;
        }

        .admin-role {
            background-color: #e3f2fd;
            color: #1565c0;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 500;
        }

        .admin-estado {
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 500;
        }

        .estado-activo {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .estado-inactivo {
            background-color: #ffebee;
            color: #c62828;
        }

        .admin-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .btn-edit,
        .btn-delete {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }

        .btn-edit {
            background-color: #e3f2fd;
            color: #1565c0;
        }

        .btn-edit:hover {
            background-color: #bbdefb;
        }

        .btn-delete {
            background-color: #ffebee;
            color: #c62828;
        }

        .btn-delete:hover {
            background-color: #ffcdd2;
        }

        .no-data {
            background-color: #f5f5f5;
            padding: 20px;
            text-align: center;
            width: 100%;
            border-radius: 8px;
            color: #666;
        }

        /* Notificación */
        .notificacion {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            font-weight: 500;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease forwards;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .notificacion.success {
            background-color: #4caf50;
        }

        .notificacion.error {
            background-color: #f44336;
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            padding: 20px;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal {
            background-color: white;
            border-radius: 10px;
            padding: 0;
            width: 500px;
            max-width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }

        .modal-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #f8f9fa;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.4rem;
            color: #333;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
            transition: color 0.2s;
        }

        .modal-close:hover {
            color: #333;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            position: sticky;
            bottom: 0;
            background: white;
            border-bottom-left-radius: 10px;
            border-bottom-right-radius: 10px;
        }

        /* Formulario modal */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 1rem;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: #3498db;
            outline: none;
        }

        textarea.form-control {
            min-height: 80px;
            resize: vertical;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.toggle-slider {
            background-color: #2196F3;
        }

        input:checked+.toggle-slider:before {
            transform: translateX(26px);
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-primary {
            background-color: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background-color: #2980b9;
        }

        .btn-secondary {
            background-color: #eee;
            color: #333;
        }

        .btn-secondary:hover {
            background-color: #ddd;
        }

        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        /* Mensaje de confirmación */
        .confirm-message {
            text-align: center;
            padding: 20px 20px 10px;
        }

        .confirm-message i {
            font-size: 4rem;
            color: #e74c3c;
            margin-bottom: 15px;
        }

        .confirm-message h3 {
            margin: 0 0 10px;
            color: #333;
        }

        .confirm-message p {
            color: #666;
            margin-bottom: 15px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .admin-card {
                width: calc(50% - 20px);
            }
        }

        @media (max-width: 768px) {
            .admin-card {
                width: 100%;
            }

            .admin-actions {
                flex-direction: column;
            }

            .btn-edit,
            .btn-delete {
                width: 100%;
                justify-content: center;
            }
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
                <a href="dashboard.php" class="menu-item">🏠 Inicio</a>
                <a href="categoriasAdmin.php" class="menu-item">📁 Categorías</a>
                <a href="subcategoriasAdmin.php" class="menu-item">📂 Subcategorías</a>
                <a href="productosAdmin.php" class="menu-item">📦 Productos</a>
                <a href="historialDeVentas.php" class="menu-item">📊 Historial de Ventas</a>
                <a href="administradores.php" class="menu-item active">👤 Administradores</a>
                <a href="login.php" class="menu-item">🚪 Salir</a>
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
                <h1 class="welcome">Gestión de Administradores</h1>
                <p class="date"></p>
            </div>

            <div class="admin-container">
                <?php if (isset($mensaje)): ?>
                    <div class="notificacion <?php echo $tipo; ?>">
                        <i class="fas fa-<?php echo $tipo == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>

                <?php listarAdministradores($conn); ?>
            </div>
        </div>
    </div>

    <!-- Modal de Edición -->
    <div class="modal-overlay" id="modalEditar">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> Editar Administrador</h2>
                <button class="modal-close" onclick="cerrarModal('modalEditar')">&times;</button>
            </div>
            <form id="formEditar" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit-id">
                    <input type="hidden" name="correo_actual" id="edit-correo-actual">

                    <div class="form-group">
                        <label for="edit-correo"><i class="fas fa-envelope"></i> Nuevo correo:</label>
                        <input type="email" class="form-control" id="edit-correo" name="correo" required>
                    </div>

                    <!-- Campo de verificación para cambio de correo -->
                    <div class="form-group" id="verificar-correo-container" style="display: none;">
                        <label for="verificar-correo"><i class="fas fa-check-circle"></i> Verifica correo
                            actual:</label>
                        <input type="email" class="form-control" id="verificar-correo" name="verificar_correo">
                        <small class="helper-text">Ingresa tu correo actual para confirmar el cambio</small>
                    </div>

                    <div class="form-group">
                        <label for="edit-nombre"><i class="fas fa-user"></i> Nombre:</label>
                        <input type="text" class="form-control" id="edit-nombre" name="nombre" required>
                    </div>

                    <div class="form-group">
                        <label for="edit-apellido"><i class="fas fa-user"></i> Apellido:</label>
                        <input type="text" class="form-control" id="edit-apellido" name="apellido" required>
                    </div>

                    <div class="form-group">
                        <label for="edit-telefono"><i class="fas fa-phone"></i> Teléfono:</label>
                        <input type="text" class="form-control" id="edit-telefono" name="telefono">
                    </div>

                    <div class="form-group">
                        <label for="edit-direccion"><i class="fas fa-map-marker-alt"></i> Dirección:</label>
                        <textarea class="form-control" id="edit-direccion" name="direccion"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit-rol"><i class="fas fa-user-tag"></i> Rol:</label>
                        <select class="form-control" id="edit-rol" name="rol" required>
                            <option value="Administrador">Administrador</option>
                            <option value="Supervisor">Supervisor</option>
                            <option value="Vendedor">Vendedor</option>
                            <option value="Asistente">Asistente</option>
                            <option value="Invitado">Invitado</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Estado:</label>
                        <div>
                            <label class="toggle-switch">
                                <input type="checkbox" id="edit-estado" name="estado" value="1">
                                <span class="toggle-slider"></span>
                            </label>
                            <span id="estado-text" style="margin-left: 10px;">Activo</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <h4><i class="fas fa-key"></i> Cambiar Contraseña</h4>
                        <div class="password-container">
                            <label for="contrasena-actual">Contraseña actual:</label>
                            <input type="password" class="form-control" id="contrasena-actual" name="contrasena_actual">

                            <label for="nueva-contrasena">Nueva contraseña:</label>
                            <input type="password" class="form-control" id="nueva-contrasena" name="nueva_contrasena">

                            <small class="helper-text">Deja en blanco para mantener la contraseña actual</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                        onclick="cerrarModal('modalEditar')">Cancelar</button>
                    <button type="submit" name="editar" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Confirmación para Eliminar -->
    <div class="modal-overlay" id="modalEliminar">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h2>
                <button class="modal-close" onclick="cerrarModal('modalEliminar')">&times;</button>
            </div>
            <form id="formEliminar" method="POST">
                <input type="hidden" name="id" id="delete-id">

                <div class="confirm-message">
                    <i class="fas fa-user-times"></i>
                    <h3>¿Estás seguro?</h3>
                    <p>¿Realmente deseas eliminar al administrador <strong id="admin-name"></strong>?</p>
                    <p>Esta acción no se puede deshacer.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                        onclick="cerrarModal('modalEliminar')">Cancelar</button>
                    <button type="submit" name="eliminar" class="btn btn-danger">Sí, Eliminar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Funciones para los modales
        function abrirModalEditar(id, correo, nombre, apellido, telefono, direccion, estado) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-correo').value = correo;
            document.getElementById('edit-nombre').value = nombre;
            document.getElementById('edit-apellido').value = apellido;
            document.getElementById('edit-telefono').value = telefono || '';
            document.getElementById('edit-direccion').value = direccion || '';

            // Manejar el checkbox del estado
            const estadoCheckbox = document.getElementById('edit-estado');
            estadoCheckbox.checked = estado == 1;
            actualizarTextoEstado(estadoCheckbox.checked);

            document.getElementById('modalEditar').classList.add('active');
        }

        function confirmarEliminar(id, nombre) {
            document.getElementById('delete-id').value = id;
            document.getElementById('admin-name').textContent = nombre;
            document.getElementById('modalEliminar').classList.add('active');
        }

        function cerrarModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        function actualizarTextoEstado(isChecked) {
            document.getElementById('estado-text').textContent = isChecked ? 'Activo' : 'Inactivo';
        }

        // Listener para el cambio de estado
        document.getElementById('edit-estado').addEventListener('change', function () {
            actualizarTextoEstado(this.checked);
            this.value = this.checked ? 1 : 0;
        });

        // Cerrar modales al hacer clic fuera
        window.addEventListener('click', function (event) {
            const modales = document.querySelectorAll('.modal-overlay');
            modales.forEach(modal => {
                if (event.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });

        // Ocultar notificación después de unos segundos
        if (document.querySelector('.notificacion')) {
            setTimeout(() => {
                const notificacion = document.querySelector('.notificacion');
                notificacion.style.opacity = '0';
                setTimeout(() => {
                    notificacion.style.display = 'none';
                }, 300);
            }, 5000);
        }


        document.addEventListener('DOMContentLoaded', function () {
            // Mostrar fecha actual en el formato deseado
            const opciones = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const hoy = new Date();
            document.querySelector('.date').textContent = hoy.toLocaleDateString('es-ES', opciones);

            // Gestionar el toggle de estado
            const toggleEstado = document.getElementById('edit-estado');
            const estadoText = document.getElementById('estado-text');

            if (toggleEstado) {
                toggleEstado.addEventListener('change', function () {
                    estadoText.textContent = this.checked ? 'Activo' : 'Inactivo';
                });
            }

            // Gestionar verificación de correo
            const editCorreo = document.getElementById('edit-correo');
            const editCorreoActual = document.getElementById('edit-correo-actual');
            const verificarCorreoContainer = document.getElementById('verificar-correo-container');

            if (editCorreo && editCorreoActual && verificarCorreoContainer) {
                editCorreo.addEventListener('input', function () {
                    if (this.value !== editCorreoActual.value) {
                        verificarCorreoContainer.style.display = 'block';
                        document.getElementById('verificar-correo').required = true;
                    } else {
                        verificarCorreoContainer.style.display = 'none';
                        document.getElementById('verificar-correo').required = false;
                    }
                });
            }
        });

        // Función para abrir el modal de editar
        function abrirModalEditar(id, correo, nombre, apellido, telefono, direccion, estado, rol) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-correo').value = correo;
            document.getElementById('edit-correo-actual').value = correo;
            document.getElementById('edit-nombre').value = nombre;
            document.getElementById('edit-apellido').value = apellido;
            document.getElementById('edit-telefono').value = telefono || '';
            document.getElementById('edit-direccion').value = direccion || '';
            document.getElementById('edit-estado').checked = estado == 1;
            document.getElementById('estado-text').textContent = estado == 1 ? 'Activo' : 'Inactivo';
            document.getElementById('edit-rol').value = rol;

            // Reiniciar campos de contraseña
            document.getElementById('contrasena-actual').value = '';
            document.getElementById('nueva-contrasena').value = '';

            // Ocultar verificación de correo inicial
            document.getElementById('verificar-correo-container').style.display = 'none';
            document.getElementById('verificar-correo').value = '';

            document.getElementById('modalEditar').classList.add('active');
        }

        // Función para confirmar eliminación
        function confirmarEliminar(id, nombre) {
            document.getElementById('delete-id').value = id;
            document.getElementById('admin-name').textContent = nombre;
            document.getElementById('modalEliminar').classList.add('active');
        }

        // Función para cerrar modales
        function cerrarModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
    </script>


</body>

</html>

<?php $conn->close(); ?>