<?php
require('fpdf/fpdf.php'); // Biblioteca FPDF para generar el PDF
include 'conexion.php'; // Conexión a la base de datos

// Configurar zona horaria y codificación
header("Content-Type: text/html; charset=UTF-8");
date_default_timezone_set('America/Mexico_City');

// Importar las clases de PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Incluir PHPMailer con la ruta correcta
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';

$mensaje_recibo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombre']) && isset($_POST['tipo_contacto'])) {
    // Convertir a UTF-8 los datos enviados desde el formulario
    $nombre = htmlspecialchars(mb_convert_encoding($_POST['nombre'], 'UTF-8', 'auto'));
    $tipo_contacto = $_POST['tipo_contacto'];
    
    // Inicializar variables
    $telefono = null;
    $correo = null;
    
    // Obtener datos según el tipo de contacto seleccionado
    if ($tipo_contacto === 'whatsapp' && isset($_POST['telefono'])) {
        $telefono = htmlspecialchars(mb_convert_encoding($_POST['telefono'], 'UTF-8', 'auto'));
    } elseif ($tipo_contacto === 'correo' && isset($_POST['correo'])) {
        $correo = htmlspecialchars(mb_convert_encoding($_POST['correo'], 'UTF-8', 'auto'));
    } else {
        // Si no se proporciona ningún dato de contacto válido
        $mensaje_recibo = "Error: Se requiere información de contacto válida.";
        header("Location: carrito.php?mensaje=" . urlencode($mensaje_recibo));
        exit();
    }

    // Obtener fecha y hora de la compra
    $fecha_hora_compra = date("Y-m-d H:i:s");

    // Consultar los productos en el carrito
    $sql = "SELECT 
                p.id_producto,
                p.nombre_producto, 
                p.precio_oferta, 
                p.precio, 
                c.cantidad, 
                (IF(p.precio_oferta > 0, p.precio_oferta, p.precio) * c.cantidad) AS precio_total,
                (IF(p.precio_oferta > 0, (p.precio - p.precio_oferta) * c.cantidad, 0)) AS ahorro_total
            FROM carrito c
            JOIN productos p ON c.id_producto = p.id_producto";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        // Generar el PDF en tamaño carta
        $pdf = new FPDF('P', 'mm', 'Letter');
        $pdf->AddPage();
        
        // Definir colores para el diseño minimalista
        $color_primario = [41, 128, 185]; // Azul
        $color_secundario = [44, 62, 80]; // Gris oscuro
        $color_acento = [46, 204, 113]; // Verde para ahorros
        $color_alerta = [231, 76, 60]; // Rojo para el precio anterior
        
        // Cabecera con logo y título
        $pdf->SetFont('Arial', 'B', 24);
        $pdf->SetTextColor($color_primario[0], $color_primario[1], $color_primario[2]);
        $pdf->Cell(0, 20, utf8_decode('PAPELERÍA UPEM'), 0, 1, 'C');
        
        // Línea divisoria
        $pdf->SetDrawColor($color_primario[0], $color_primario[1], $color_primario[2]);
        $pdf->Line(20, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(5);
        
        // Información del recibo
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetTextColor($color_secundario[0], $color_secundario[1], $color_secundario[2]);
        $pdf->Cell(0, 10, utf8_decode('RECIBO DE COMPRA'), 0, 1, 'C');
        
        // Fecha y número de recibo
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(0, 8, utf8_decode("Fecha y hora: " . date("d/m/Y H:i", strtotime($fecha_hora_compra))), 0, 1, 'R');
        $pdf->Cell(0, 8, utf8_decode("No. Recibo: " . time()), 0, 1, 'R');
        $pdf->Ln(5);
        
        // Datos del cliente en un cuadro con borde sutil
        $pdf->SetFillColor(245, 245, 245);
        $pdf->SetDrawColor(200, 200, 200);
        
        $pdf->SetXY(25, $pdf->GetY() + 5);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(30, 6, utf8_decode('Cliente:'), 0, 0);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 6, utf8_decode($nombre), 0, 1);
        
        // Mostrar información de contacto según el tipo seleccionado
        if ($telefono) {
            $pdf->SetX(25);
            $pdf->SetFont('Arial', 'B', 11);
            $pdf->Cell(30, 6, utf8_decode('Teléfono:'), 0, 0);
            $pdf->SetFont('Arial', '', 11);
            $pdf->Cell(0, 6, utf8_decode($telefono), 0, 1);
        } elseif ($correo) {
            $pdf->SetX(25);
            $pdf->SetFont('Arial', 'B', 11);
            $pdf->Cell(30, 6, utf8_decode('Correo:'), 0, 0);
            $pdf->SetFont('Arial', '', 11);
            $pdf->Cell(0, 6, utf8_decode($correo), 0, 1);
        }
        
        $pdf->Ln(10);
        
        // Título de la tabla
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->SetTextColor($color_secundario[0], $color_secundario[1], $color_secundario[2]);
        $pdf->Cell(0, 10, utf8_decode('DETALLE DE COMPRA'), 0, 1, 'L');
        
        // Cabecera de la tabla
        $pdf->SetFillColor($color_primario[0], $color_primario[1], $color_primario[2]);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(80, 8, utf8_decode('Producto'), 1, 0, 'C', true);
        $pdf->Cell(25, 8, utf8_decode('Precio'), 1, 0, 'C', true);
        $pdf->Cell(25, 8, utf8_decode('Cantidad'), 1, 0, 'C', true);
        $pdf->Cell(30, 8, utf8_decode('Ahorro'), 1, 0, 'C', true);
        $pdf->Cell(30, 8, utf8_decode('Subtotal'), 1, 1, 'C', true);
        
        // Detalle de productos
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFillColor(245, 245, 245);
        
        $gran_total = 0;
        $ahorro_total_general = 0;
        $fill = false;

        while ($row = $result->fetch_assoc()) {
            // Preparar datos para mostrar
            $producto_nombre = utf8_decode($row['nombre_producto']);
            $precio_normal = $row['precio'];
            $precio_oferta = $row['precio_oferta'] > 0 ? $row['precio_oferta'] : $row['precio'];
            $cantidad = $row['cantidad'];
            $total_producto = $row['precio_total'];
            $ahorro_producto = $row['ahorro_total'];
            
            $gran_total += $total_producto;
            $ahorro_total_general += $ahorro_producto;

            // Alternar colores para filas
            $fill = !$fill;
            
            // Reducir el tamaño de la fuente si el nombre es muy largo
            $longitudNombre = strlen($producto_nombre);
            $tamanioFuente = $longitudNombre > 40 ? 8 : 10;
            $pdf->SetFont('Arial', '', $tamanioFuente);
            
            // Mostrar el producto con MultiCell para nombres largos
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            $pdf->MultiCell(80, 8, $producto_nombre, 'LR', 'L', $fill);
            $y2 = $pdf->GetY();
            $height = $y2 - $y;
            
            // Restaurar posición para el resto de la fila
            $pdf->SetXY($x + 80, $y);
            
            // Mostrar los precios de forma diferente si hay oferta
            if ($row['precio_oferta'] > 0) {
                $pdf->SetFont('Arial', '', 8);
                // Precio con oferta: muestra el precio anterior tachado y el nuevo
                $pdf->Cell(25, $height, '$' . number_format($precio_normal, 2) . ' --- $' . number_format($precio_oferta, 2), 'LR', 0, 'C', $fill);
            } else {
                $pdf->SetFont('Arial', '', 10);
                $pdf->Cell(25, $height, '$' . number_format($precio_normal, 2), 'LR', 0, 'C', $fill);
            }
            
            // Cantidad
            $pdf->Cell(25, $height, $cantidad, 'LR', 0, 'C', $fill);
            
            // Ahorro (con color de acento si hay ahorro)
            if ($ahorro_producto > 0) {
                $pdf->SetTextColor($color_acento[0], $color_acento[1], $color_acento[2]);
                $pdf->Cell(30, $height, '$' . number_format($ahorro_producto, 2), 'LR', 0, 'C', $fill);
                $pdf->SetTextColor(0, 0, 0); // Restaurar color
            } else {
                $pdf->Cell(30, $height, '-', 'LR', 0, 'C', $fill);
            }
            
            // Subtotal
            $pdf->Cell(30, $height, '$' . number_format($total_producto, 2), 'LR', 0, 'C', $fill);
            
            // Mover a la siguiente línea y dibujar una línea horizontal
            $pdf->Ln();
            $pdf->Line($x, $pdf->GetY(), $x + 190, $pdf->GetY());
            
            // Registrar la venta en la tabla ventas con información de contacto adecuada
            $sql_insert = "INSERT INTO ventas (fecha_hora, nombre_cliente, telefono_cliente, correo_cliente, id_producto, cantidad, precio_total)
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql_insert);
            $stmt->bind_param("ssssidd", $fecha_hora_compra, $nombre, $telefono, $correo, $row['id_producto'], $row['cantidad'], $total_producto);
            $stmt->execute();
            $stmt->close();
        }
        
        // Totales
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(130, 8, utf8_decode('Total Ahorro:'), 1, 0, 'R', true);
        $pdf->SetTextColor($color_acento[0], $color_acento[1], $color_acento[2]);
        $pdf->Cell(60, 8, '$' . number_format($ahorro_total_general, 2), 1, 1, 'C', true);
        
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(130, 8, utf8_decode('Total a Pagar:'), 1, 0, 'R', true);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetTextColor($color_primario[0], $color_primario[1], $color_primario[2]);
        $pdf->Cell(60, 8, '$' . number_format($gran_total, 2), 1, 1, 'C', true);
        
        // Pie de página (justo después de la tabla de productos)
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 10);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 10, utf8_decode('¡Gracias por tu compra! Esperamos verte pronto.'), 0, 1, 'C');
        
        // Línea divisoria final
        $pdf->SetDrawColor($color_primario[0], $color_primario[1], $color_primario[2]);
        $pdf->Line(20, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(5);
        
        // Información de contacto de la tienda
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 5, utf8_decode('PAPELERÍA UPEM'), 0, 1, 'C');
        $pdf->Cell(0, 5, utf8_decode('Tel: (55) 1234-5678 - Email: contacto@papeleria-upem.com'), 0, 1, 'C');
        $pdf->Cell(0, 5, utf8_decode('www.papeleria-upem.com'), 0, 1, 'C');

        // Guardar el PDF en el servidor
        $file_path = 'recibos/recibo_' . time() . '.pdf';
        $pdf->Output('F', $file_path);

        // Si hay correo electrónico disponible, enviar el PDF por correo
        if ($correo) {
            // Enviar el PDF por correo con PHPMailer
            $mail = new PHPMailer(true);
            try {
                // Configurar Gmail SMTP
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'hugol0711r@gmail.com'; // Conservar el correo original
                $mail->Password = 'ewnwolvqenhdfuxc'; // Conservar la contraseña de aplicación original
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Configurar remitente y destinatario
                $mail->setFrom('hugol0711r@gmail.com', 'Papeleria UPEM');
                $mail->addAddress($correo, $nombre);

                // Adjuntar el archivo PDF
                $mail->addAttachment($file_path);

                // Contenido del mensaje
                $mail->isHTML(true);
                $mail->Subject = 'Recibo de compra - Papeleria UPEM';
                $mail->Body    = 'Gracias por tu compra. En este correo encontrarás tu recibo en PDF adjunto.';

                $mail->SMTPOptions = array(
    'ssl' => array(
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true
    )
);
                
                // Enviar el correo
                $mail->send();
                $mensaje_recibo = "Recibo generado con éxito y enviado por correo. <a href='$file_path' download>Descargar Recibo</a>";
            } catch (Exception $e) {
                $mensaje_recibo = "Recibo generado con éxito pero hubo un error al enviar el correo: {$mail->ErrorInfo}. <a href='$file_path' download>Descargar Recibo</a>";
            }
        } else {
            $mensaje_recibo = "Recibo generado con éxito. <a href='$file_path' download>Descargar Recibo</a>";
        }

        // Vaciar el carrito
        $sql_vaciar_carrito = "DELETE FROM carrito";
        if (!$conn->query($sql_vaciar_carrito)) {
            $mensaje_recibo .= " (No se pudo vaciar el carrito).";
        }
    } else {
        $mensaje_recibo = "No hay productos en el carrito.";
    }

    // Redirigir al carrito con el mensaje
    header("Location: carrito.php?mensaje=" . urlencode($mensaje_recibo));
    exit();
}

// Función para crear rectángulos con esquinas redondeadas
class PDF extends FPDF {
    function RoundedRect($x, $y, $w, $h, $r, $style = '') {
        $k = $this->k;
        $hp = $this->h;
        if($style=='F')
            $op='f';
        elseif($style=='FD' || $style=='DF')
            $op='B';
        else
            $op='S';
        $MyArc = 4/3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m',($x+$r)*$k,($hp-$y)*$k ));
        $xc = $x+$w-$r;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l', $xc*$k,($hp-$y)*$k ));

        $this->_Arc($xc + $r*$MyArc, $yc - $r, $xc + $r, $yc - $r*$MyArc, $xc + $r, $yc);
        $xc = $x+$w-$r;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',($x+$w)*$k,($hp-$yc)*$k));
        $this->_Arc($xc + $r, $yc + $r*$MyArc, $xc + $r*$MyArc, $yc + $r, $xc, $yc + $r);
        $xc = $x+$r;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',$xc*$k,($hp-($y+$h))*$k));
        $this->_Arc($xc - $r*$MyArc, $yc + $r, $xc - $r, $yc + $r*$MyArc, $xc - $r, $yc);
        $xc = $x+$r ;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l',($x)*$k,($hp-$yc)*$k ));
        $this->_Arc($xc - $r, $yc - $r*$MyArc, $xc - $r*$MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    function _Arc($x1, $y1, $x2, $y2, $x3, $y3) {
        $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $x1*$this->k, ($h-$y1)*$this->k,
            $x2*$this->k, ($h-$y2)*$this->k, $x3*$this->k, ($h-$y3)*$this->k));
    }
}
?>