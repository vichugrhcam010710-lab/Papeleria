<?php
include("conexion.php");

// Función para normalizar texto (eliminar acentos)
function normalizar_texto($texto) {
    // Método simple y efectivo usando transliteración
    if (function_exists('transliterator_transliterate')) {
        return transliterator_transliterate('Any-Latin; Latin-ASCII', $texto);
    } else {
        // Alternativa para servidores sin la extensión intl
        $texto = htmlentities($texto, ENT_QUOTES, 'UTF-8');
        $texto = preg_replace('~&([a-z]{1,2})(?:acute|cedil|circ|grave|lig|orn|ring|slash|th|tilde|uml);~i', '$1', $texto);
        $texto = html_entity_decode($texto, ENT_QUOTES, 'UTF-8');
        return $texto;
    }
}

// Obtener el filtro de búsqueda
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';

// Obtener categorías
$categorias = $conn->query("SELECT * FROM categorias");

// Si hay resultados, mostrarlos
while ($cat = $categorias->fetch_assoc()) {
    // Si hay filtro, verificar coincidencias
    if ($filtro) {
        // Normalizar textos para comparación
        $nombre_normalizado = strtolower(normalizar_texto($cat['nombre_categoria']));
        $descripcion_normalizada = strtolower(normalizar_texto($cat['descripcion'] ?? ''));
        $filtro_normalizado = strtolower(normalizar_texto($filtro));
        
        // Si no hay coincidencia, saltar a la siguiente categoría
        if (strpos($nombre_normalizado, $filtro_normalizado) === false && 
            strpos($descripcion_normalizada, $filtro_normalizado) === false) {
            continue;
        }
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
                onclick="confirmarEliminar(<?= $cat['id_categoria'] ?>)">
                <i class="fas fa-trash-alt btn-icon"></i> Eliminar
            </button>
        </div>
    </div>
    <?php
}
?>