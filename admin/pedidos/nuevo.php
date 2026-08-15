<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

require_auth();
require_role([2, 3]); // Rol de mesero (2) o administrador (3)

$current_user = get_current_admin();

// Obtener productos disponibles
$productos = get_db_connection()->query("SELECT id_producto, nombre, precio FROM producto WHERE estado = 'disponible'")->fetchAll();

// Obtener clientes registrados
$clientes = get_db_connection()->query("SELECT id_cliente, CONCAT(nombre, ' ', apellido) as nombre_completo FROM cliente WHERE estado = 'activo'")->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = get_db_connection();
        $db->beginTransaction();
        
        // Datos del pedido
        $tipo_pedido = $_POST['tipo_pedido'];
        $notas = $_POST['notas'] ?? null;
        $metodo_pago = $_POST['metodo_pago'] ?? null;
        $id_cliente = !empty($_POST['id_cliente']) ? $_POST['id_cliente'] : null;
        $cliente_nombre = !empty($_POST['cliente']) ? $_POST['cliente'] : null;
        
        // Insertar pedido
        $stmt = $db->prepare("INSERT INTO pedido (
            id_usuario, 
            id_cliente,
            tipo_pedido, 
            notas, 
            metodo_pago, 
            total, 
            origen
        ) VALUES (?, ?, ?, ?, ?, 0, 'mesero')");
        
        $stmt->execute([
            $current_user['id_usuario'],
            $id_cliente,
            $tipo_pedido,
            $notas,
            $metodo_pago
        ]);
        
        $id_pedido = $db->lastInsertId();
        $total = 0;
        
        // Insertar items del pedido
        foreach ($_POST['producto'] as $item) {
            $id_producto = $item['id_producto'];
            $cantidad = $item['cantidad'];
            $comentarios = $item['comentarios'] ?? null;
            
            // Obtener precio del producto
            $producto = $db->query("SELECT precio FROM producto WHERE id_producto = $id_producto")->fetch();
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
        
        $_SESSION['success_message'] = "Pedido registrado correctamente";
        redirect("/admin/pedidos/ver.php?id=$id_pedido");
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error_message'] = "Error al registrar el pedido: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Pedido</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
</head>
<body>
<?php include __DIR__ . '/../header.php'; ?>

<section class="add-orders">
   <form action="" method="POST">
      <h3>Añadir nuevo pedido</h3>
      
      <div class="form-group">
         <select name="id_cliente" class="box">
            <option value="">Seleccionar cliente (opcional)</option>
            <?php foreach ($clientes as $cliente): ?>
            <option value="<?= e($cliente['id_cliente']) ?>">
                <?= e($cliente['nombre_completo']) ?>
            </option>
            <?php endforeach; ?>
         </select>
      </div>
      
      <div class="form-group">
         <select name="tipo_pedido" class="box" required>
            <option value="">Tipo de pedido</option>
            <option value="recoger">Para llevar</option>
            <option value="mesa">En el local</option>
            <option value="domicilio">Domicilio</option>
         </select>
      </div>
      
      <div class="form-group">
         <select name="metodo_pago" class="box">
            <option value="">Método de pago</option>
            <option value="efectivo">Efectivo</option>
            <option value="yape">Yape</option>
            <option value="plin">Plin</option>
         </select>
      </div>
      
      <div class="form-group">
         <input type="text" name="notas" placeholder="Notas adicionales" class="box">
      </div>

      <div id="productos-container">
         <div class="producto-item">
            <div class="producto-grid">
               <div class="form-group">
                    <label>Producto *</label>
                    <select name="producto[0][id_producto]" class="producto-select select2-search" required>
                        <option value="">Seleccionar producto</option>
                        <?php foreach ($productos as $producto): ?>
                        <option value="<?= e($producto['id_producto']) ?>">
                            <?= e($producto['nombre']) ?> - S/ <?= e(number_format($producto['precio'], 2)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
               
               <div class="form-group">
                  <label>Cantidad *</label>
                  <input type="number" name="producto[0][cantidad]" min="1" value="1" required>
               </div>
               
               <div class="form-group">
                  <label>Comentarios</label>
                  <input type="text" name="producto[0][comentarios]">
               </div>
               
               <div class="form-group">
                  <button type="button" class="remove-producto">
                     <i class="fas fa-trash"></i>
                  </button>
               </div>
            </div>
         </div>
      </div>
      
      <button type="button" id="add-producto" class="btn">
         <i class="fas fa-plus"></i> Añadir otro producto
      </button>
      
      <input type="submit" value="Guardar pedido" name="add_order" class="btn" style="margin-top: 2rem;">
   </form>
</section>

<script src="../../assets/js/admin_script.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const productosContainer = document.getElementById('productos-container');
    const addProductoBtn = document.getElementById('add-producto');
    let productoCounter = 1;

    // Función para añadir nuevo producto
    addProductoBtn.addEventListener('click', function() {
        // Clonar el primer producto
        const originalProducto = document.querySelector('.producto-item');
        const newProducto = originalProducto.cloneNode(true);
        
        // Actualizar los nombres de los inputs
        const inputs = newProducto.querySelectorAll('[name]');
        inputs.forEach(input => {
            const name = input.getAttribute('name').replace('[0]', `[${productoCounter}]`);
            input.setAttribute('name', name);
            input.value = input.type === 'number' ? '1' : '';
        });
        
        // Agregar al contenedor
        productosContainer.appendChild(newProducto);
        productoCounter++;
    });

    // Eliminar producto (excepto el primero)
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-producto')) {
            const productoItems = document.querySelectorAll('.producto-item');
            if (productoItems.length > 1) {
                e.target.closest('.producto-item').remove();
            }
        }
    });
});
</script>
</body>
</html>