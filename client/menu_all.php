<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

$pdo = get_db_connection();

$page_title = "Menú Completo";

// Obtener todas las categorías con productos
try {
    $stmt = $pdo->prepare("
        SELECT c.id_categoria, c.nombre, c.descripcion, c.imagen 
        FROM categoria c
        WHERE c.estado = 'activa'
        ORDER BY c.nombre
    ");
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener categorías: " . $e->getMessage());
    $categorias = [];
}

// Obtener productos por categoría
$productos_por_categoria = [];
foreach ($categorias as $categoria) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.id_producto, p.nombre, p.descripcion, p.precio, p.imagen 
            FROM producto p
            WHERE p.id_categoria = ? AND p.estado = 'disponible'
            ORDER BY p.nombre
        ");
        $stmt->execute([$categoria['id_categoria']]);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($productos)) {
            $productos_por_categoria[] = [
                'categoria' => $categoria,
                'productos' => $productos
            ];
        }
    } catch (PDOException $e) {
        error_log("Error al obtener productos para categoría {$categoria['id_categoria']}: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' | ' : '' ?>Brosteria</title>
    <!-- Ruta CORRECTA al CSS (usa APP_URL) -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="products">

   <h1 class="title">Nuestro Menú Completo</h1>

   <div class="search-box">
      <input type="text" id="search-menu" placeholder="Buscar productos..." class="box">
      <button class="fas fa-search"></button>
   </div>

   <?php if (empty($productos_por_categoria)): ?>
      <p class="empty">No hay productos disponibles en este momento.</p>
   <?php else: ?>
      <?php foreach ($productos_por_categoria as $grupo): ?>
         <div class="category-section">
            <h2 class="sub-title">
               <?= htmlspecialchars($grupo['categoria']['nombre']) ?>
               <?php if (!empty($grupo['categoria']['descripcion'])): ?>
                  <span><?= htmlspecialchars($grupo['categoria']['descripcion']) ?></span>
               <?php endif; ?>
            </h2>
            
            <div class="box-container">
               <?php foreach ($grupo['productos'] as $producto): ?>
                  <form action="<?= APP_URL ?>/client/cart_actions.php" method="post" class="box">
                     <input type="hidden" name="action" value="add">
                     <input type="hidden" name="pid" value="<?= $producto['id_producto'] ?>">
                     <input type="hidden" name="name" value="<?= htmlspecialchars($producto['nombre']) ?>">
                     <input type="hidden" name="price" value="<?= $producto['precio'] ?>">
                     <input type="hidden" name="image" value="<?= htmlspecialchars($producto['imagen']) ?>">
                     
                     <a href="<?= APP_URL ?>/client/quick_view.php?id=<?= $producto['id_producto'] ?>" class="fas fa-eye quick-view-btn" data-id="<?= $producto['id_producto'] ?>"></a>
                     <button type="submit" class="fas fa-shopping-cart" name="add_to_cart"></button>
                     
                     <?php if (!empty($producto['imagen'])): ?>
                        <img src="data:image/jpeg;base64,<?= base64_encode($producto['imagen']) ?>" 
                             alt="<?= htmlspecialchars($producto['nombre']) ?>">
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
            </div>
         </div>
      <?php endforeach; ?>
   <?php endif; ?>

</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<style>
   /* Estilos específicos para el buscador */
   .search-box {
      display: flex;
      margin: 0 auto 3rem auto;
      max-width: 60rem;
      border: var(--border);
      border-radius: 0.5rem;
      overflow: hidden;
      box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
   }

   .search-box .box {
      flex: 1;
      padding: 1.5rem 2rem;
      font-size: 1.8rem;
      color: var(--black);
      background: var(--white);
      border: none;
   }

   .search-box .box::placeholder {
      color: var(--light-color);
   }

   .search-box .fa-search {
      width: 6rem;
      background-color: var(--black);
      color: var(--white);
      font-size: 2rem;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.3s ease;
   }

   .search-box .fa-search:hover {
      background-color: var(--yellow);
      color: var(--black);
   }

   /* Estilos específicos para títulos de categoría */
   .category-section {
      margin-bottom: 4rem;
   }

   .sub-title {
      font-size: 3rem;
      color: var(--black);
      margin-bottom: 1.5rem;
      padding-bottom: 1rem;
      border-bottom: 0.3rem solid var(--yellow);
      display: inline-block;
   }

   .sub-title span {
      display: block;
      font-size: 1.6rem;
      color: var(--light-color);
      margin-top: 0.5rem;
      font-weight: 400;
   }

</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-menu');
    const searchButton = document.querySelector('.search-box .fa-search');
    const emptyMessage = document.createElement('p');
    emptyMessage.className = 'empty';
    emptyMessage.textContent = 'No se encontraron productos';
    emptyMessage.style.display = 'none';
    document.querySelector('.products').appendChild(emptyMessage);

    function filterProducts() {
        const searchTerm = searchInput.value.toLowerCase();
        let hasResults = false;
        
        document.querySelectorAll('.category-section').forEach(section => {
            let categoryHasProducts = false;
            const products = section.querySelectorAll('.box-container .box');
            
            products.forEach(box => {
                const productName = box.querySelector('.name').textContent.toLowerCase();
                const productDesc = box.querySelector('.description')?.textContent.toLowerCase() || '';
                
                if (productName.includes(searchTerm) || productDesc.includes(searchTerm)) {
                    box.style.display = 'block';
                    categoryHasProducts = true;
                    hasResults = true;
                } else {
                    box.style.display = 'none';
                }
            });
            
            section.style.display = categoryHasProducts ? 'block' : 'none';
        });

        emptyMessage.style.display = hasResults ? 'none' : 'block';
    }

    searchInput.addEventListener('input', filterProducts);
    searchButton.addEventListener('click', filterProducts);
});
</script>
</body>
</html>