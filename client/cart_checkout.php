<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

// Requiere autenticación
client_login_required();

// Obtener conexión a la base de datos
$pdo = get_db_connection();

$client_id = $_SESSION['client_id'];
$pedido_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verificar que el pedido pertenece al cliente
$stmt = $pdo->prepare("
    SELECT p.* 
    FROM pedido p
    WHERE p.id_pedido = ? AND p.id_cliente = ?
");
$stmt->execute([$pedido_id, $client_id]);
$pedido = $stmt->fetch();

if (!$pedido) {
    set_flash_message('error', 'Pedido no encontrado o no tienes permiso para verlo');
    header('Location: ' . APP_URL . '/client/orders.php');
    exit;
}

// Obtener items del pedido
$stmt = $pdo->prepare("
    SELECT ip.*, pr.nombre, pr.imagen
    FROM item_pedido ip
    JOIN producto pr ON ip.id_producto = pr.id_producto
    WHERE ip.id_pedido = ?
");
$stmt->execute([$pedido_id]);
$items = $stmt->fetchAll();

// Calcular total (por si acaso no está guardado en el pedido)
$total = 0;
foreach ($items as $item) {
    $total += $item['cantidad'] * $item['precio_unitario'];
}

// Formatear fecha
$fecha_pedido = date('d/m/Y H:i', strtotime($pedido['fecha_pedido']));
?>

<!DOCTYPE html>
<html lang="es">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Confirmación de Pedido - <?= APP_NAME ?></title>

   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="../assets/css/style.css">

   <style>
      .order-container {
         max-width: 800px;
         margin: 2rem auto;
         padding: 2rem;
         background: #fff;
         border-radius: 0.5rem;
         box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
      }
      
      .order-header {
         text-align: center;
         margin-bottom: 2rem;
      }
      
      .order-header i {
         font-size: 4rem;
         color: #27ae60;
         margin-bottom: 1rem;
      }
      
      .order-details {
         display: grid;
         grid-template-columns: 1fr 1fr;
         gap: 1.5rem;
         margin-bottom: 2rem;
      }
      
      .order-items {
         margin-bottom: 2rem;
      }
      
      .order-item {
         display: flex;
         align-items: center;
         padding: 1rem 0;
         border-bottom: 1px solid #eee;
      }
      
      .order-item img {
         width: 60px;
         height: 60px;
         object-fit: cover;
         border-radius: 0.5rem;
         margin-right: 1rem;
      }
      
      .order-item-info {
         flex-grow: 1;
      }
      
      .order-total {
         text-align: right;
         font-size: 1.5rem;
         font-weight: bold;
         margin-top: 1rem;
      }
      
      .order-actions {
         text-align: center;
         margin-top: 2rem;
      }
      
      @media (max-width: 768px) {
         .order-details {
            grid-template-columns: 1fr;
         }
      }
   </style>
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="order-container">
   <div class="order-header">
      <i class="fas fa-check-circle"></i>
      <h1>¡Pedido Confirmado!</h1>
      <p>Gracias por tu compra. Tu pedido ha sido recibido y está siendo procesado.</p>
      <p class="order-number">Número de pedido: <strong>#<?= $pedido_id ?></strong></p>
   </div>
   
   <div class="order-details">
      <div>
         <h3>Información del Pedido</h3>
         <p><strong>Fecha:</strong> <?= $fecha_pedido ?></p>
         <p><strong>Estado:</strong> 
            <span class="status-<?= $pedido['estado'] ?>">
               <?= ucfirst($pedido['estado']) ?>
            </span>
         </p>
         <p><strong>Tipo de pedido:</strong> 
            <?= $pedido['tipo_pedido'] === 'domicilio' ? 'Delivery a domicilio' : 'Recoger en local' ?>
         </p>
      </div>
      
      <div>
         <h3>Información de Entrega</h3>
         <?php if ($pedido['tipo_pedido'] === 'domicilio'): ?>
            <p><strong>Dirección:</strong> <?= htmlspecialchars($pedido['direccion_entrega']) ?></p>
         <?php else: ?>
            <p>Recogerás tu pedido en nuestro local</p>
         <?php endif; ?>
         <p><strong>Teléfono:</strong> <?= htmlspecialchars($pedido['telefono_contacto']) ?></p>
         <p><strong>Método de pago:</strong> <?= ucfirst($pedido['metodo_pago']) ?></p>
      </div>
   </div>
   
   <div class="order-items">
      <h3>Productos</h3>
      <?php foreach ($items as $item): ?>
      <div class="order-item">
         <?php if ($item['imagen']): ?>
            <img src="data:image/jpeg;base64,<?= base64_encode($item['imagen']) ?>" alt="<?= htmlspecialchars($item['nombre']) ?>">
         <?php else: ?>
            <img src="<?= APP_URL ?>/assets/images/default-product.jpg" alt="Producto">
         <?php endif; ?>
         <div class="order-item-info">
            <h4><?= htmlspecialchars($item['nombre']) ?></h4>
            <p><?= $item['cantidad'] ?> x S/<?= number_format($item['precio_unitario'], 2) ?></p>
            <?php if ($item['comentarios']): ?>
               <p><small><?= htmlspecialchars($item['comentarios']) ?></small></p>
            <?php endif; ?>
         </div>
         <div>S/<?= number_format($item['cantidad'] * $item['precio_unitario'], 2) ?></div>
      </div>
      <?php endforeach; ?>
   </div>
   
   <div class="order-total">
      <p>Total: <span>S/<?= number_format($pedido['total'] ?? $total, 2) ?></span></p>
   </div>
   
   <?php if ($pedido['notas']): ?>
   <div class="order-notes">
      <h3>Notas adicionales</h3>
      <p><?= htmlspecialchars($pedido['notas']) ?></p>
   </div>
   <?php endif; ?>
   
   <div class="order-actions">
      <a href="<?= APP_URL ?>/client/account_orders.php" class="btn">Ver mis pedidos</a>
      <a href="<?= APP_URL ?>/client/menu_all.php" class="btn">Seguir comprando</a>
   </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>