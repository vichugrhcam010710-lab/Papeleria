<?php
include 'conexion.php'; // Conexión a la base de datos

// Obtener el número de productos en el carrito
$total_items = 0;
$sql_cart_count = "SELECT SUM(cantidad) as total FROM carrito";
$result_cart = $conn->query($sql_cart_count);
if ($result_cart && $row_cart = $result_cart->fetch_assoc()) {
    $total_items = $row_cart['total'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ofertas - PAPELERIA UPEM</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="estilos/ofertas.css">


    <style>
        .product-description {
            font-size: 0.9rem;
            color: #666;
            margin-top: 10px;
            margin-bottom: 10px;
            line-height: 1.4;
            max-height: 60px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            text-overflow: ellipsis;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div>
                    <h1><span class="header-icon"><i class="fas fa-tags"></i></span> Productos en Oferta</h1>
                    <div class="subtitle">Las mejores ofertas al mejor precio</div>
                </div>
                <div class="header-right">
                    <a href="carrito.php" class="mini-cart" id="miniCart">
                        <i class="fas fa-shopping-cart cart-icon"></i>
                        <span class="cart-text">Mi Carrito</span>
                        <span class="cart-count" id="cartCount"><?= $total_items ?></span>
                    </a>
                    <a href="inicio.php" class="back-button">
                        <span class="back-icon"><i class="fas fa-arrow-left"></i></span> Regresar al Inicio
                    </a>
                </div>
            </div>
        </header>
        
        <div class="offers-banner">
            <h2><i class="fas fa-bolt"></i> ¡Aprovecha nuestras ofertas especiales!</h2>
            <p>Precios increíbles en productos seleccionados. Ofertas por tiempo limitado.</p>
        </div>
        
        <div class="product-grid">
            <?php
            // Consultar productos en oferta
            $sql = "SELECT *, ((precio - precio_oferta) / precio * 100) AS porcentaje_descuento FROM productos WHERE precio_oferta > 0 AND activo = 1";
$result = $conn->query($sql);

            
            if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()):
                    $descuento = round($row['porcentaje_descuento']);
                    $ahorro = $row['precio'] - $row['precio_oferta'];
            ?>
            <div class="product-card">
                <div class="discount-badge">-<?= $descuento ?>%</div>
                <div class="hot-deal-badge">
                    <span class="hot-deal-icon"><i class="fas fa-fire"></i></span> Oferta
                </div>
                
                <div class="product-img-container">
                    <img src="<?= $row['imagen'] ?>" alt="<?= $row['nombre_producto'] ?>" class="product-img">
                </div>
                
                <div class="product-info">
                    <h2 class="product-name"><?= $row['nombre_producto'] ?></h2>
                    
                    <!-- Añadir la descripción del producto -->
                    <p class="product-description"><?= $row['descripcion'] ?></p>
                    
                    <div class="price-container">
                        <span class="product-price-original">Precio Normal: $<?= number_format($row['precio'], 2) ?></span>
                        <span class="product-price-offer">$<?= number_format($row['precio_oferta'], 2) ?></span>
                        <div class="savings">¡Ahorras $<?= number_format($ahorro, 2) ?>!</div>
                    </div>
                    
                    <button type="button" class="cart-button" data-product-id="<?= $row['id_producto'] ?>">
                        <i class="fas fa-shopping-cart"></i> Agregar al carrito
                    </button>
                </div>
            </div>
            <?php
                endwhile;
            else:
            ?>
            <div class="no-offers">
                <div class="no-offers-icon"><i class="fas fa-exclamation-circle"></i></div>
                <h2>No hay ofertas disponibles</h2>
                <p>En este momento no tenemos productos en oferta. ¡Vuelve pronto para descubrir nuevas promociones!</p>
                <a href="inicio.php" class="back-button" style="margin-top: 20px; display: inline-flex; align-items: center;">
                    <i class="fas fa-home" style="margin-right: 8px;"></i> Volver al inicio
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Notificación de carrito -->
    <div class="cart-notification" id="cartNotification">
        <i class="fas fa-check-circle"></i>
        <span>Producto agregado al carrito</span>
    </div>

    <!-- jQuery para AJAX -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="scripts/ofertas.js"></script>



</body>
</html>