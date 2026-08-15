<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y rol de administrador/mesero
require_auth();
require_role([2, 3]); // Rol de mesero (2) o administrador (3)

// Procesar cambio de estado si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = get_db_connection()->prepare("UPDATE pedido SET estado = ? WHERE id_pedido = ?");
        $stmt->execute([$new_status, $order_id]);
        $_SESSION['success_message'] = "Estado del pedido actualizado correctamente";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error al actualizar el estado: " . $e->getMessage();
    }
}

// Procesar eliminación si se envió el parámetro
if (isset($_GET['delete'])) {
    $order_id = $_GET['delete'];
    
    try {
        // Eliminar primero los items del pedido
        get_db_connection()->prepare("DELETE FROM item_pedido WHERE id_pedido = ?")->execute([$order_id]);
        // Luego eliminar el pedido
        get_db_connection()->prepare("DELETE FROM pedido WHERE id_pedido = ?")->execute([$order_id]);
        $_SESSION['success_message'] = "Pedido eliminado correctamente";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error al eliminar el pedido: " . $e->getMessage();
    }
    
    header("Location: pedidos.php");
    exit;
}

// Obtener todos los pedidos
$select_orders = get_db_connection()->prepare("
    SELECT p.*, u.nombre as nombre_usuario, c.nombre as nombre_cliente 
    FROM pedido p
    LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
    LEFT JOIN cliente c ON p.id_cliente = c.id_cliente
    ORDER BY p.fecha_pedido DESC
");
$select_orders->execute();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pedidos - Brostería Ceci</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
</head>
<body>
<?php include __DIR__ . '/../header.php' ?>
<style>
    .section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    }

    /* Botón pequeño */
    .small-btn {
        padding: 0.6rem 1.2rem;
        font-size: 1.4rem;
        border-radius: 0.4rem;
    }

    /* Estilo para el ícono dentro del botón */
    .small-btn i {
        font-size: 1.2rem;
        margin-right: 0.5rem;
    }
</style>
<section class="placed-orders">
    <div class="section-header">
        <h1 class="heading">Pedidos Realizados</h1>
        <a href="<?= APP_URL ?>/admin/pedidos/nuevo.php" class="btn btn-sm p-2" style="width: 300px; height: 40px;">
            <i class="fas fa-plus"></i> Nuevo Pedido
        </a>
    </div>

    <div class="box-container">
        <?php if ($select_orders->rowCount() > 0): ?>
            <?php while($order = $select_orders->fetch(PDO::FETCH_ASSOC)): ?>
            <div class="box">
                <p> ID Pedido: <span><?= e($order['id_pedido']) ?></span> </p>
                <p> Fecha: <span><?= e(date('d/m/Y H:i', strtotime($order['fecha_pedido']))) ?></span> </p>
                <p> Cliente: <span><?= e($order['nombre_cliente'] ?? 'Cliente no registrado') ?></span> </p>
                <p> Tipo: <span><?= e(ucfirst($order['tipo_pedido'])) ?></span> </p>
                <p> Total: <span>S/ <?= e(number_format($order['total'], 2)) ?></span> </p>
                <p> Método Pago: <span><?= e($order['metodo_pago'] ? ucfirst($order['metodo_pago']) : 'No especificado') ?></span> </p>
                <p> Origen: <span><?= e($order['origen'] === 'web' ? 'Web' : 'Mesero') ?></span> </p>
                <form action="<?= APP_URL ?>/admin/pedidos/cambiar_estado.php" method="POST">
                    <input type="hidden" name="id_pedido" value="<?= e($order['id_pedido']) ?>">
                    <input type="hidden" name="redirect_url" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    
                    <select name="estado" class="drop-down">
                        <option value="" selected disabled><?= e(ucfirst(str_replace('_', ' ', $order['estado']))) ?></option>
                        <option value="pendiente">Pendiente</option>
                        <option value="en_preparacion">En preparación</option>
                        <option value="listo">Listo</option>
                        <option value="entregado">Entregado</option>
                        <option value="por_pagar">Por pagar</option>
                        <option value="anulado">Anulado</option>
                    </select>
                    
                    <div class="flex-btn">
                        <input type="submit" value="Actualizar" class="btn" name="update_status">
                    </div>
                </form>
                
                <a href="<?= APP_URL ?>/admin/pedidos/ver.php?id=<?= e($order['id_pedido']) ?>" class="btn">Ver Detalles</a>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="empty">No hay pedidos registrados todavía!</p>
        <?php endif; ?>
    </div>
</section>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/admin_script.js"></script>
</body>
</html>