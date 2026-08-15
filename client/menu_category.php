<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificación más segura del ID de categoría
$category_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($category_id === false || $category_id === null || $category_id <= 0) {
    set_flash_message('error', 'ID de categoría no válido');
    header('Location: ' . APP_URL . '/client/menu_all.php');
    exit;
}

// Obtener información de la categoría con consulta preparada
try {
    $stmt = $pdo->prepare("SELECT * FROM categoria WHERE id_categoria = ? AND estado = 'activa'");
    $stmt->execute([$category_id]);
    $categoria = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$categoria) {
        set_flash_message('error', 'Categoría no encontrada o inactiva');
        header('Location: ' . APP_URL . '/client/menu_all.php');
        exit;
    }
} catch (PDOException $e) {
    error_log('Error al obtener categoría: ' . $e->getMessage());
    set_flash_message('error', 'Error al cargar la categoría');
    header('Location: ' . APP_URL . '/client/menu_all.php');
    exit;
}

// Configurar título de página
$page_title = "Menú - " . htmlspecialchars($categoria['nombre']);
require_once __DIR__ . '/../includes/header.php';

// Obtener productos de esta categoría
try {
    $stmt = $pdo->prepare("
        SELECT p.* 
        FROM producto p
        WHERE p.id_categoria = ? 
        AND p.estado = 'disponible'
        ORDER BY p.nombre
    ");
    $stmt->execute([$category_id]);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error al obtener productos: ' . $e->getMessage());
    $productos = [];
}
?>

<section class="products">

   <h1 class="title"><?= htmlspecialchars($categoria['nombre']) ?></h1>

   <?php if (!empty($categoria['descripcion'])): ?>
      <div class="category-description">
         <?= nl2br(htmlspecialchars($categoria['descripcion'])) ?>
      </div>
   <?php endif; ?>

   <div class="box-container">

      <?php if (empty($productos)): ?>
         <p class="empty">No hay productos disponibles en esta categoría</p>
      <?php else: ?>
         <?php foreach ($productos as $producto): ?>
            <form action="" method="post" class="box">
               <input type="hidden" name="pid" value="<?= $producto['id_producto'] ?>">
               <input type="hidden" name="name" value="<?= htmlspecialchars($producto['nombre']) ?>">
               <input type="hidden" name="price" value="<?= $producto['precio'] ?>">
               <input type="hidden" name="image" value="<?= htmlspecialchars($producto['imagen_url']) ?>">
               
               <a href="javascript:void(0);" class="fas fa-eye quick-view-btn" data-id="<?= $producto['id_producto'] ?>"></a>
               <button type="submit" class="fas fa-shopping-cart" name="add_to_cart"></button>
               
               <?php if (!empty($producto['imagen_url'])): ?>
                  <img src="<?= APP_URL ?>/assets/uploads/productos/<?= htmlspecialchars($producto['imagen_url']) ?>" 
                       alt="<?= htmlspecialchars($producto['nombre']) ?>"
                       onerror="this.src='<?= APP_URL ?>/assets/images/default-product.jpg'">
               <?php else: ?>
                  <img src="<?= APP_URL ?>/assets/images/default-product.jpg" 
                       alt="Producto sin imagen">
               <?php endif; ?>
               
               <div class="name"><?= htmlspecialchars($producto['nombre']) ?></div>
               
               <?php if (!empty($producto['descripcion'])): ?>
                  <div class="description"><?= htmlspecialchars($producto['descripcion']) ?></div>
               <?php endif; ?>
               
               <div class="flex">
                  <div class="price"><span>S/</span><?= number_format($producto['precio'], 2) ?></div>
                  <input type="number" name="qty" class="qty" min="1" max="99" value="1" maxlength="2">
               </div>
            </form>
         <?php endforeach; ?>
      <?php endif; ?>

   </div>

</section>

<!-- Modal para vista rápida (mantenido igual) -->
<div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickViewTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="quickViewContent">
                <!-- Contenido cargado via AJAX -->
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>