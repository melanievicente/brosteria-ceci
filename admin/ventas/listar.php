<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y rol de administrador/cajero
require_auth();
require_role([1, 3]); // Rol de cajero (1) o administrador (3)

// Obtener todas las ventas registradas
$select_ventas = get_db_connection()->prepare("
    SELECT v.*, p.estado as estado_pedido, c.nombre as nombre_cliente
    FROM venta v
    JOIN pedido p ON v.id_pedido = p.id_pedido
    LEFT JOIN cliente c ON p.id_cliente = c.id_cliente
    ORDER BY v.fecha_cierre DESC
");
$select_ventas->execute();

// Contar pedidos pendientes de registro
$pendientes_stmt = get_db_connection()->prepare("
    SELECT COUNT(*) as total 
    FROM pedido 
    WHERE estado = 'por_pagar'
    AND NOT EXISTS (SELECT 1 FROM venta WHERE venta.id_pedido = pedido.id_pedido)
");
$pendientes_stmt->execute();
$pendientes = $pendientes_stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de Ventas - Brostería Ceci</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        .text-success { color: green; }
        .text-danger { color: red; }
        .text-warning { color: orange; }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .badge {
            background-color: #ff4757;
            color: white;
            border-radius: 50%;
            padding: 0.2rem 0.5rem;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }
        .totales-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
            margin: 1rem 0;
        }
        .totales-grid p {
            margin: 0;
        }
        .payment-method-display {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            background: #f0f0f0;
            border-radius: 0.4rem;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../header.php' ?>

<section class="placed-orders">
    <div class="section-header">
        <h1 class="heading">Ventas Registradas</h1>
        <a href="registrar.php" class="btn">
            <i class="fas fa-cash-register"></i> Registrar Ventas
            <?php if ($pendientes > 0): ?>
                <span class="badge"><?= e($pendientes) ?></span>
            <?php endif; ?>
        </a>
    </div>
    
    <div class="box-container">
        <?php if ($select_ventas->rowCount() > 0): ?>
            <?php while($venta = $select_ventas->fetch(PDO::FETCH_ASSOC)): ?>
            <div class="box">
                <p>ID Venta: <span><?= e($venta['id_venta']) ?></span></p>
                <p>ID Pedido: <span><?= e($venta['id_pedido']) ?></span></p>
                <p>Fecha Pedido: <span><?= e(date('d/m/Y H:i', strtotime($venta['fecha_pedido']))) ?></span></p>
                <p>Fecha Cierre: <span><?= e(date('d/m/Y H:i', strtotime($venta['fecha_cierre']))) ?></span></p>
                <p>Cliente: <span><?= e($venta['nombre_cliente'] ?? 'Cliente no registrado') ?></span></p>
                <p>Tipo: <span><?= e(ucfirst($venta['tipo_pedido'])) ?></span></p>
                
                <div class="totales-grid">
                    <p>Subtotal:</p>
                    <p>S/ <?= e(number_format($venta['subtotal'], 2)) ?></p>
                    
                    <p>Base Imponible:</p>
                    <p>S/ <?= e(number_format($venta['subtotal'] / 1.18, 2)) ?></p>
                    
                    <p>IGV (18%):</p>
                    <p>S/ <?= e(number_format($venta['subtotal'] - ($venta['subtotal'] / 1.18), 2)) ?></p>
                    
                    <p>Descuento:</p>
                    <p>S/ <?= e(number_format($venta['descuento'], 2)) ?></p>
                    
                    <p>Total:</p>
                    <p>S/ <?= e(number_format($venta['total'], 2)) ?></p>
                </div>
                
                <p>Método Pago: 
                    <span class="payment-method-display">
                        <i class="fas fa-<?= e($venta['metodo_pago'] === 'efectivo' ? 'money-bill-wave' : 
                                         ($venta['metodo_pago'] === 'tarjeta' ? 'credit-card' : 
                                         ($venta['metodo_pago'] === 'yape' ? 'mobile-alt' : 'wallet'))) ?>"></i>
                        <?= e(ucfirst($venta['metodo_pago'])) ?>
                    </span>
                </p>
                
                <p>Estado Venta: 
                    <span class="<?= 
                        e($venta['estado_final'] === 'completado' ? 'text-success' : 
                          ($venta['estado_final'] === 'anulado' ? 'text-danger' : 'text-warning')) 
                    ?>">
                        <?= e(ucfirst($venta['estado_final'])) ?>
                    </span>
                </p>
                
                <?php if ($venta['estado_final'] === 'anulado' && $venta['motivo_anulacion']): ?>
                <p>Motivo Anulación: <span><?= e($venta['motivo_anulacion']) ?></span></p>
                <?php endif; ?>
                
                <div class="flex-btn">
                    <a href="<?= APP_URL ?>/admin/pedidos/ver.php?id=<?= e($venta['id_pedido']) ?>" class="btn">
                        <i class="fas fa-eye"></i> Ver Pedido
                    </a>
                    <a href="<?= APP_URL ?>/admin/ventas/registrar.php" class="btn">
                        <i class="fas fa-plus"></i> Nueva Venta
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty" style="text-align: center;">
                <p>No hay ventas registradas todavía</p>
                <a href="registrar.php" class="btn" style="margin-top: 1rem;">
                    <i class="fas fa-cash-register"></i> Registrar Primera Venta
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<script src="../../assets/js/admin_script.js"></script>
</body>
</html>