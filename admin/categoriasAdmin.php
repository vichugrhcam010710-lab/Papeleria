<?php
include("conexion.php");

$mensaje = "";
$tipo_mensaje = "";

// Crear categoría
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["crear"])) {
    $nombre = $_POST["nombre_categoria"];
    $descripcion = $_POST["descripcion"];
    $es_destacada = isset($_POST["es_destacada"]) ? 1 : 0;
    $imagen = $_POST["imagen"];

    if ($es_destacada) {
        $res = $conn->query("SELECT COUNT(*) as total FROM categorias WHERE es_destacada = 1");
        $data = $res->fetch_assoc();
        if ($data['total'] >= 3) {
            $mensaje = "⚠️ Solo se permiten 3 categorías destacadas.";
            $tipo_mensaje = "error";
        } else {
            $conn->query("INSERT INTO categorias (nombre_categoria, descripcion, es_destacada, imagen) VALUES ('$nombre', '$descripcion', $es_destacada, '$imagen')");
            $mensaje = "✅ Categoría creada correctamente.";
            $tipo_mensaje = "exito";
        }
    } else {
        $conn->query("INSERT INTO categorias (nombre_categoria, descripcion, es_destacada, imagen) VALUES ('$nombre', '$descripcion', $es_destacada, '$imagen')");
        $mensaje = "✅ Categoría creada correctamente.";
        $tipo_mensaje = "exito";
    }
}

// Editar categoría
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["editar"])) {
    $id = $_POST["id_categoria"];
    $nombre = $_POST["nombre_categoria"];
    $descripcion = $_POST["descripcion"];
    $es_destacada = isset($_POST["es_destacada"]) ? 1 : 0;
    $imagen = $_POST["imagen"];

    if ($es_destacada) {
        $res = $conn->query("SELECT COUNT(*) as total FROM categorias WHERE es_destacada = 1 AND id_categoria != $id");
        $data = $res->fetch_assoc();
        if ($data['total'] >= 3) {
            $mensaje = "⚠️ Solo se permiten 3 categorías destacadas.";
            $tipo_mensaje = "error";
        } else {
            $conn->query("UPDATE categorias SET nombre_categoria='$nombre', descripcion='$descripcion', es_destacada=$es_destacada, imagen='$imagen' WHERE id_categoria=$id");
            $mensaje = "✅ Categoría actualizada.";
            $tipo_mensaje = "exito";
        }
    } else {
        $conn->query("UPDATE categorias SET nombre_categoria='$nombre', descripcion='$descripcion', es_destacada=$es_destacada, imagen='$imagen' WHERE id_categoria=$id");
        $mensaje = "✅ Categoría actualizada.";
        $tipo_mensaje = "exito";
    }
}

// Eliminar categoría con verificación de relaciones
if (isset($_GET["eliminar"])) {
    $id = $_GET["eliminar"];

    // Verificar relaciones en subcategorías
    $checkSubcategorias = $conn->query("SELECT COUNT(*) AS total FROM subcategorias WHERE id_categoria = $id");
    $hasSubcategorias = $checkSubcategorias->fetch_assoc()["total"];

    // Verificar relaciones en productos
    $checkProductos = $conn->query("SELECT COUNT(*) AS total FROM productos WHERE id_categoria = $id");
    $hasProductos = $checkProductos->fetch_assoc()["total"];

    if ($hasSubcategorias > 0 || $hasProductos > 0) {
        $mensaje = "❌ No se puede eliminar. La categoría tiene subcategorías o productos asociados.";
        $tipo_mensaje = "error";
    } else {
        $conn->query("DELETE FROM categorias WHERE id_categoria = $id");
        $mensaje = "🗑️ Categoría eliminada correctamente.";
        $tipo_mensaje = "exito";
    }
}

// Obtener categorías
$categorias = $conn->query("SELECT * FROM categorias");
$categorias_array = [];
while ($cat = $categorias->fetch_assoc()) {
    $categorias_array[] = $cat;
}

// Variable para filtrar categorías
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Gestión de Categorías - PAPELERÍA UPEM</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="estilos/categoriasAdmin.css">

</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="logo-container">
                <div class="logo">PAPELERÍA <span>UPEM</span></div>
            </div>
            <nav class="menu">
                <a href="dashboard.php" class="menu-item">
                    <div class="icon">🏠</div><span>Inicio</span>
                </a>
                <a href="categoriasAdmin.php" class="menu-item active">
                    <div class="icon">📁</div><span>Categorías</span>
                </a>
                <a href="subcategoriasAdmin.php" class="menu-item">
                    <div class="icon">📂</div><span>Subcategorías</span>
                </a>
                <a href="productosAdmin.php" class="menu-item">
                    <div class="icon">📦</div><span>Productos</span>
                </a>
                <a href="historialDeVentas.php" class="menu-item">
                    <div class="icon">📊</div><span>Historial de Ventas</span>
                </a>
                <a href="administradores.php" class="menu-item">
                    <div class="icon">👤</div><span>Administradores</span>
                </a>
                <a href="login.php" class="menu-item">
                    <div class="icon">🚪</div><span>Salir</span>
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
                <h1 class="welcome">Gestión de Categorías</h1>
                <p class="date"></p>
            </div>

            <div class="content">
                <?php if ($mensaje): ?>
                    <div class="notificacion <?= $tipo_mensaje ?> animate__animated animate__fadeIn">
                        <span
                            class="icono"><?= $tipo_mensaje === 'exito' ? '<i class="fas fa-check-circle"></i>' : '<i class="fas fa-exclamation-triangle"></i>' ?></span>
                        <span><?= $mensaje ?></span>
                        <span class="cerrar" onclick="this.parentElement.style.display='none'"><i
                                class="fas fa-times"></i></span>
                    </div>
                <?php endif; ?>

                <!-- Botón para agregar categoría -->
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-folder-open"></i> Categorías existentes</h3>
                        <button type="button" class="btn btn-primary" onclick="abrirModalCrear()">
                            <i class="fas fa-plus-circle"></i> Agregar nueva categoría
                        </button>
                    </div>

                    <!-- Buscador de categorías -->
                    <div class="search-container">
                        <input type="text" id="search-input" class="search-input" placeholder="Buscar categorías..."
                            value="<?= htmlspecialchars($filtro) ?>">
                        <button type="button" id="search-button" class="btn btn-primary">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                        <button type="button" id="clear-search" class="btn btn-cancelar"
                            style="<?= $filtro ? '' : 'display:none;' ?>">
                            <i class="fas fa-times"></i> Limpiar
                        </button>
                    </div>

                    <?php if (count($categorias_array) > 0): ?>
                        <div class="categorias-grid">
                            <?php foreach ($categorias_array as $cat):
                                // Filtrar categorías si hay busqueda
                                if ($filtro && stripos($cat['nombre_categoria'], $filtro) === false && stripos($cat['descripcion'], $filtro) === false) {
                                    continue;
                                }
                                ?>
                                <div class="categoria-card animate__animated animate__fadeIn">
                                    <div class="categoria-imagen">
                                        <img src="<?= $cat['imagen'] ?>" alt="<?= $cat['nombre_categoria'] ?>">
                                        <?php if ($cat['es_destacada']): ?>
                                            <div class="badge-destacada">
                                                <i class="fas fa-star"></i> Destacada
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="categoria-info">
                                        <h3 class="categoria-nombre"><?= $cat['nombre_categoria'] ?></h3>
                                        <p class="categoria-descripcion">
                                            <?= $cat['descripcion'] ?: '<i>Sin descripción</i>' ?>
                                        </p>
                                    </div>
                                    <div class="categoria-acciones">
                                        <button type="button" class="btn-editar"
                                            onclick="abrirModalEditar(<?= $cat['id_categoria'] ?>, '<?= addslashes($cat['nombre_categoria']) ?>', '<?= addslashes($cat['descripcion']) ?>', '<?= addslashes($cat['imagen']) ?>', <?= $cat['es_destacada'] ?>)">
                                            <i class="fas fa-edit btn-icon"></i> Editar
                                        </button>
                                        <button type="button" class="btn-eliminar"
                                            onclick="confirmarEliminar(<?= $cat['id_categoria'] ?>, '<?= addslashes($cat['nombre_categoria']) ?>')">
                                            <i class="fas fa-trash-alt btn-icon"></i> Eliminar
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php
                        // Si hay filtro y no hay resultados
                        $resultados_filtrados = array_filter($categorias_array, function ($cat) use ($filtro) {
                            return $filtro && (stripos($cat['nombre_categoria'], $filtro) !== false || stripos($cat['descripcion'], $filtro) !== false);
                        });

                        if ($filtro && count($resultados_filtrados) === 0):
                            ?>
                            <div class="estado-vacio">
                                <div class="icono-vacio"><i class="fas fa-search"></i></div>
                                <h3 class="mensaje-vacio">No hay resultados para "<?= htmlspecialchars($filtro) ?>"</h3>
                                <p class="submensaje-vacio">Intenta con otra búsqueda o <a href="categoriasAdmin.php">ver todas
                                        las categorías</a></p>
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="estado-vacio">
                            <div class="icono-vacio"><i class="fas fa-folder-open"></i></div>
                            <h3 class="mensaje-vacio">No hay categorías</h3>
                            <p class="submensaje-vacio">Crea tu primera categoría usando el formulario superior</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de edición -->
    <div id="modalEditar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><i class="fas fa-edit"></i> Editar categoría</h4>
                <button type="button" class="modal-close" onclick="cerrarModal()">&times;</button>
            </div>
            <form method="post" class="modal-form">
                <div class="modal-body">
                    <input type="hidden" id="edit_id_categoria" name="id_categoria">

                    <div class="input-group">
                        <label for="edit_nombre_categoria">Nombre de la categoría</label>
                        <input type="text" id="edit_nombre_categoria" name="nombre_categoria" required>
                    </div>

                    <div class="input-group">
                        <label for="edit_descripcion">Descripción</label>
                        <textarea id="edit_descripcion" name="descripcion"></textarea>
                    </div>

                    <div class="input-group">
                        <label for="edit_imagen">Ruta de la imagen</label>
                        <input type="text" id="edit_imagen" name="imagen" required>
                    </div>

                    <div class="input-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="edit_es_destacada" name="es_destacada">
                            <label for="edit_es_destacada">¿Es destacada?</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancelar" onclick="cerrarModal()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" name="editar" class="btn btn-guardar">
                        <i class="fas fa-save"></i> Guardar cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de creación -->
<div id="modalCrear" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title"><i class="fas fa-plus-circle"></i> Agregar nueva categoría</h4>
            <button type="button" class="modal-close" onclick="cerrarModalCrear()">&times;</button>
        </div>
        <form method="post" class="modal-form">
            <div class="modal-body">
                <div class="input-group">
                    <label for="nombre_categoria">Nombre de la categoría</label>
                    <input type="text" id="nombre_categoria" name="nombre_categoria" required>
                </div>
                
                <div class="input-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" style="min-height: 120px;"></textarea>
                </div>
                
                <div class="input-group">
                    <label for="imagen">Ruta de la imagen</label>
                    <input type="text" id="imagen" name="imagen" required>
                </div>
                
                <div class="input-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="es_destacada" name="es_destacada">
                        <label for="es_destacada">¿Es destacada?</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancelar" onclick="cerrarModalCrear()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" name="crear" class="btn btn-guardar">
                    <i class="fas fa-save"></i> Crear categoría
                </button>
            </div>
        </form>
    </div>
</div>

    <!-- Modal de confirmación de eliminación -->
    <div id="modalConfirmar" class="modal">
        <div class="modal-content confirm-modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirmar eliminación</h4>
                <button type="button" class="modal-close" onclick="cerrarModalConfirmacion()">&times;</button>
            </div>
            <div class="confirm-body">
                <div class="confirm-icon">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h3 class="confirm-message">¿Estás seguro de eliminar esta categoría?</h3>
                <p class="confirm-submessage" id="categoria-a-eliminar"></p>
                <p class="confirm-submessage">Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancelar" onclick="cerrarModalConfirmacion()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" id="btn-confirmar-eliminar" class="btn"
                    style="background-color: var(--danger-color); color: white;">
                    <i class="fas fa-trash-alt"></i> Eliminar
                </button>
            </div>
        </div>
    </div>

    <script>
        // Función para obtener la fecha actual en formato bonito
        document.addEventListener('DOMContentLoaded', function () {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const fechaActual = new Date().toLocaleDateString('es-ES', options);
            document.querySelector('.date').textContent = fechaActual.charAt(0).toUpperCase() + fechaActual.slice(1);

            // Configurar el buscador
            document.getElementById('search-button').addEventListener('click', buscarCategorias);
            document.getElementById('search-input').addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    buscarCategorias();
                }
            });
            document.getElementById('clear-search').addEventListener('click', limpiarBusqueda);
        });

        function buscarCategorias() {
            const busqueda = document.getElementById('search-input').value.trim();
            if (busqueda) {
                window.location.href = `categoriasAdmin.php?filtro=${encodeURIComponent(busqueda)}`;
            }
        }

        function limpiarBusqueda() {
            window.location.href = 'categoriasAdmin.php';
        }

        // Funciones para el modal de edición
        function abrirModalEditar(id, nombre, descripcion, imagen, esDestacada) {
            document.getElementById('edit_id_categoria').value = id;
            document.getElementById('edit_nombre_categoria').value = nombre;
            document.getElementById('edit_descripcion').value = descripcion;
            document.getElementById('edit_imagen').value = imagen;
            document.getElementById('edit_es_destacada').checked = esDestacada === 1;

            const modal = document.getElementById('modalEditar');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModal() {
            const modal = document.getElementById('modalEditar');
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }

        // Variables para el modal de confirmación
        let categoriaIdAEliminar = null;

        // Funciones para el modal de confirmación
        function confirmarEliminar(id, nombre) {
            categoriaIdAEliminar = id;
            document.getElementById('categoria-a-eliminar').textContent = `"${nombre}"`;

            const modal = document.getElementById('modalConfirmar');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';

            // Configurar el botón de eliminar
            document.getElementById('btn-confirmar-eliminar').onclick = function () {
                window.location.href = `categoriasAdmin.php?eliminar=${categoriaIdAEliminar}`;
            };
        }

        function cerrarModalConfirmacion() {
            const modal = document.getElementById('modalConfirmar');
            modal.classList.remove('show');
            document.body.style.overflow = '';
            categoriaIdAEliminar = null;
        }

        // Cerrar modales al hacer clic fuera de ellos
window.onclick = function(event) {
    const modalEditar = document.getElementById('modalEditar');
    const modalConfirmar = document.getElementById('modalConfirmar');
    const modalCrear = document.getElementById('modalCrear');
    
    if (event.target === modalEditar) {
        cerrarModal();
    }
    
    if (event.target === modalConfirmar) {
        cerrarModalConfirmacion();
    }
    
    if (event.target === modalCrear) {
        cerrarModalCrear();
    }
};

        // Cerrar notificaciones automáticamente después de 5 segundos
        document.addEventListener('DOMContentLoaded', function () {
            const notificacion = document.querySelector('.notificacion');
            if (notificacion) {
                setTimeout(function () {
                    notificacion.style.display = 'none';
                }, 5000);
            }
        });

        // Funciones para el modal de creación
function abrirModalCrear() {
    const modal = document.getElementById('modalCrear');
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function cerrarModalCrear() {
    const modal = document.getElementById('modalCrear');
    modal.classList.remove('show');
    document.body.style.overflow = '';
}
    </script>