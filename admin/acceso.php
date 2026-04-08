<?php
include 'conexion.php';
session_start();

// Configura la zona horaria (si es necesario)
date_default_timezone_set('America/Mexico_City'); // Ajusta la zona horaria a la Ciudad de México

// Verificar si se enviaron los datos necesarios
if (isset($_POST['correo']) && isset($_POST['contrasena'])) {
    $correo = $_POST['correo'];
    $contrasena = $_POST['contrasena'];

    // Validación básica de los campos (puedes agregar más si es necesario)
    if (empty($correo) || empty($contrasena)) {
        $mensaje = "Por favor, complete todos los campos.";
        header("Location: login.php?mensaje=" . urlencode($mensaje));
        exit();
    }

    // Preparar la consulta para verificar el administrador
    $sql = "SELECT * FROM administradores WHERE correo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();

    // Verificar si el administrador existe y si la contraseña es correcta
    if ($admin && password_verify($contrasena, $admin['contrasena'])) {
        // Guardar el último acceso
        $ultimo_acceso = date('Y-m-d H:i:s'); // Obtener la fecha y hora actual
        $sql_update = "UPDATE administradores SET ultimo_acceso = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $ultimo_acceso, $admin['id']);
        $stmt_update->execute();
        $stmt_update->close();

        $_SESSION['admin_id'] = $admin['id'];
        header("Location: dashboard.php");
    } else {
        $mensaje = "Correo o contraseña incorrectos";
        header("Location: login.php?mensaje=" . urlencode($mensaje));
    }

    // Cerrar la sentencia y la conexión
    $stmt->close();
    $conn->close();
} else {
    // Si los campos no fueron enviados correctamente
    $mensaje = "Por favor, complete todos los campos.";
    header("Location: login.php?mensaje=" . urlencode($mensaje));
}
?>
