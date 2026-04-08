<?php
include 'conexion.php'; // Asegúrate de que la ruta sea correcta

// Recibir los datos del formulario
$nombre = $_POST['nombre'];
$apellido = $_POST['apellido'];
$correo = $_POST['correo'];
$contrasena = password_hash($_POST['contrasena'], PASSWORD_DEFAULT);
$telefono = $_POST['telefono'];
$direccion = $_POST['direccion'];
$clave_acceso = $_POST['clave_acceso'];

// Verificar si el correo ya está registrado
$sql_verificar = "SELECT * FROM administradores WHERE correo = ?";
$stmt_verificar = $conn->prepare($sql_verificar);
$stmt_verificar->bind_param("s", $correo);
$stmt_verificar->execute();
$result = $stmt_verificar->get_result();

if ($result->num_rows > 0) {
    // Correo ya registrado
    $mensaje = "El correo ya está registrado. Por favor, utiliza otro.";
    header("Location: registro.php?mensaje=" . urlencode($mensaje));
} else {
    // Verificar si la clave de acceso es válida y no usada
    $sql_clave = "SELECT * FROM claves_acceso WHERE clave = ? AND usada = 0";
    $stmt_clave = $conn->prepare($sql_clave);
    $stmt_clave->bind_param("s", $clave_acceso);
    $stmt_clave->execute();
    $result_clave = $stmt_clave->get_result();

    if ($result_clave->num_rows > 0) {
        // Registrar nuevo administrador
        $sql_insertar = "INSERT INTO administradores (nombre, apellido, correo, contrasena, telefono, direccion, fecha_registro)
                         VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)";
        $stmt_insertar = $conn->prepare($sql_insertar);
        $stmt_insertar->bind_param("ssssss", $nombre, $apellido, $correo, $contrasena, $telefono, $direccion);

        if ($stmt_insertar->execute()) {
            // Marcar la clave como usada
            $sql_update_clave = "UPDATE claves_acceso SET usada = 1, fecha_uso = CURRENT_TIMESTAMP WHERE clave = ?";
            $stmt_update_clave = $conn->prepare($sql_update_clave);
            $stmt_update_clave->bind_param("s", $clave_acceso);
            $stmt_update_clave->execute();

            $mensaje = "Registro exitoso.";
            header("Location: registro.php?mensaje=" . urlencode($mensaje));
        } else {
            $mensaje = "Hubo un error al registrarte. Inténtalo nuevamente.";
            header("Location: registro.php?mensaje=" . urlencode($mensaje));
        }
    } else {
        $mensaje = "Clave de acceso inválida o ya usada.";
        header("Location: registro.php?mensaje=" . urlencode($mensaje));
    }
}
?>





