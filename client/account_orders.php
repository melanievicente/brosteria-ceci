<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

// Requiere autenticación
client_login_required();

// Obtener conexión a la base de datos
$pdo = get_db_connection();

$client_id = $_SESSION['client_id'];

// Obtener todos los pedidos del cliente ordenados por fecha descendente
$stmt = $pdo->prepare("
    SELECT p.*, 
           COUNT(ip.id_item) as total_items,
           SUM(ip.cantidad * ip.precio_unitario) as calculated_total
    FROM pedido p
    LEFT JOIN item_pedido ip ON p.id_pedido = ip.id_pedido
    WHERE p.id_cliente = ?
    GROUP BY p.id_pedido
    ORDER BY p.fecha_pedido DESC
");
$stmt->execute([$client_id]);
$pedidos = $stmt->fetchAll();

// Función para traducir estados
function translateEstado($estado) {
    $estados = [
        'pendiente' => 'Pendiente',
        'en_preparacion' => 'En preparación',
        'listo' => 'Listo para recoger',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado'
    ];
    return $estados[$estado] ?? $estado;
}

// Función para traducir tipo de pedido
function translateTipoPedido($tipo) {
    $tipos = [
        'mesa' => 'Consumo en local',
        'domicilio' => 'Delivery a domicilio',
        'recoger' => 'Recoger en local'
    ];
    return $tipos[$tipo] ?? $tipo;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Pedidos - <?= APP_NAME ?></title>
    
    <!-- font awesome cdn link  -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    
    <!-- custom css file link  -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="orders">
   <h1 class="title">Mis pedidos</h1>
   
   <div class="box-container">
      <?php if (empty($pedidos)): ?>
         <p class="empty">no hay pedidos realizados todavía!</p>
      <?php else: ?>
         <?php foreach ($pedidos as $pedido): ?>
            <?php 
            // Obtener items detallados para este pedido
            $stmt = $pdo->prepare("
               SELECT ip.*, p.nombre
               FROM item_pedido ip
               JOIN producto p ON ip.id_producto = p.id_producto
               WHERE ip.id_pedido = ?
            ");
            $stmt->execute([$pedido['id_pedido']]);
            $items = $stmt->fetchAll();
            
            // Formatear lista de productos
            $productos_lista = [];
            foreach ($items as $item) {
               $productos_lista[] = $item['cantidad'] . 'x ' . $item['nombre'];
            }
            $total_products = implode(', ', $productos_lista);
            ?>
            
            <div class="box">
               <p>fecha : <span><?= date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])) ?></span></p>
               <p>tipo : <span>
                  <?= match($pedido['tipo_pedido']) {
                     'domicilio' => 'Delivery',
                     'recoger' => 'Recoger en local',
                     default => $pedido['tipo_pedido']
                  } ?>
               </span></p>
               
               <?php if ($pedido['tipo_pedido'] === 'domicilio' && !empty($pedido['direccion_entrega'])): ?>
                  <p>dirección : <span><?= htmlspecialchars($pedido['direccion_entrega']) ?></span></p>
               <?php endif; ?>
               
               <p>teléfono : <span><?= htmlspecialchars($pedido['telefono_contacto']) ?></span></p>
               <p>método de pago : <span><?= htmlspecialchars($pedido['metodo_pago']) ?></span></p>
               <p>tus productos : <span><?= htmlspecialchars($total_products) ?></span></p>
               <p>total : <span>S/<?= number_format($pedido['total'] ?? $pedido['total_price'], 2) ?></span></p>
               <p> estado : 
                  <span style="color:<?= match($pedido['estado']) {
                     'pendiente' => 'orange',
                     'en_preparacion' => 'blue',
                     'listo' => 'green',
                     'entregado' => 'darkgreen',
                     'cancelado' => 'red',
                     default => 'black'
                  } ?>">
                     <?= match($pedido['estado']) {
                        'pendiente' => 'Pendiente',
                        'en_preparacion' => 'En preparación',
                        'listo' => 'Listo',
                        'entregado' => 'Entregado',
                        'cancelado' => 'Cancelado',
                        default => $pedido['estado']
                     } ?>
                  </span> 
               </p>
            </div>
         <?php endforeach; ?>
      <?php endif; ?>
   </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>