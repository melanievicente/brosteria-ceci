<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

// Obtener la conexión a la base de datos
$pdo = get_db_connection();

$page_title = "Inicio";

// Obtener categorías activas
try {
    $stmt = $pdo->prepare("
        SELECT id_categoria, nombre, imagen 
        FROM categoria 
        WHERE estado = 'activa' 
        ORDER BY nombre 
        LIMIT 4
    ");
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener categorías: " . $e->getMessage());
    $categorias = [];
}

// Obtener productos destacados
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nombre as categoria_nombre 
        FROM producto p
        JOIN categoria c ON p.id_categoria = c.id_categoria
        WHERE p.estado = 'disponible'
        ORDER BY p.id_producto DESC
        LIMIT 6
    ");
    $stmt->execute();
    $productos_destacados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener productos destacados: " . $e->getMessage());
    $productos_destacados = [];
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

<!-- Hero Slider -->
<section class="hero">
   <div class="swiper hero-slider">
      <div class="swiper-wrapper">
         <div class="swiper-slide slide">
            <div class="content">
               <span>Bienvenido a</span>
               <h3>El Brostercito de Ceci</h3>
               <a href="<?= APP_URL ?>/client/menu_all.php" class="btn">Ver Menú Completo</a>
            </div>
            <div class="image">
               <img src="<?= APP_URL ?>/assets/images/home-img-2.png" alt="">
            </div>
         </div>
         <!-- Puedes agregar más slides aquí si lo deseas -->
      </div>
      <div class="swiper-pagination"></div>
   </div>
</section>

<!-- Categorías -->
<section class="category">
   <h1 class="title">Nuestras Categorías</h1>
   <div class="box-container">
      <?php foreach ($categorias as $categoria): ?>
         <a href="<?= APP_URL ?>/client/menu_category.php?id=<?= $categoria['id_categoria'] ?>" class="box">
            <?php if (!empty($categoria['imagen'])): ?>
               <img src="data:image/jpeg;base64,<?= base64_encode($categoria['imagen']) ?>" alt="<?= htmlspecialchars($categoria['nombre']) ?>">
            <?php else: ?>
               <img src="<?= APP_URL ?>/assets/images/default-category.jpg" alt="Categoría default">
            <?php endif; ?>
            <h3><?= htmlspecialchars($categoria['nombre']) ?></h3>
         </a>
      <?php endforeach; ?>
   </div>
</section>

<!-- Productos Destacados -->
<section class="products">
   <h1 class="title">Nuestros Productos</h1>
   <div class="box-container">
      <?php if (empty($productos_destacados)): ?>
         <p class="empty">No hay productos disponibles</p>
      <?php else: ?>
         <?php foreach ($productos_destacados as $producto): ?>
            <form action="<?= APP_URL ?>/client/cart_actions.php" method="post" class="box">
               <input type="hidden" name="action" value="add">
               <input type="hidden" name="pid" value="<?= $producto['id_producto'] ?>">
               <input type="hidden" name="name" value="<?= htmlspecialchars($producto['nombre']) ?>">
               <input type="hidden" name="price" value="<?= $producto['precio'] ?>">
               <input type="hidden" name="image" value="<?= htmlspecialchars($producto['imagen']) ?>">
               
               <a href="<?= APP_URL ?>/client/quick_view.php?id=<?= $producto['id_producto'] ?>" class="fas fa-eye"></a>
               <button type="submit" class="fas fa-shopping-cart" name="add_to_cart"></button>
               
               <?php if (!empty($producto['imagen'])): ?>
                  <img src="data:image/jpeg;base64,<?= base64_encode($producto['imagen']) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>">
               <?php else: ?>
                  <img src="<?= APP_URL ?>/assets/images/default-product.jpg" alt="Producto default">
               <?php endif; ?>
               
               <a href="<?= APP_URL ?>/client/menu_category.php?id=<?= $producto['id_categoria'] ?>" class="cat"><?= htmlspecialchars($producto['categoria_nombre']) ?></a>
               <div class="name"><?= htmlspecialchars($producto['nombre']) ?></div>
               <div class="flex">
                  <div class="price"><span>S/</span><?= number_format($producto['precio'], 2) ?></div>
                  <input type="number" name="qty" class="qty" min="1" max="99" value="1" maxlength="2">
               </div>
            </form>
         <?php endforeach; ?>
      <?php endif; ?>
   </div>
   <div class="more-btn">
      <a href="<?= APP_URL ?>/client/menu_all.php" class="btn">Ver todo</a>
   </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>