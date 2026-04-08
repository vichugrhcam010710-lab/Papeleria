<?php
include 'conexion.php'; // Conexión a la base de datos

// Obtener los parámetros de categoría y subcategoría
$id_categoria = isset($_GET['categoria']) ? (int) $_GET['categoria'] : null;
$id_subcategoria = isset($_GET['subcategoria']) ? (int) $_GET['subcategoria'] : null;

$sql = "SELECT * FROM productos WHERE activo = 1"; // Solo productos activos

// Filtrar por categoría o subcategoría si están definidos
if ($id_categoria) {
    $sql .= " AND id_categoria = $id_categoria";
}

if ($id_subcategoria) {
    $sql .= " AND id_subcategoria = $id_subcategoria";
}


// Obtener el nombre de la categoría si está definida
$categoria_nombre = "Todos los productos";
if ($id_categoria) {
    $cat_sql = "SELECT nombre_categoria FROM categorias WHERE id_categoria = $id_categoria";
    $cat_result = $conn->query($cat_sql);
    if ($cat_result && $cat_result->num_rows > 0) {
        $cat_row = $cat_result->fetch_assoc();
        $categoria_nombre = $cat_row['nombre_categoria'];
    }
}

// Obtener el nombre de la subcategoría si está definida
$subcategoria_nombre = "";
if ($id_subcategoria) {
    $subcat_sql = "SELECT nombre_subcategoria FROM subcategorias WHERE id_subcategoria = $id_subcategoria";
    $subcat_result = $conn->query($subcat_sql);
    if ($subcat_result && $subcat_result->num_rows > 0) {
        $subcat_row = $subcat_result->fetch_assoc();
        $subcategoria_nombre = " - " . $subcat_row['nombre_subcategoria'];
    }
}

$result = $conn->query($sql);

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
    <title>Productos - Papeleria UPEM</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="estilos/productos.css">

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
                    <h1><?= $categoria_nombre . $subcategoria_nombre ?></h1>
                    <div class="subtitle">Encuentra los mejores productos al mejor precio</div>
                </div>
                <div class="buttons-container">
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



        <div class="product-grid">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()):
                    // Calcular el porcentaje de descuento si hay oferta
                    $discount_percentage = 0;
                    if ($row['precio_oferta'] > 0) {
                        $discount_percentage = round(100 - (($row['precio_oferta'] / $row['precio']) * 100));
                    }
                    ?>
                    <div class="product-card">
                        <?php if ($row['precio_oferta'] > 0): ?>
                            <div class="offer-badge"><i class="fas fa-bolt"></i> ¡En Oferta!</div>
                            <div class="discount-percentage">-<?= $discount_percentage ?>%</div>
                        <?php endif; ?>

                        <div class="product-img-container">
                            <img src="<?= $row['imagen'] ?>" alt="<?= $row['nombre_producto'] ?>" class="product-img">
                        </div>

                        <div class="product-info">
                            <h2 class="product-name"><?= $row['nombre_producto'] ?></h2>

                            <!-- Añadir la descripción del producto -->
                            <p class="product-description"><?= $row['descripcion'] ?></p>

                            <div class="product-price-container">
                                <?php if ($row['precio_oferta'] > 0): ?>
                                    <span class="price-original">$<?= number_format($row['precio'], 2) ?></span>
                                    <span class="product-price-offer">$<?= number_format($row['precio_oferta'], 2) ?></span>
                                <?php else: ?>
                                    <span class="product-price">$<?= number_format($row['precio'], 2) ?></span>
                                <?php endif; ?>
                            </div>

                            <button type="button" class="cart-button" data-product-id="<?= $row['id_producto'] ?>">
                                <i class="fas fa-shopping-cart"></i> Agregar al carrito
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-products">
                    <div class="no-products-icon"><i class="fas fa-search"></i></div>
                    <h2>No se encontraron productos</h2>
                    <p>No hay productos disponibles para esta categoría o subcategoría.</p>
                    <a href="inicio.php" class="back-button" style="margin-top: 20px;">
                        <i class="fas fa-home"></i> Volver al inicio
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
    <script src="scripts/productos.js"></script>

</body>

</html>