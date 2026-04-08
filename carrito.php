<?php
include 'conexion.php';
include 'generar_recibo.php';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="estilos/carrito.css">

</head>

<body>
    <div class="container">
        <header>
            <h1><span class="cart-icon"><i class="fas fa-shopping-cart"></i></span> Carrito de Compras</h1>
            <div class="subtitle">Revisa tus productos y genera tu recibo</div>
        </header>

        <?php if (isset($_GET['mensaje'])): ?>
            <p style="color: green; font-weight: bold; text-align: center; margin: 10px 0;">
                <?= html_entity_decode($_GET['mensaje']); ?>
            </p>
        <?php endif; ?>

        <?php
        $sql = "SELECT 
                    c.id_carrito, 
                    p.nombre_producto, 
                    p.precio_oferta, 
                    p.precio, 
                    c.cantidad, 
                    (IF(p.precio_oferta > 0, p.precio_oferta, p.precio) * c.cantidad) AS precio_total,
                    (IF(p.precio_oferta > 0, (p.precio - p.precio_oferta) * c.cantidad, 0)) AS ahorro_total
                FROM carrito c
                JOIN productos p ON c.id_producto = p.id_producto";
        $result = $conn->query($sql);
        $gran_total = 0;
        $ahorro_total_general = 0;
        $items_count = 0;

        if ($result && $result->num_rows > 0):
            $items_count = $result->num_rows;
            ?>

            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Total</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    while ($row = $result->fetch_assoc()):
                        $precio_normal = $row['precio'];
                        $precio_oferta = $row['precio_oferta'] > 0 ? $row['precio_oferta'] : $precio_normal;
                        $ahorro_total = $row['ahorro_total'];
                        $gran_total += $row['precio_total'];
                        $ahorro_total_general += $ahorro_total;
                        ?>
                        <tr>
                            <td class="product-name"><?= $row['nombre_producto'] ?></td>
                            <td>
                                <form class="quantity-control">
                                    <input type="hidden" name="id_carrito" value="<?= $row['id_carrito'] ?>">
                                    <input type="number" name="cantidad" value="<?= $row['cantidad'] ?>" min="1"
                                        class="quantity-input" data-id="<?= $row['id_carrito'] ?>">
                                </form>
                            </td>

                            <td class="price">
                                <?php if ($row['precio_oferta'] > 0): ?>
                                    <div class="original-price">$<?= number_format($precio_normal, 2) ?></div>
                                    <div>$<?= number_format($precio_oferta, 2) ?></div>
                                <?php else: ?>
                                    $<?= number_format($precio_normal, 2) ?>
                                <?php endif; ?>
                            </td>
                            <td class="total-price">$<?= number_format($row['precio_total'], 2) ?></td>
                            <td>
                                <form method="POST" action="eliminar_carrito.php">
                                    <input type="hidden" name="id_carrito" value="<?= $row['id_carrito'] ?>">
                                    <button type="submit" class="btn btn-remove">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="cart-summary">
                <div class="summary-row">
                    <span class="summary-label">Subtotal (<?= $items_count ?> productos):</span>
                    <span class="summary-value">$<?= number_format($gran_total + $ahorro_total_general, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Ahorro total:</span>
                    <span class="summary-value total-saving">-$<?= number_format($ahorro_total_general, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Total a pagar:</span>
                    <span class="summary-value grand-total">$<?= number_format($gran_total, 2) ?></span>
                </div>
            </div>

            <div class="receipt-form">
                <form method="POST" action="generar_recibo.php" id="formularioRecibo">
                    <div class="form-group">
                        <label for="nombre">Nombre del cliente:</label>
                        <input type="text" id="nombre" name="nombre" required class="form-input">
                    </div>

                    <div class="form-group email-field">
                        <label for="correo">Correo electrónico:</label>
                        <div class="email-input-container">
                            <i class="fas fa-envelope email-icon"></i>
                            <input type="email" id="correo" name="correo" required class="form-input email-input"
                                placeholder="Tu correo electrónico">
                        </div>
                        <p class="email-hint">Recibirás tu recibo en este correo electrónico</p>
                    </div>

                    <input type="hidden" name="tipo_contacto" id="tipo_contacto" value="correo">

                    <button type="submit" class="btn-generate-receipt">
                        <span class="btn-icon"><i class="fas fa-file-pdf"></i></span> Generar Recibo
                    </button>
                </form>
            </div>

            <div class="actions">
                <a href="inicio.php" class="action-btn btn-continue">
                    <span class="btn-icon"><i class="fas fa-arrow-left"></i></span> Continuar Comprando
                </a>
            </div>

        <?php else: ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                <h2>Tu carrito está vacío</h2>
                <p>Parece que aún no has añadido productos a tu carrito.</p>
                <div style="margin-top: 30px;">
                    <a href="inicio.php" class="action-btn btn-continue">
                        <span class="btn-icon"><i class="fas fa-store"></i></span> Ir a la Tienda
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="scripts/carrito.js"></script>



</html>