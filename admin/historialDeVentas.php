<?php
include 'conexion.php'; // Conexión a la base de datos

// Configurar codificación y zona horaria
header("Content-Type: text/html; charset=UTF-8");
date_default_timezone_set('America/Mexico_City');

// Verificar si se ha seleccionado una fecha
$fechaSeleccionada = isset($_POST['fecha']) ? $_POST['fecha'] : date("Y-m-d");
$fechaFormateada = date("d/m/Y", strtotime($fechaSeleccionada));

// Consultar las ventas del día seleccionado - Modificado para usar teléfono o correo
$sql = "SELECT
            v.fecha_hora AS fecha_compra,
            v.nombre_cliente,
            v.telefono_cliente,
            v.correo_cliente,
            p.nombre_producto,
            p.precio_oferta,
            p.precio,
            v.cantidad,
            v.precio_total,
            (IF(p.precio_oferta > 0, (p.precio - p.precio_oferta) * v.cantidad, 0)) AS ahorro_total
        FROM ventas v
        JOIN productos p ON v.id_producto = p.id_producto
        WHERE DATE(v.fecha_hora) = ?
        ORDER BY v.fecha_hora DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $fechaSeleccionada);
$stmt->execute();
$result = $stmt->get_result();

// Inicializar variables para estadísticas
$totalVentas = 0;
$totalAhorro = 0;
$totalProductosVendidos = 0;
$numClientes = 0;
$clientesPrevios = [];

// Organizar datos por cliente - Ahora considerando tanto teléfono como correo como identificador
$ventasPorCliente = [];
$productosPopulares = [];

while ($row = $result->fetch_assoc()) {
    // Usar teléfono o correo como identificador del cliente
    $clienteId = !empty($row['telefono_cliente']) ? $row['telefono_cliente'] : $row['correo_cliente'];
    $contactoTipo = !empty($row['telefono_cliente']) ? 'WhatsApp' : 'Correo';
    $contactoIcono = !empty($row['telefono_cliente']) ? 'fa-phone' : 'fa-envelope';
    
    // Agrupar por cliente
    if (!isset($ventasPorCliente[$clienteId])) {
        $ventasPorCliente[$clienteId] = [
            'nombre' => $row['nombre_cliente'],
            'contacto' => $clienteId,
            'tipo_contacto' => $contactoTipo,
            'icono_contacto' => $contactoIcono,
            'productos' => [],
            'total' => 0,
            'ahorro' => 0
        ];
        
        // Contar clientes únicos
        if (!in_array($clienteId, $clientesPrevios)) {
            $numClientes++;
            $clientesPrevios[] = $clienteId;
        }
    }
    
    // Agregar producto a la lista del cliente
    $ventasPorCliente[$clienteId]['productos'][] = $row;
    $ventasPorCliente[$clienteId]['total'] += $row['precio_total'];
    $ventasPorCliente[$clienteId]['ahorro'] += $row['ahorro_total'];
    
    // Contar productos vendidos para estadísticas
    $totalProductosVendidos += $row['cantidad'];
    $totalVentas += $row['precio_total'];
    $totalAhorro += $row['ahorro_total'];
    
    // Contabilizar productos populares
    if (!isset($productosPopulares[$row['nombre_producto']])) {
        $productosPopulares[$row['nombre_producto']] = [
            'nombre' => $row['nombre_producto'],
            'cantidad' => 0,
            'total' => 0
        ];
    }
    $productosPopulares[$row['nombre_producto']]['cantidad'] += $row['cantidad'];
    $productosPopulares[$row['nombre_producto']]['total'] += $row['precio_total'];
}

// Ordenar productos populares por cantidad vendida
usort($productosPopulares, function($a, $b) {
    return $b['cantidad'] - $a['cantidad'];
});

// Limitar a los 5 productos más populares para el gráfico
$productosPopulares = array_slice($productosPopulares, 0, 5);

// Calcular ticket promedio si hay ventas
$ticketPromedio = ($numClientes > 0) ? $totalVentas / $numClientes : 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Ventas - PAPELERÍA UPEM</title>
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
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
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
    border-bottom: 1px solid rgba(255,255,255,0.1);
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
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    display: flex;
    align-items: center;
    transition: all 0.3s;
    font-weight: 500;
    position: relative;
}

.menu-item:hover {
    background-color: rgba(255,255,255,0.1);
    color: white;
}

.menu-item.active {
    background-color: rgba(255,255,255,0.1);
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
    border-top: 1px solid rgba(255,255,255,0.1);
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
    color: rgba(255,255,255,0.6);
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
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    transition: all 0.3s;
    display: flex;
    flex-direction: column;
    cursor: pointer;
    border: 1px solid rgba(0,0,0,0.05);
    text-decoration: none;
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.1);
}

.card-header {
    padding: 1.5rem;
    border-bottom: 1px solid rgba(0,0,0,0.05);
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

.icon-categorias { background: linear-gradient(135deg, #3498db, #2980b9); }
.icon-subcategorias { background: linear-gradient(135deg, #2ecc71, #27ae60); }
.icon-productos { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
.icon-ventas { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.icon-admins { background: linear-gradient(135deg, #f1c40f, #f39c12); }
.icon-salir { background: linear-gradient(135deg, #34495e, #2c3e50); }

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
    border-top: 1px solid rgba(0,0,0,0.05);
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
            top: 30px; /* Se cambia de bottom a top */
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
            top: 30px; /* Se cambia de bottom a top */
            right: 30px;
        }
        
        .floating-button-container:hover .tooltip {
            opacity: 1;
        }
        
    </style>





    <style>
 /* Estilos para las estadísticas */
 .stats-container {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.stat-card {
    background-color: #fff;
    border-radius: 10px;
    padding: 15px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    width: 23%;
    min-width: 200px;
    margin-bottom: 15px;
    position: relative;
    overflow: hidden;
}

.stat-title {
    font-size: 14px;
    color: #666;
    margin-bottom: 5px;
}

.stat-value {
    font-size: 24px;
    font-weight: bold;
    color: #333;
}

.stat-icon {
    position: absolute;
    right: 15px;
    top: 15px;
    font-size: 24px;
    color: #2962ff;
    opacity: 0.3;
}

/* Estilos para las gráficas */
.charts-container {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.chart-card {
    background-color: #fff;
    border-radius: 10px;
    padding: 15px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    width: 48%;
    min-width: 300px;
    margin-bottom: 15px;
}

.chart-title {
    font-size: 16px;
    color: #333;
    margin-bottom: 15px;
    padding-bottom: 5px;
    border-bottom: 1px solid #eee;
}

.chart-container {
    height: 250px;
    position: relative;
}

/* Estilos para filtros */
.filter-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.date-filter {
    display: flex;
    align-items: center;
    background-color: #fff;
    padding: 10px;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.date-filter label {
    margin-right: 10px;
    font-size: 14px;
    color: #555;
}

.date-filter input[type="date"] {
    border: 1px solid #ddd;
    padding: 5px 10px;
    border-radius: 4px;
    margin-right: 10px;
}

.btn {
    padding: 6px 15px;
    border-radius: 4px;
    border: none;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-primary {
    background-color: #2962ff;
    color: white;
}

.btn-primary:hover {
    background-color: #0039cb;
}

.export-container {
    display: flex;
    gap: 10px;
}

.print-btn {
    background-color: #4caf50;
    color: white;
}

.export-btn {
    background-color: #ff9800;
    color: white;
}

/* Estilos para la búsqueda */
.search-container {
    position: relative;
    margin-left: auto;
}

.search-input {
    padding: 8px 15px 8px 35px;
    border-radius: 20px;
    border: 1px solid #ddd;
    width: 250px;
    transition: all 0.3s;
}

.search-input:focus {
    width: 300px;
    border-color: #2962ff;
    outline: none;
}

.search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #666;
}

/* Estilos para las tarjetas de cliente */
.client-card {
    background-color: #fff;
    border-radius: 10px;
    padding: 15px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    margin-bottom: 20px;
}

.client-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.client-name {
    font-size: 18px;
    margin: 0 0 5px 0;
    color: #333;
}

.client-phone {
    font-size: 14px;
    color: #666;
}

.client-total {
    font-size: 16px;
    font-weight: bold;
    color: #2962ff;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 15px;
}

.product-table th, .product-table td {
    padding: 10px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.product-table th {
    background-color: #f5f5f5;
    font-weight: 600;
    color: #555;
}

.price {
    font-weight: 500;
    color: #333;
}

.offer-price {
    color: #4caf50;
    font-weight: 500;
}

.savings {
    color: #ff9800;
    font-weight: 500;
}

.client-summary {
    display: flex;
    justify-content: space-between;
    background-color: #f5f5f5;
    padding: 10px;
    border-radius: 5px;
}

.summary-item {
    display: flex;
    flex-direction: column;
}

.summary-label {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
}

.summary-value {
    font-size: 14px;
    font-weight: 500;
    color: #333;
}

/* Mensaje de no resultados */
.no-results {
    background-color: #f8f9fa;
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    color: #666;
}

.no-results h3 {
    margin-bottom: 10px;
    color: #333;
}

/* Responsive */
@media (max-width: 768px) {
    .stat-card, .chart-card {
        width: 100%;
    }
    
    .client-header, .client-summary {
        flex-direction: column;
        gap: 10px;
    }
    
    .search-input {
        width: 100%;
    }
    
    .filter-container {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
    }
    
    .date-filter {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .export-container {
        justify-content: center;
    }
}
    </style>

    <!-- Chart.js para gráficas -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="logo-container">
                <div class="logo">PAPELERÍA <span>UPEM</span></div>
            </div>

            <nav class="menu">
                <a href="dashboard.php" class="menu-item">
                    <div class="icon">🏠</div>
                    <span>Inicio</span>
                </a>

                <a href="categoriasAdmin.php" class="menu-item">
                    <div class="icon">📁</div>
                    <span>Categorías</span>
                </a>
                <a href="subcategoriasAdmin.php" class="menu-item">
                    <div class="icon">📂</div>
                    <span>Subcategorías</span>
                </a>
                <a href="productosAdmin.php" class="menu-item">
                    <div class="icon">📦</div>
                    <span>Productos</span>
                </a>
                <a href="historialDeVentas.php" class="menu-item active">
                    <div class="icon">📊</div>
                    <span>Historial de Ventas</span>
                </a>
                <a href="administradores.php" class="menu-item">
                    <div class="icon">👤</div>
                    <span>Administradores</span>
                </a>
                <a href="login.php" class="menu-item">
                    <div class="icon">🚪</div>
                    <span>Salir</span>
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
                <div>
                    <h1 class="welcome">Historial de Ventas</h1>
                    <p class="date">Fecha seleccionada: <?php echo $fechaFormateada; ?></p>
                </div>
                
                <div class="search-container">
                    <span class="search-icon">🔍</span>
                    <input type="text" class="search-input" id="clientSearch" placeholder="Buscar cliente...">
                </div>
            </div>
            
            <div class="filter-container">
                <form method="post" class="date-filter">
                    <label for="fecha"><i class="fas fa-calendar-alt"></i> Seleccionar fecha:</label>
                    <input type="date" id="fecha" name="fecha" value="<?php echo $fechaSeleccionada; ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    
                </form>
            </div>
            
            <!-- Tarjetas de estadísticas -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-title">Total de Ventas</div>
                    <div class="stat-value">$<?php echo number_format($totalVentas, 2); ?></div>
                    <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-title">Ahorro Total Clientes</div>
                    <div class="stat-value">$<?php echo number_format($totalAhorro, 2); ?></div>
                    <div class="stat-icon"><i class="fas fa-tag"></i></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-title">Productos Vendidos</div>
                    <div class="stat-value"><?php echo $totalProductosVendidos; ?></div>
                    <div class="stat-icon"><i class="fas fa-box"></i></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-title">Ticket Promedio</div>
                    <div class="stat-value">$<?php echo number_format($ticketPromedio, 2); ?></div>
                    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                </div>
            </div>
            
            <!-- Gráficas - Solo mostrar si hay datos -->
            <?php if (count($ventasPorCliente) > 0): ?>
            <div class="charts-container">
                <div class="chart-card">
                    <h3 class="chart-title">Productos Más Vendidos</h3>
                    <div class="chart-container">
                        <canvas id="productosChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3 class="chart-title">Ventas por Cliente</h3>
                    <div class="chart-container">
                        <canvas id="clientesChart"></canvas>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (count($ventasPorCliente) > 0): ?>
                <div class="content-section">
                    <h2>Detalle de Ventas por Cliente</h2>
                    
                    <!-- Listado de clientes con sus compras -->
                    <div id="clientesContainer">
                        <?php foreach ($ventasPorCliente as $cliente): ?>
                            <div class="client-card">
                                <div class="client-header">
                                    <div>
                                        <h3 class="client-name"><?php echo htmlspecialchars($cliente['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                        <span class="client-phone"><i class="fas <?php echo $cliente['icono_contacto']; ?>"></i> 
                                            <?php echo htmlspecialchars($cliente['contacto'], ENT_QUOTES, 'UTF-8'); ?> 
                                            (<?php echo $cliente['tipo_contacto']; ?>)
                                        </span>
                                    </div>
                                    <div class="client-total">Total: $<?php echo number_format($cliente['total'], 2); ?></div>
                                </div>
                                
                                <table class="product-table">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Precio Normal</th>
                                            <th>Precio Oferta</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                            <th>Ahorro</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cliente['productos'] as $producto): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($producto['nombre_producto'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td class="price">$<?php echo number_format($producto['precio'], 2); ?></td>
                                                <td class="offer-price">
                                                    <?php echo $producto['precio_oferta'] > 0 ? '$' . number_format($producto['precio_oferta'], 2) : '-'; ?>
                                                </td>
                                                <td><?php echo $producto['cantidad']; ?></td>
                                                <td class="price">$<?php echo number_format($producto['precio_total'], 2); ?></td>
                                                <td class="savings">$<?php echo number_format($producto['ahorro_total'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <div class="client-summary">
                                    <div class="summary-item">
                                        <span class="summary-label">Total Productos</span>
                                        <span class="summary-value"><?php echo count($cliente['productos']); ?></span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="summary-label">Fecha de Compra</span>
                                        <span class="summary-value"><?php echo date("d/m/Y H:i", strtotime($cliente['productos'][0]['fecha_compra'])); ?></span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="summary-label">Ahorro Total</span>
                                        <span class="summary-value savings">$<?php echo number_format($cliente['ahorro'], 2); ?></span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="summary-label">Total Pagado</span>
                                        <span class="summary-value">$<?php echo number_format($cliente['total'], 2); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="content-section">
                    <div class="no-results">
                        <h3><i class="fas fa-info-circle"></i> No se encontraron ventas para la fecha seleccionada</h3>
                        <p>Selecciona otra fecha o verifica que existan registros de ventas.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Configuración de gráficas con Chart.js
        document.addEventListener('DOMContentLoaded', function() {
            // Filtrado de clientes por búsqueda
            const clientSearch = document.getElementById('clientSearch');
            if (clientSearch) {
                clientSearch.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const clientCards = document.querySelectorAll('.client-card');
                    
                    clientCards.forEach(card => {
                        const clientName = card.querySelector('.client-name').textContent.toLowerCase();
                        const clientPhone = card.querySelector('.client-phone').textContent.toLowerCase();
                        
                        if (clientName.includes(searchTerm) || clientPhone.includes(searchTerm)) {
                            card.style.display = 'block';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            }
            
            <?php if (count($productosPopulares) > 0): ?>
            // Gráfico de productos más vendidos
            const productosCtx = document.getElementById('productosChart').getContext('2d');
            if (productosCtx) {
                const productosChart = new Chart(productosCtx, {
                    type: 'bar',
                    data: {
                        labels: [
                            <?php foreach ($productosPopulares as $producto): ?>
                                "<?php echo addslashes($producto['nombre']); ?>",
                            <?php endforeach; ?>
                        ],
                        datasets: [{
                            label: 'Cantidad vendida',
                            data: [
                                <?php foreach ($productosPopulares as $producto): ?>
                                    <?php echo $producto['cantidad']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: '#2962ff',
                            borderColor: '#0039cb',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
            <?php endif; ?>
            
            <?php if (count($ventasPorCliente) > 0): ?>
            // Gráfico de ventas por cliente
            const clientesCtx = document.getElementById('clientesChart').getContext('2d');
            if (clientesCtx) {
                const clientesChart = new Chart(clientesCtx, {
                    type: 'pie',
                    data: {
                        labels: [
                            <?php foreach ($ventasPorCliente as $cliente): ?>
                                "<?php echo addslashes($cliente['nombre']); ?>",
                            <?php endforeach; ?>
                        ],
                        datasets: [{
                            data: [
                                <?php foreach ($ventasPorCliente as $cliente): ?>
                                    <?php echo $cliente['total']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: [
                                '#2962ff', '#4caf50', '#f44336', '#ff9800', '#9c27b0',
                                '#00bcd4', '#ffeb3b', '#795548', '#607d8b', '#e91e63'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right'
                            }
                        }
                    }
                });
            }
            <?php endif; ?>
        });
    </script>
</body>

</html>

<?php $stmt->close(); $conn->close(); ?>