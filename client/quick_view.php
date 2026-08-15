<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

// Verificar que se haya proporcionado un ID de producto válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID de producto no válido');
}

$product_id = (int)$_GET['id'];

// Obtener la conexión a la base de datos
$pdo = get_db_connection();

try {
    // Obtener los detalles completos del producto
    $stmt = $pdo->prepare("
        SELECT p.*, c.nombre AS categoria_nombre 
        FROM producto p
        JOIN categoria c ON p.id_categoria = c.id_categoria
        WHERE p.id_producto = ? AND p.estado = 'disponible'
    ");
    $stmt->execute([$product_id]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$producto) {
        die('Producto no encontrado o no disponible');
    }

} catch (PDOException $e) {
    die('Error al obtener los detalles del producto: ' . $e->getMessage());
}

$page_title = "Detalles: " . htmlspecialchars($producto['nombre']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Ver Producto</title>

   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="quick-view">

   <h1 class="title">Vista Rápida</h1>

   <?php if (!empty($producto)): ?>
   <form action="<?= APP_URL ?>/client/cart_actions.php" method="post" class="box">
        <input type="hidden" name="action" value="add">
      <input type="hidden" name="pid" value="<?= $producto['id_producto']; ?>">
      <input type="hidden" name="name" value="<?= htmlspecialchars($producto['nombre']); ?>">
      <input type="hidden" name="price" value="<?= $producto['precio']; ?>">
      <input type="hidden" name="image" value="<?= htmlspecialchars($producto['imagen']); ?>">
      
      <?php if (!empty($producto['imagen'])): ?>
         <img src="data:image/jpeg;base64,<?= base64_encode($producto['imagen']) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>">
      <?php else: ?>
         <img src="<?= APP_URL ?>/assets/images/default-product.jpg" alt="Producto default">
      <?php endif; ?>
      
      <a href="<?= APP_URL ?>/client/menu_category.php?id=<?= $producto['id_categoria'] ?>" class="cat"><?= htmlspecialchars($producto['categoria_nombre']) ?></a>
      <div class="name"><?= htmlspecialchars($producto['nombre']) ?></div>
      <div class="desc"><?= !empty($producto['descripcion']) ? nl2br(htmlspecialchars($producto['descripcion'])) : 'No hay descripción disponible' ?></div>
      <div class="flex">
         <div class="price"><span>S/</span><?= number_format($producto['precio'], 2) ?></div>
         <input type="number" name="qty" class="qty" min="1" max="<?= min($producto['stock'], 99) ?>" value="1" maxlength="2">
      </div>
      
      <?php if ($producto['stock'] > 0): ?>
         <button type="submit" name="add_to_cart" class="cart-btn">Añadir al carrito</button>
      <?php else: ?>
         <p class="empty">Producto agotado</p>
      <?php endif; ?>
   </form>
   <?php else: ?>
      <p class="empty">¡Producto no encontrado!</p>
   <?php endif; ?>

</section>





<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>