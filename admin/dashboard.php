<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrativo - PAPELERÍA UPEM</title>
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
</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="logo-container">
                <div class="logo">PAPELERÍA <span>UPEM</span></div>
            </div>

            <nav class="menu">
                <a href="dashboard.php" class="menu-item active">
                    <div class="icon">🏠</div>
                    <span>Inicio</span>
                </a>

                <a href="categoriasAdmin.php" class="menu-item ">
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
                <a href="historialDeVentas.php" class="menu-item">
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
                    <h1 class="welcome">Bienvenido al Panel de Administración</h1>
                    <p class="date"></p>
                </div>

            </div>

            <div class="dashboard-grid">
                <a href="categoriasAdmin.php" class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Gestión de Categorías</h3>
                        <div class="card-icon icon-categorias">📁</div>
                    </div>
                    <div class="card-body">
                        <p class="card-description">Administra las categorías principales de productos de la papelería.
                        </p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary">Acceder</button>
                    </div>
                </a>

                <a href="subcategoriasAdmin.php" class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Gestión de Subcategorías</h3>
                        <div class="card-icon icon-subcategorias">📂</div>
                    </div>
                    <div class="card-body">
                        <p class="card-description">Organiza y administra las subcategorías asociadas a cada categoría
                            principal.</p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary">Acceder</button>
                    </div>
                </a>

                <a href="productosAdmin.php" class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Gestión de Productos</h3>
                        <div class="card-icon icon-productos">📦</div>
                    </div>
                    <div class="card-body">
                        <p class="card-description">Administra el inventario completo de productos, precios, stock y
                            detalles.</p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary">Acceder</button>
                    </div>
                </a>

                <a href="historialDeVentas.php" class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Historial de Ventas</h3>
                        <div class="card-icon icon-ventas">📊</div>
                    </div>
                    <div class="card-body">
                        <p class="card-description">Consulta el registro histórico de todas las ventas realizadas en la
                            papelería.</p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary">Acceder</button>
                    </div>
                </a>

                <a href="administradores.php" class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Gestión de Administradores</h3>
                        <div class="card-icon icon-admins">👤</div>
                    </div>
                    <div class="card-body">
                        <p class="card-description">Administra las cuentas y permisos de los usuarios administradores
                            del sistema.</p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary">Acceder</button>
                    </div>
                </a>

                <a href="login.php" class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Cerrar Sesión</h3>
                        <div class="card-icon icon-salir">🚪</div>
                    </div>
                    <div class="card-body">
                        <p class="card-description">Cierra tu sesión actual y vuelve a la pantalla de inicio de sesión.
                        </p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-danger">Salir</button>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- Botón flotante para ir a la tienda -->
    <div class="floating-button-container">
        <div class="tooltip">Ir a la Tienda</div>
        <a href="../inicio.php" class="floating-button">
            <i class="fas fa-store"></i>
        </a>
    </div>

    <script>
        // Obtener fecha actual
const date = new Date();
const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
document.querySelector('.date').textContent = date.toLocaleDateString('es-ES', options);

// Activar menú seleccionado
const menuItems = document.querySelectorAll('.menu-item');
menuItems.forEach(item => {
    item.addEventListener('click', function() {
        menuItems.forEach(i => i.classList.remove('active'));
        this.classList.add('active');
    });
});
    </script>
</body>

</html>