<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

// Requiere autenticación
client_login_required();

// Obtener conexión a la base de datos
$pdo = get_db_connection();

$client_id = $_SESSION['client_id'];

// Obtener el carrito activo del cliente o crear uno nuevo
$stmt = $pdo->query("
    SELECT * FROM carrito 
    WHERE id_cliente = $client_id AND estado = 'activo'
    LIMIT 1
");
$carrito = $stmt->fetch();

if (!$carrito) {
    // Crear nuevo carrito si no existe
    $pdo->exec("
        INSERT INTO carrito (id_cliente, estado) 
        VALUES ($client_id, 'activo')
    ");
    $carrito_id = $pdo->lastInsertId();
} else {
    $carrito_id = $carrito['id_carrito'];
}

// Procesar acciones del carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_item'])) {
        // Eliminar item del carrito
        $item_id = (int)$_POST['item_id'];
        $stmt = $pdo->prepare("DELETE FROM item_carrito WHERE id_item = ? AND id_carrito = ?");
        $stmt->execute([$item_id, $carrito_id]);
        
        set_flash_message('success', 'Producto eliminado del carrito');
        header('Location: ' . APP_URL . '/client/cart_view.php');
        exit;
    } elseif (isset($_POST['update_quantity'])) {
        // Actualizar cantidad
        $item_id = (int)$_POST['item_id'];
        $new_quantity = (int)$_POST['quantity'];
        
        if ($new_quantity > 0) {
            $stmt = $pdo->prepare("
                UPDATE item_carrito 
                SET cantidad = ? 
                WHERE id_item = ? AND id_carrito = ?
            ");
            $stmt->execute([$new_quantity, $item_id, $carrito_id]);
            
            set_flash_message('success', 'Cantidad actualizada');
        } else {
            // Si la cantidad es 0, eliminar el item
            $stmt = $pdo->prepare("DELETE FROM item_carrito WHERE id_item = ? AND id_carrito = ?");
            $stmt->execute([$item_id, $carrito_id]);
            
            set_flash_message('success', 'Producto eliminado del carrito');
        }
        
        header('Location: ' . APP_URL . '/client/cart_view.php');
        exit;
    }
}

// Obtener items del carrito con información de productos
$stmt = $pdo->query("
    SELECT i.*, p.nombre, p.precio, p.imagen 
    FROM item_carrito i
    JOIN producto p ON i.id_producto = p.id_producto
    WHERE i.id_carrito = $carrito_id
");
$items = $stmt->fetchAll();

// Calcular total
$total = 0;
foreach ($items as $item) {
    $total += $item['cantidad'] * $item['precio_unitario'];
}

// Procesar el pedido desde el modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    try {
        $pdo->beginTransaction();
        
        // Obtener datos del formulario
        $tipo_pedido = $_POST['tipo_pedido'];
        $direccion = ($tipo_pedido === 'domicilio') ? $_POST['direccion'] : null;
        $telefono = $_POST['telefono'];
        $metodo_pago = isset($_POST['metodo_pago']) ? $_POST['metodo_pago'] : 'efectivo';
        $notas = $_POST['notas'] ?? null;
        
        // Insertar en tabla PEDIDO
        $stmt = $pdo->prepare("
            INSERT INTO pedido (
                id_cliente, 
                fecha_pedido, 
                estado, 
                tipo_pedido, 
                direccion_entrega, 
                telefono_contacto, 
                notas, 
                total, 
                metodo_pago, 
                origen
            ) VALUES (?, NOW(), 'pendiente', ?, ?, ?, ?, ?, ?, 'web')
        ");
        $stmt->execute([
            $client_id,
            $tipo_pedido,
            $direccion,
            $telefono,
            $notas,
            $total,
            $metodo_pago
        ]);
        $pedido_id = $pdo->lastInsertId();
        
        // Mover items de carrito a item_pedido
        $stmt = $pdo->prepare("
            INSERT INTO item_pedido (
                id_pedido, 
                id_producto, 
                cantidad, 
                precio_unitario, 
                comentarios
            )
            SELECT ?, id_producto, cantidad, precio_unitario, comentarios
            FROM item_carrito
            WHERE id_carrito = ?
        ");
        $stmt->execute([$pedido_id, $carrito_id]);
        
        // Limpiar el carrito (marcar como finalizado)
        $pdo->prepare("UPDATE carrito SET estado = 'finalizado' WHERE id_carrito = ?")->execute([$carrito_id]);
        
        $pdo->commit();
        
        set_flash_message('success', 'Pedido realizado con éxito. Número de pedido: #' . $pedido_id);
        header('Location: ' . APP_URL . '/client/cart_checkout.php?id=' . $pedido_id);
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash_message('error', 'Error al realizar el pedido: ' . $e->getMessage());
        header('Location: ' . APP_URL . '/client/cart_view.php');
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Carrito</title>

   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="products">
    <h1 class="title">Carrito de Compras</h1>
    
    <div class="box-container">
        <?php if (empty($items)): ?>
            <p class="empty">Tu carrito está vacío. <a href="<?= APP_URL ?>/client/menu_all.php">Explora nuestro menú</a></p>
        <?php else: ?>
        <?php foreach ($items as $item): ?>
        <form method="POST" class="box">
            <input type="hidden" name="item_id" value="<?= $item['id_item'] ?>">
            <input type="hidden" name="action" value="update">
            <button type="submit" class="fas fa-times" name="remove_item" onclick="return confirm('¿Eliminar este producto del carrito?');"></button>
            <?php if ($item['imagen']): ?>
                <img src="data:image/jpeg;base64,<?= base64_encode($item['imagen']) ?>" alt="<?= htmlspecialchars($item['nombre']) ?>">
            <?php else: ?>
                <img src="<?= APP_URL ?>/assets/images/default-product.jpg" alt="Producto default">
            <?php endif; ?>
                
            <div class="name"><?= htmlspecialchars($item['nombre']) ?></div>
                
            <?php if ($item['comentarios']): ?>
                <p class="item-notes"><small><?= htmlspecialchars($item['comentarios']) ?></small></p>
            <?php endif; ?>
            
            <div class="flex">
                <div class="price"><span>S/.</span><?= $item['precio_unitario']; ?></div>
                <input type="number" name="qty" class="qty" min="1" max="99" value="<?= $item['cantidad'] ?>"  maxlength="2">
                <button type="submit" class="fas fa-edit" name="update_qty"></button>
            </div>

            <div class="sub-total">Subtotal: <span>S/<?= number_format($item['cantidad'] * $item['precio_unitario'], 2) ?></span></div>
        </form>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="cart-total">
        <p>Total: <span>S/<?= number_format($total, 2) ?></span></p>
        
        <?php if (!empty($items)): ?>
            <button id="open-order-modal" class="btn">Realizar Pedido</button>
        <?php endif; ?>
    </div>

    <div class="more-btn">
      <form action="" method="post">
         <button type="submit" class="delete-btn" name="delete_all" onclick="return confirm('¿Eliminar todo el carrito?');">Borrar todo</button>
      </form>
      <a href="<?= APP_URL ?>/client/menu_all.php" class="btn">Continuar Comprando</a>
   </div>

</section>

<!-- Modal para datos del pedido -->
<div id="order-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h2>Datos del Pedido</h2>
        <form method="POST" id="order-form">
            <input type="hidden" name="place_order" value="1">
            
            <div class="form-group">
                <label for="tipo_pedido">Tipo de Pedido:</label>
                <select name="tipo_pedido" id="tipo_pedido" required>
                    <option value="">Seleccione...</option>
                    <option value="domicilio">Delivery a domicilio</option>
                    <option value="recoger">Recoger en local</option>
                </select>
            </div>
            
            <div class="form-group" id="address-group" style="display: none;">
                <label for="direccion">Dirección de entrega:</label>
                <input type="text" name="direccion" id="direccion" placeholder="Ingrese su dirección completa">
            </div>
            
            <div class="form-group">
                <label for="telefono">Teléfono de contacto:</label>
                <input type="tel" name="telefono" id="telefono" required placeholder="Ej: 987654321">
            </div>
            
            <div class="form-group" id="payment-group">
                <label for="metodo_pago">Método de pago:</label>
                <select name="metodo_pago" id="metodo_pago">
                    <option value="efectivo">Efectivo al recibir</option>
                    <option value="yape">Yape</option>
                    <option value="plin">Plin</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="notas">Notas adicionales:</label>
                <textarea name="notas" id="notas" placeholder="Indicaciones especiales, alergias, etc."></textarea>
            </div>
            
            <button type="submit" class="btn">Confirmar Pedido</button>
        </form>
    </div>
</div>


<style>

    .box .fa-times {
        position: absolute;
        top: 1rem;
        right: 1rem;
        height: 4rem;
        width: 4rem;
        line-height: 4rem;
        font-size: 1.5rem;
        background: var(--red);
        color: #fff;
        border-radius: 50%;
        cursor: pointer;
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
        background-color: #fff;
        margin: 10% auto;
        padding: 2rem;
        border-radius: 0.5rem;
        width: 90%;
        max-width: 600px;
        position: relative;
    }
    
    .close-modal {
        position: absolute;
        top: 1rem;
        right: 1rem;
        font-size: 2rem;
        cursor: pointer;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: bold;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 0.8rem;
        border: 1px solid #ddd;
        border-radius: 0.3rem;
    }
    
    .form-group textarea {
        min-height: 100px;
    }

</style>

<script>
    // Mostrar/ocultar modal
    document.getElementById('open-order-modal').addEventListener('click', function() {
        document.getElementById('order-modal').style.display = 'block';
    });
    
    document.querySelector('.close-modal').addEventListener('click', function() {
        document.getElementById('order-modal').style.display = 'none';
    });
    
    // Mostrar campo de dirección solo para delivery
    document.getElementById('tipo_pedido').addEventListener('change', function() {
        const addressGroup = document.getElementById('address-group');
        const paymentGroup = document.getElementById('payment-group');
        
        if (this.value === 'domicilio') {
            addressGroup.style.display = 'block';
            paymentGroup.style.display = 'block';
        } else {
            addressGroup.style.display = 'none';
            paymentGroup.style.display = 'none';
        }
    });
    
    // Cerrar modal al hacer clic fuera
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('order-modal');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        // Manejar actualización de cantidad
        document.querySelectorAll('button[name="update_qty"]').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const form = this.closest('form');
                const formData = new FormData(form);
                
                // Mostrar loading
                const originalHTML = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                
                fetch(form.action, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) throw new Error('Error en el servidor');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Actualizar la vista sin recargar
                        const quantityInput = form.querySelector('input[name="quantity"]');
                        const subtotalElement = form.querySelector('.sub-total span');
                        
                        // Actualizar subtotal
                        if (subtotalElement) {
                            subtotalElement.textContent = `S/${data.newSubtotal}`;
                        }
                        
                        // Actualizar total general si existe
                        if (data.newTotal && document.getElementById('cart-total')) {
                            document.getElementById('cart-total').textContent = `S/${data.newTotal}`;
                        }
                        
                        // Mostrar mensaje de éxito
                        alert('Cantidad actualizada correctamente');
                    } else {
                        alert(data.message || 'Error al actualizar');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al conectar con el servidor');
                })
                .finally(() => {
                    this.innerHTML = originalHTML;
                });
            });
        });
    });
</script>


<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>