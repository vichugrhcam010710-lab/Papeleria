<?php
include 'conexion.php'; // Conexión a la base de datos

$sql_productos = "SELECT * FROM productos WHERE es_popular = 1 AND activo = 1 LIMIT 4";
$result_productos = $conn->query($sql_productos);


// Consultar categorías y subcategorías para el menú
$sql_menu = "SELECT c.id_categoria, c.nombre_categoria, s.id_subcategoria, s.nombre_subcategoria
        FROM categorias c
        LEFT JOIN subcategorias s ON c.id_categoria = s.id_categoria
        ORDER BY c.nombre_categoria, s.nombre_subcategoria";

$result_menu = $conn->query($sql_menu);

// Arreglo para organizar las categorías y subcategorías
$menu = [];
if ($result_menu && $result_menu->num_rows > 0) {
    while ($row = $result_menu->fetch_assoc()) {
        $id_categoria = $row['id_categoria'];
        if (!isset($menu[$id_categoria])) {
            $menu[$id_categoria] = [
                'nombre_categoria' => $row['nombre_categoria'],
                'subcategorias' => []
            ];
        }
        if (!empty($row['id_subcategoria'])) {
            $menu[$id_categoria]['subcategorias'][] = [
                'id_subcategoria' => $row['id_subcategoria'],
                'nombre_subcategoria' => $row['nombre_subcategoria']
            ];
        }
    }
}

// Consultar la cantidad total de productos en el carrito
$sql_carrito = "SELECT SUM(cantidad) AS total_productos FROM carrito";
$result_carrito = $conn->query($sql_carrito);
$total_productos = 0;

if ($result_carrito && $row_carrito = $result_carrito->fetch_assoc()) {
    $total_productos = $row_carrito['total_productos'] ?: 0;
}

// Consultar categorías destacadas
$sql_categorias = "SELECT * FROM categorias WHERE es_destacada = 1 LIMIT 3";
$result_categorias = $conn->query($sql_categorias);

// Consultar todas las categorías para el carrusel
$sql_categorias_carrusel = "SELECT id_categoria, nombre_categoria, imagen, descripcion FROM categorias ORDER BY nombre_categoria";
$result_categorias_carrusel = $conn->query($sql_categorias_carrusel);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PAPELERÍA UPEM</title>
    <!-- Agregar fuentes de Google -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="estilos/inicio.css">

    <style>
        .product-description {
            font-size: 0.9rem;
            color: #666;
            margin: 5px 0 10px;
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
    <header>
        <!-- Barra superior con información de contacto -->
        <div class="header-top">
            <div class="container">
                <div class="contact-info">
                    <a href="tel:+5637705889"><i class="fas fa-phone"></i>5637705889</a>
                    <a href="mailto:hugol0711r@gmail.com"><i class="fas fa-envelope"></i>hugol0711r@gmail.com</a>
                </div>
                <div class="social-links">
                    <a href="https://www.facebook.com/share/16fuN7GbG7/?mibextid=wwXIfr" aria-label="Facebook"><i
                            class="fab fa-facebook-f"></i></a>
                    <a href="https://www.instagram.com/yungshiinee?igsh=ZWxpbm5vd3Vub3E1&utm_source=qr"
                        aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="https://wa.me/5637705889" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
        </div>

        <!-- Barra de navegación principal -->
        <div class="container">
            <nav class="navbar">
                <a href="inicio.php" class="logo">
                    <img src="imagenes/logo.png" alt="Logo de PAPELERÍA UPEM">
                    <span class="logo-text">PAPELERÍA UPEM</span>
                </a>

                <div class="nav-menu">
                    <button id="menu-icon"><i class="fas fa-bars"></i> Categorías</button>
                    <ul id="menu-categorias">
                        <?php foreach ($menu as $id_categoria => $categoria): ?>
                            <li>
                                <a href="productos.php?categoria=<?= $id_categoria ?>">
                                    <?= $categoria['nombre_categoria'] ?>
                                </a>
                                <?php if (!empty($categoria['subcategorias'])): ?>
                                    <ul class="subcategorias">
                                        <?php foreach ($categoria['subcategorias'] as $subcategoria): ?>
                                            <li>
                                                <a
                                                    href="productos.php?categoria=<?= $id_categoria ?>&subcategoria=<?= $subcategoria['id_subcategoria'] ?>">
                                                    <?= $subcategoria['nombre_subcategoria'] ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="nav-actions">
                    <div class="search-bar">
                        <input type="text" id="busqueda" placeholder="¿Qué estás buscando?">
                        <button id="boton-busqueda"><i class="fas fa-search"></i></button>
                    </div>
                    <nav>
                        <a href="carrito.php" class="cart-button">
                            <i class="fas fa-shopping-cart cart-icon"></i>
                            <span class="cart-count" id="cart-count"><?= $total_productos ?></span>
                        </a>
                    </nav>
                </div>
            </nav>
        </div>
    </header>

    <!-- Notificación de producto añadido al carrito -->
    <div class="cart-notification" id="cartNotification">
        <i class="fas fa-check-circle"></i>
        <span id="notificationMessage">Producto añadido al carrito</span>
    </div>

    <main>
        <div class="container">
            <!-- Título de bienvenida -->
            <div class="title-container">
                <h1>PAPELERÍA UPEM</h1>
                <p>Todo lo que necesitas para la escuela y oficina en un solo lugar</p>
            </div>

            <!-- Carrusel dinámico con categorías de la base de datos -->
            <section class="hero-section">
                <div id="carrusel-contenedor">
                    <div id="carrusel">
                        <img src="imagenes/logo.png" alt="BIENVENIDOS" class="active" data-titulo="BIENVENIDO">

                        <?php
                        // Cargar dinámicamente las categorías para el carrusel
                        if ($result_categorias_carrusel && $result_categorias_carrusel->num_rows > 0):
                            while ($categoria = $result_categorias_carrusel->fetch_assoc()):
                                ?>
                                <img src="<?= $categoria['imagen'] ?>" alt="<?= $categoria['nombre_categoria'] ?>"
                                    data-titulo="<?= $categoria['nombre_categoria'] ?>"
                                    data-descripcion="<?= $categoria['descripcion'] ?>"
                                    data-id="<?= $categoria['id_categoria'] ?>">
                            <?php
                            endwhile;
                        endif;
                        ?>
                    </div>

                    <div class="categoria-overlay">
                        <h2 id="categoria-titulo">BIENVENIDOS</h2>
                        <p class="categoria-descripcion"></p>
                    </div>

                    <button class="flecha izquierda"><i class="fas fa-chevron-left"></i></button>
                    <button class="flecha derecha"><i class="fas fa-chevron-right"></i></button>

                    <div class="carousel-indicators"></div>
                </div>
            </section>

            <!-- Sección de categorías destacadas -->
            <section class="featured-section">
                <h2 class="section-title">Categorías Destacadas</h2>
                <div class="category-grid">
                    <?php if ($result_categorias && $result_categorias->num_rows > 0): ?>
                        <?php while ($row = $result_categorias->fetch_assoc()): ?>
                            <div class="category-card">
                                <img src="<?= $row['imagen'] ?>" alt="<?= $row['nombre_categoria'] ?>" class="category-img">
                                <div class="category-body">
                                    <h3 class="category-name"><?= $row['nombre_categoria'] ?></h3>
                                    <a href="productos.php?categoria=<?= $row['id_categoria'] ?>" class="category-link">Ver
                                        productos</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No hay categorías destacadas en este momento.</p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Sección de ofertas -->
            <section class="offers-section">
                <div class="container">
                    <div class="offers-container">
                        <div class="offer-content">
                            <h2 class="offer-title">¡OFERTAS ESPECIALES!</h2>
                            <p class="offer-text">Aprovecha nuestras promociones de temporada con descuentos increíbles
                                en artículos seleccionados. ¡No te pierdas estas oportunidades por tiempo limitado!</p>
                            <a href="ofertas.php" class="offer-button">Ver ofertas</a>
                        </div>
                        <div class="offer-image">
                            <img src="imagenes/ofertas.jpg" alt="Ofertas especiales">
                        </div>
                    </div>
                </div>
            </section>

            <!-- Modal para mostrar imágenes ampliadas -->
            <div id="imageModal" class="modal">
                <span class="close">&times;</span>
                <img class="modal-content" id="modalImg">
                <div id="caption"></div>
            </div>

            <!-- Sección de productos populares con descripción -->
            <section class="featured-section">
                <h2 class="section-title">Productos Populares</h2>
                <div class="category-grid">
                    <?php if ($result_productos && $result_productos->num_rows > 0): ?>
                        <?php while ($row = $result_productos->fetch_assoc()): ?>
                            <div class="category-card">
                                <img src="<?= $row['imagen'] ?>" alt="<?= $row['nombre_producto'] ?>" class="category-img"
                                    onclick="showModal(this)">
                                <div class="category-body">
                                    <h3 class="category-name"><?= $row['nombre_producto'] ?></h3>

                                    <!-- Añadir la descripción del producto -->
                                    <p class="product-description"><?= $row['descripcion'] ?></p>

                                    <?php if ($row['precio_oferta'] > 0): ?>
                                        <p style="margin: 5px 0;">
                                            <span
                                                style="text-decoration: line-through; color: #999;">$<?= number_format($row['precio'], 2) ?></span>
                                            <span
                                                style="color: #FF5722; font-weight: 700;">$<?= number_format($row['precio_oferta'], 2) ?></span>
                                        </p>
                                    <?php else: ?>
                                        <p style="color: #FF5722; font-weight: 700; margin: 5px 0;">
                                            $<?= number_format($row['precio'], 2) ?></p>
                                    <?php endif; ?>
                                    <button class="category-link add-to-cart-btn" data-id="<?= $row['id_producto'] ?>"
                                        data-name="<?= $row['nombre_producto'] ?>">
                                        <i class="fas fa-shopping-cart"></i> Añadir al carrito
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No hay productos populares en este momento.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>Sobre Nosotros</h3>
                    <p>En Papelería UPEM nos dedicamos a ofrecer productos de calidad para todas tus necesidades
                        escolares y de oficina.</p>
                    <p>Nuestro compromiso es brindarte el mejor servicio y la más amplia variedad de artículos al mejor
                        precio.</p>
                </div>

                <div class="footer-column">
                    <h3>Enlaces Rápidos</h3>
                    <ul class="footer-links">
                        <li><a href="inicio.php">Inicio</a></li>
                        <li><a href="ofertas.php">Ofertas</a></li>
                        <li><a href="#" id="admin-link">Administradores</a></li>
                    </ul>
                </div>

                <div class="footer-column">
                    <h3>Contacto</h3>
                    <div class="contact-item">
                        <span class="contact-icon"><i class="fas fa-map-marker-alt"></i></span>
                        <span>Av. Universidad UPEM, Colonia Centro<br>EDOMEX Tecamac, CP 55740</span>
                    </div>
                    <div class="contact-item">
                        <span class="contact-icon"><i class="fas fa-phone"></i></span>
                        <span>+5637705889</span>
                    </div>
                    <div class="contact-item">
                        <span class="contact-icon"><i class="fas fa-envelope"></i></span>
                        <span>hugol0711r@gmail.com</span>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Papelería UPEM. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Modal para el código de acceso -->
    <div id="modal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Acceso Restringido</h3>
                <button id="closeModal" class="close-button">&times;</button>
            </div>
            <div class="modal-body">
                <p>Esta área es solo para administradores. Ingresa tu código de acceso para continuar.</p>
                <!-- Mensaje de error dinámico -->
                <div id="error-message" class="error-message" style="display: none;"></div>
                <form id="accessForm">
                    <input type="password" name="clave_acceso" id="clave_acceso" placeholder="Código de acceso"
                        required>
                    <button type="button" id="validateButton" class="submit-button">Validar</button>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="scripts/inicio.js"></script>

</body>

</html>