<?php
include 'conexion.php'; // Conexión a la base de datos
$query = isset($_GET['query']) ? $_GET['query'] : '';
$query = isset($_GET['query']) ? $_GET['query'] : '';

// Definir palabras clave relacionadas
$related_keywords = [
    // Papelería
    "pluma" => ["bolígrafo", "lapicero", "pen", "esfero"],
    "bolígrafo" => ["pluma", "lapicero", "pen", "esfero"],
    "lapicero" => ["bolígrafo", "pluma", "esfero", "pen"],
    "lápiz" => ["grafito", "carboncillo", "portaminas", "lapicera"],
    "cuaderno" => ["libreta", "notebook", "diario", "agenda", "block de notas", "bloc"],
    "libreta" => ["cuaderno", "notebook", "diario", "block de notas", "bloc"],
    "hojas" => ["papel", "folios", "resma", "folios sueltos"],
    "papel" => ["hojas", "folio", "cartulina", "bond", "periódico"],
    "carpeta" => ["archivador", "folder", "portafolio", "expediente"],
    "regla" => ["escuadra", "transportador", "medidor", "instrumentos de medida", "centímetros"],
    "goma" => ["borrador", "corrector", "borra", "goma de borrar"],
    "borrador" => ["goma", "corrector", "borra", "goma de borrar"],
    "marcador" => ["rotulador", "plumón", "highlight", "subrayador", "marcapasos"],
    "colores" => ["crayolas", "lápices de colores", "plumones", "marcadores de colores", "témperas", "pasteles"],
    "crayolas" => ["colores", "lápices de colores", "plumones", "marcadores de colores"],
    "pegamento" => ["adhesivo", "silicón", "glue stick", "cola", "cemento escolar"],
    "tijeras" => ["corte", "manualidades", "escolar", "afiladas"],
    "mochila" => ["maleta", "bolso", "backpack", "morral", "bulto escolar"],
    "estuche" => ["lapicera", "portalápices", "cartuchera", "organizador escolar"],
    "plumón" => ["rotulador", "marcador", "highlight", "marcador permanente"],

    // Oficina
    "escritorio" => ["mesa", "oficina", "mueble", "workspace", "superficie de trabajo"],
    "silla" => ["asiento", "butaca", "oficina", "ergonómica", "reposabrazos"],
    "calculadora" => ["suma", "científica", "gráfica", "oficina"],
    "engrapadora" => ["grapas", "grapadora", "papel", "unir documentos", "clavadora"],
    "folder" => ["carpeta", "archivador", "portafolio", "documentos"],
    "archivador" => ["organizador", "carpeta", "separadores", "expedientes"],
    "organizador" => ["archivadores", "estantes", "separadores", "almacenador"],
    "perforadora" => ["orificios", "papel", "perforación", "hojas", "agujeros"],
    "grapas" => ["engrapadora", "papel", "unir", "clips"],
    "clip" => ["grapas", "papel", "organización", "sujetar documentos"],
    "papelera" => ["basurero", "cesto", "contenedor de desechos", "reciclaje"],

    // Tecnología
    "computadora" => ["ordenador", "laptop", "PC", "computador de escritorio", "equipo"],
    "laptop" => ["notebook", "computadora portátil", "ordenador", "ultrabook"],
    "teclado" => ["keyboard", "mecánico", "inalámbrico", "cableado", "USB"],
    "mouse" => ["ratón", "inalámbrico", "ergonómico", "optico", "Bluetooth"],
    "monitor" => ["pantalla", "display", "LED", "LCD", "visualizador"],
    "parlante" => ["altavoz", "bocina", "bluetooth", "audio", "speaker"],
    "altavoz" => ["bocina", "parlante", "bluetooth", "audio", "speaker"],
    "memoria" => ["USB", "pendrive", "almacenamiento", "disco duro", "flash"],
    "pendrive" => ["USB", "almacenamiento", "memoria portátil", "dispositivo de datos"],
    "cable" => ["HDMI", "USB", "VGA", "conector", "audio/video"],
    "impresora" => ["multifuncional", "escáner", "copiadora", "laser", "inyección de tinta"],
    "escáner" => ["impresora", "digitalizador", "documentos", "copiadora"],
    "tinta" => ["cartucho", "recarga", "impresión", "colorante"],
    "cartucho" => ["tinta", "recarga", "impresora", "compatibles"],
    "adaptador" => ["USB", "HDMI", "convertidor", "conector", "cableado"]
];


// Verificar si la consulta coincide con alguna palabra clave
if (array_key_exists(strtolower($query), $related_keywords)) {
    $keywords_to_search = array_merge([$query], $related_keywords[strtolower($query)]);
} else {
    $keywords_to_search = [$query];
}

// Crear cláusulas de búsqueda con palabras relacionadas
$search_conditions = [];
foreach ($keywords_to_search as $keyword) {
    $search_conditions[] = "nombre_producto LIKE '%" . $conn->real_escape_string($keyword) . "%'";
}

// Actualizar la consulta SQL
$sql = "SELECT * FROM productos WHERE (" . implode(" OR ", $search_conditions) . ") AND activo = 1";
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
    <title>Resultados de Búsqueda | PapeleriaUPEM</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" type="text/css" href="estilos/buscar.css">


</head>

<body>
    <!-- Efecto de carga -->
    <div class="page-transition">
        <span class="loader"></span>
    </div>

    <!-- Notificación de producto añadido al carrito -->
    <div class="cart-notification" id="cartNotification">
        <i class="fas fa-check-circle"></i>
        <span id="notificationMessage">Producto añadido al carrito</span>
    </div>

    <div class="container">
        <header>
            <div class="page-title">
                <h1>Resultados para <span class="search-query"><?= htmlspecialchars($query) ?></span></h1>
                
                <!-- Botón para regresar al inicio -->
                <a href="inicio.php" class="back-button animate__animated animate__fadeInRight">
                    <i class="fas fa-arrow-left"></i> Regresar al Inicio
                </a>
            </div>

            <!-- Contador de resultados -->
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="results-count animate__animated animate__fadeIn animate__delay-1s">
                    Se encontraron <span class="highlight"><?= $result->num_rows ?></span> productos que coinciden con tu búsqueda
                </div>
            <?php endif; ?>

            <div class="header-right">
                <!-- Carrito con contador -->
                <a href="carrito.php" class="mini-cart" id="miniCart">
                    <i class="fas fa-shopping-cart cart-icon"></i>
                    <span class="cart-text">Mi Carrito</span>
                    <span class="cart-count" id="cartCount"><?= $total_items ?></span>
                </a>
            </div>
        </header>

        <div class="product-grid">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php 
                $delay = 1;
                while ($row = $result->fetch_assoc()): 
                    $delay += 0.1;
                ?>
                    <div class="product-card animate__animated animate__fadeInUp" style="animation-delay: <?= $delay ?>s">
                        <div class="product-img-container">
                            <img src="<?= $row['imagen'] ?>" alt="<?= $row['nombre_producto'] ?>" class="product-img">
                            <div class="product-img-overlay"></div>
                        </div>
                        <div class="product-info">
                            <div class="product-category">
                                <?= isset($row['categoria']) ? $row['categoria'] : 'Producto' ?>
                            </div>
                            <h2 class="product-name"><?= $row['nombre_producto'] ?></h2>
                            <?php if (isset($row['descripcion'])): ?>
                                <p class="product-description"><?= substr($row['descripcion'], 0, 120) . (strlen($row['descripcion']) > 120 ? '...' : '') ?></p>
                            <?php endif; ?>
                            <div class="product-meta">
                                <?php if ($row['precio_oferta'] > 0 && $row['precio_oferta'] < $row['precio']): ?>
                                    <!-- Producto en oferta -->
                                    <div class="product-price">
                                        <span class="price-currency">Oferta: $</span><?= number_format($row['precio_oferta'], 2) ?>
                                    </div>
                                    <div class="original-price">
                                        <span class="price-currency">Antes: $</span><?= number_format($row['precio'], 2) ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Producto sin oferta -->
                                    <div class="product-price">
                                        <span class="price-currency">$</span><?= number_format($row['precio'], 2) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="cart-form">
                                <button type="button" class="cart-button" data-id="<?= $row['id_producto'] ?>" data-name="<?= $row['nombre_producto'] ?>">
                                    <i class="fas fa-shopping-cart"></i> Añadir al carrito
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h2>No encontramos resultados</h2>
                    <p>Lo sentimos, no pudimos encontrar productos que coincidan con "<span class="highlight"><?= htmlspecialchars($query) ?></span>". Intenta con otra palabra clave o navega por nuestro catálogo completo.</p>
                    
                    <a href="inicio.php" class="back-button">
                        <i class="fas fa-home"></i> Explorar todos los productos
                    </a>
                    
                    <div class="suggestions">
                        <h3>Búsquedas populares</h3>
                        <ul>
                            <li><a href="buscar.php?query=papel">papel</a></li>
                            <li><a href="buscar.php?query=mochila">mochila</a></li>
                            <li><a href="buscar.php?query=memoria">memoria</a></li>
                            <li><a href="buscar.php?query=libreta">libreta</a></li>
                            <li><a href="buscar.php?query=mouse">mouse</a></li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            &copy; <?= date('Y') ?> PapeleriaUPEM - Todos los derechos reservados
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="scripts/buscar.js"></script>


</body>
</html>
