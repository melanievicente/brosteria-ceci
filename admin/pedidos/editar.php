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
    LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
    LEFT JOIN clientes c ON p.id_cliente = c.id_cliente
    WHERE p.id_pedido = ?
");
$stmt->execute([$id_pedido]);
$pedido = $stmt->fetch();

if (!$pedido) {
    $_SESSION['error_message'] = "Pedido no encontrado";
    redirect("/admin/pedidos/");
}

// Verificar si se puede editar (solo pedidos de mesero o admin)
if ($pedido['origen'] !== 'mesero' && $current_user['id_rol'] != 3) {
    $_SESSION['error_message'] = "No tienes permiso para editar este pedido";
    redirect("/admin/pedidos/ver.php?id=$id_pedido");
}

// Obtener items del pedido
$items = get_db_connection()->prepare("
    SELECT ip.*, pr.nombre as nombre_producto, pr.precio as precio_actual
    FROM item_pedido ip
    JOIN productos pr ON ip.id_producto = pr.id_producto
    WHERE ip.id_pedido = ?
")->execute([$id_pedido])->fetchAll();

// Obtener productos disponibles
$productos = get_db_connection()->query("SELECT id_producto, nombre, precio FROM productos WHERE estado = 'activo'")->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = get_db_connection();
        $db->beginTransaction();
        
        // Datos del pedido
        $tipo_pedido = $_POST['tipo_pedido'];
        $notas = $_POST['notas'] ?? null;
        $metodo_pago = $_POST['metodo_pago'] ?? null;
        
        // Actualizar pedido
        $stmt = $db->prepare("UPDATE pedido SET
            tipo_pedido = ?,
            notas = ?,
            metodo_pago = ?
            WHERE id_pedido = ?
        ");
        
        $stmt->execute([
            $tipo_pedido,
            $notas,
            $metodo_pago,
            $id_pedido
        ]);
        
        // Eliminar items antiguos
        $db->prepare("DELETE FROM item_pedido WHERE id_pedido = ?")
           ->execute([$id_pedido]);
        
        $total = 0;
        
        // Insertar nuevos items
        foreach ($_POST['productos'] as $item) {
            $id_producto = $item['id_producto'];
            $cantidad = $item['cantidad'];
            $comentarios = $item['comentarios'] ?? null;
            
            // Obtener precio del producto
            $producto = $db->query("SELECT precio FROM productos WHERE id_producto = $id_producto")->fetch();
            $precio_unitario = $producto['precio'];
            
            $stmt = $db->prepare("INSERT INTO item_pedido (
                id_pedido, 
                id_producto, 
                cantidad, 
                precio_unitario, 
                comentarios
            ) VALUES (?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $id_pedido,
                $id_producto,
                $cantidad,
                $precio_unitario,
                $comentarios
            ]);
            
            $total += $precio_unitario * $cantidad;
        }
        
        // Actualizar total del pedido
        $db->prepare("UPDATE pedido SET total = ? WHERE id_pedido = ?")
           ->execute([$total, $id_pedido]);
        
        $db->commit();
        
        $_SESSION['success_message'] = "Pedido actualizado correctamente";
        redirect("/admin/pedidos/ver.php?id=$id_pedido");
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error_message'] = "Error al actualizar el pedido: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Pedido - Brostería Ceci</title>
    <link rel="stylesheet" href="../../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php include __DIR__ . '/../../header.php'; ?>

<section class="crud-section">
    <h1 class="heading">Editar Pedido #<?= e($pedido['id_pedido']) ?></h1>
    
    <form method="post" class="crud-form">
        <div class="form-grid">
            <div class="form-group">
                <label for="tipo_pedido">Tipo de Pedido *</label>
                <select name="tipo_pedido" id="tipo_pedido" required>
                    <option value="mesa" <?= $pedido['tipo_pedido'] === 'mesa' ? 'selected' : '' ?>>Mesa</option>
                    <option value="domicilio" <?= $pedido['tipo_pedido'] === 'domicilio' ? 'selected' : '' ?>>Domicilio</option>
                    <option value="recoger" <?= $pedido['tipo_pedido'] === 'recoger' ? 'selected' : '' ?>>Recoger en tienda</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="metodo_pago">Método de Pago</label>
                <select name="metodo_pago" id="metodo_paygo">
                    <option value="">Seleccionar...</option>
                    <option value="efectivo" <?= $pedido['metodo_pago'] === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
                    <option value="yape" <?= $pedido['metodo_pago'] === 'yape' ? 'selected' : '' ?>>Yape</option>
                    <option value="plin" <?= $pedido['metodo_pago'] === 'plin' ? 'selected' : '' ?>>Plin</option>
                </select>
            </div>
            
            <div class="form-group full-width">
                <label for="notas">Notas adicionales</label>
                <textarea name="notas" id="notas" rows="3"><?= e($pedido['notas']) ?></textarea>
            </div>
        </div>
        
        <h3>Productos</h3>
        <div id="productos-container">
            <?php foreach ($items as $index => $item): ?>
            <div class="producto-item">
                <div class="producto-grid">
                    <div class="form-group">
                        <label>Producto *</label>
                        <select name="productos[<?= $index ?>][id_producto]" class="producto-select" required>
                            <option value="">Seleccionar producto</option>
                            <?php foreach ($productos as $producto): ?>
                            <option value="<?= e($producto['id_producto']) ?>" 
                                data-precio="<?= e($producto['precio']) ?>"
                                <?= $item['id_producto'] == $producto['id_producto'] ? 'selected' : '' ?>>
                                <?= e($producto['nombre']) ?> - S/ <?= e(number_format($producto['precio'], 2)) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Cantidad *</label>
                        <input type="number" name="productos[<?= $index ?>][cantidad]" min="1" value="<?= e($item['cantidad']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Comentarios</label>
                        <input type="text" name="productos[<?= $index ?>][comentarios]" value="<?= e($item['comentarios']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="btn btn-danger remove-producto" style="margin-top: 25px;">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="form-actions">
            <button type="button" id="add-producto" class="btn">
                <i class="fas fa-plus"></i> Agregar Producto
            </button>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Guardar Cambios
            </button>
            
            <a href="../pedidos.php" class="btn">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </div>
    </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Contador para nuevos productos
    let productoCounter = <?= count($items) ?>;
    
    // Agregar nuevo producto
    document.getElementById('add-producto').addEventListener('click', function() {
        const container = document.getElementById('productos-container');
        const newItem = document.createElement('div');
        newItem.className = 'producto-item';
        newItem.innerHTML = `
            <div class="producto-grid">
                <div class="form-group">
                    <label>Producto *</label>
                    <select name="productos[${productoCounter}][id_producto]" class="producto-select" required>
                        <option value="">Seleccionar producto</option>
                        <?php foreach ($productos as $producto): ?>
                        <option value="<?= e($producto['id_producto']) ?>" data-precio="<?= e($producto['precio']) ?>">
                            <?= e($producto['nombre']) ?> - S/ <?= e(number_format($producto['precio'], 2)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Cantidad *</label>
                    <input type="number" name="productos[${productoCounter}][cantidad]" min="1" value="1" required>
                </div>
                
                <div class="form-group">
                    <label>Comentarios</label>
                    <input type="text" name="productos[${productoCounter}][comentarios]">
                </div>
                
                <div class="form-group">
                    <button type="button" class="btn btn-danger remove-producto" style="margin-top: 25px;">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
        
        container.appendChild(newItem);
        productoCounter++;
    });
    
    // Eliminar producto
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-producto')) {
            const item = e.target.closest('.producto-item');
            if (document.querySelectorAll('.producto-item').length > 1) {
                item.remove();
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: '¡Atención!',
                    text: 'Debe haber al menos un producto en el pedido'
                });
            }
        }
    });
});
</script>

<?php include __DIR__ . '/../../footer.php'; ?>
</body>
</html>