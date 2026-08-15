<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

require_auth();
require_role([2, 3]); // Rol de mesero (2) o administrador (3)

$id_pedido = $_GET['id'] ?? 0;

// Obtener información del pedido
$stmt = get_db_connection()->prepare("
    SELECT p.*, u.nombre as nombre_usuario, c.nombre as nombre_cliente 
    FROM pedido p
    LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
    LEFT JOIN cliente c ON p.id_cliente = c.id_cliente
    WHERE p.id_pedido = ?
");
$stmt->execute([$id_pedido]);
$pedido = $stmt->fetch();

if (!$pedido) {
    $_SESSION['error_message'] = "Pedido no encontrado";
    redirect("/admin/pedidos/");
}

// Obtener items del pedido (versión corregida)
$stmt = get_db_connection()->prepare("
    SELECT ip.*, pr.nombre as nombre_producto 
    FROM item_pedido ip
    JOIN producto pr ON ip.id_producto = pr.id_producto
    WHERE ip.id_pedido = ?
");
$stmt->execute([$id_pedido]);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Pedido - Brostería Ceci</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
</head>
<body>

<?php include __DIR__ . '/../header.php'; ?>

<section class="crud-section">
    <div class="section-header">
        <h1 class="heading">Detalles del Pedido #<?= e($pedido['id_pedido']) ?></h1>
        
        <div class="action-buttons">
            <a href="<?= APP_URL ?>/admin/pedidos/pedidos.php" class="btn">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
    
    <div class="pedido-details">
        <div class="details-grid">
            <div class="detail-group">
                <h3>Información del Pedido</h3>
                <p><strong>Fecha:</strong> 
                    <?= e($pedido['fecha_pedido'] ? format_date($pedido['fecha_pedido']) : 'Fecha no disponible') ?>
                </p>
                <p><strong>Tipo:</strong> <?= e(ucfirst($pedido['tipo_pedido'])) ?></p>
                <p><strong>Estado:</strong> 
                    <span class="estado-badge estado-<?= e($pedido['estado']) ?>">
                        <?= e(ucfirst(str_replace('_', ' ', $pedido['estado']))) ?>
                    </span>
                </p>
                <p><strong>Origen:</strong> 
                    <?php if ($pedido['origen'] === 'web'): ?>
                        <span class="badge web">Web</span>
                    <?php else: ?>
                        <span class="badge mesero">Mesero</span>
                    <?php endif; ?>
                </p>
            </div>
            
            <div class="detail-group">
                <h3>Información de Entrega</h3>
                <?php if ($pedido['tipo_pedido'] === 'domicilio'): ?>
                    <p><strong>Dirección:</strong> <?= e($pedido['direccion_entrega'] ?? 'N/A') ?></p>
                    <p><strong>Teléfono:</strong> <?= e($pedido['telefono_contacto'] ?? 'N/A') ?></p>
                <?php elseif ($pedido['tipo_pedido'] === 'mesa'): ?>
                    <p>Consumo en local</p>
                <?php else: ?>
                    <p>Recoger en tienda</p>
                <?php endif; ?>
                <p><strong>Método de pago:</strong> <?= e($pedido['metodo_pago'] ? ucfirst($pedido['metodo_pago']) : 'No especificado') ?></p>
            </div>
            
            <div class="detail-group">
                <h3>Responsable</h3>
                <p><strong>Registrado por:</strong> <?= e($pedido['nombre_usuario'] ?? 'N/A') ?></p>
                <?php if ($pedido['nombre_cliente']): ?>
                    <p><strong>Cliente:</strong> <?= e($pedido['nombre_cliente']) ?></p>
                <?php endif; ?>
            </div>
            
            <div class="detail-group">
                <h3>Notas</h3>
                <p><?= e($pedido['notas'] ?: 'Ninguna') ?></p>
            </div>
        </div>
        
        <div class="items-table">
            <h3>Productos</h3>
            <table class="crud-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unitario</th>
                        <th>Subtotal</th>
                        <th>Comentarios</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['nombre_producto']) ?></td>
                        <td><?= e($item['cantidad']) ?></td>
                        <td>S/ <?= e(number_format($item['precio_unitario'], 2)) ?></td>
                        <td>S/ <?= e(number_format($item['precio_unitario'] * $item['cantidad'], 2)) ?></td>
                        <td><?= e($item['comentarios'] ?? 'Ninguno') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right"><strong>Total:</strong></td>
                        <td colspan="2"><strong>S/ <?= e(number_format($pedido['total'], 2)) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>

</body>
</html>