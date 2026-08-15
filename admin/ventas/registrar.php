<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y rol de administrador/cajero
require_auth();
require_role([1, 3]); // Rol de cajero (1) o administrador (3)

// Obtener pedidos que pueden ser registrados como ventas (por_pagar)
$select_pedidos = get_db_connection()->prepare("
    SELECT p.id_pedido, p.fecha_pedido, p.tipo_pedido, p.total, p.metodo_pago, p.estado,
           c.nombre as nombre_cliente, u.nombre as nombre_usuario
    FROM pedido p
    LEFT JOIN cliente c ON p.id_cliente = c.id_cliente
    LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
    WHERE p.estado = 'por_pagar'
    AND NOT EXISTS (SELECT 1 FROM venta v WHERE v.id_pedido = p.id_pedido)
    ORDER BY p.fecha_pedido DESC
");
$select_pedidos->execute();

// Procesar el formulario de registro de venta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_venta'])) {
    $id_pedido = intval($_POST['id_pedido']); // Validación como entero
    $razon_social = trim($_POST['razon_social']);
    $descuento = floatval($_POST['descuento']);
    $metodo_pago = in_array($_POST['metodo_pago'], ['efectivo', 'yape', 'plin', 'no_aplica']) ? $_POST['metodo_pago'] : 'no_aplica';
    $estado_final = in_array($_POST['estado_final'], ['entregado', 'cancelado', 'no_reclamado']) ? $_POST['estado_final'] : 'entregado';
    $motivo_anulacion = ($estado_final === 'cancelado') ? trim($_POST['motivo_anulacion']) : null;
    
    try {
        // Obtener datos del pedido
        $stmt_pedido = get_db_connection()->prepare("
            SELECT total, tipo_pedido, fecha_pedido, id_usuario
            FROM pedido 
            WHERE id_pedido = ?
        ");
        $stmt_pedido->execute([$id_pedido]);
        $pedido = $stmt_pedido->fetch();
        
        if (!$pedido) {
            throw new Exception("Pedido no encontrado");
        }
        
        // Validar que el descuento no sea mayor que el total
        if ($descuento > $pedido['total']) {
            throw new Exception("El descuento no puede ser mayor al total del pedido");
        }
        
        // Calcular valores (IGV 18%)
        $subtotal = $pedido['total'];
        $base_imponible = $subtotal / 1.18;
        $igv = $subtotal - $base_imponible;
        $total_final = $subtotal - $descuento;
        
        // Obtener nombre del usuario que hizo el pedido original
        $stmt_usuario = get_db_connection()->prepare("SELECT nombre FROM usuario WHERE id_usuario = ?");
        $stmt_usuario->execute([$pedido['id_usuario']]);
        $usuario_pedido = $stmt_usuario->fetchColumn();
        
        // Insertar la venta
        $stmt_venta = get_db_connection()->prepare("
            INSERT INTO venta (
                id_pedido, razon_social, nombre_usuario, fecha_pedido, fecha_cierre, tipo_pedido,
                subtotal, descuento, impuestos, total, metodo_pago,
                motivo_anulacion, origen, estado_final
            ) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt_venta->execute([
            $id_pedido,
            $razon_social,
            $usuario_pedido, // Usuario que hizo el pedido original
            $pedido['fecha_pedido'],
            $pedido['tipo_pedido'],
            $subtotal,
            $descuento,
            $igv,
            $total_final,
            $metodo_pago,
            $motivo_anulacion,
            'mesero',
            $estado_final
        ]);
        
        // Actualizar estado del pedido según el estado final
        $nuevo_estado = ($estado_final === 'cancelado') ? 'cancelado' : 'completado';
        get_db_connection()->prepare("UPDATE pedido SET estado = ? WHERE id_pedido = ?")
            ->execute([$nuevo_estado, $id_pedido]);
        
        $_SESSION['success_message'] = "Venta registrada correctamente";
        header("Location: registrar.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error al registrar la venta: " . $e->getMessage();
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Ventas - Brostería Ceci</title>
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        .payment-methods {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin: 1rem 0;
        }
        .payment-method {
            display: flex;
            align-items: center;
        }
        .payment-method input {
            margin-right: 0.5rem;
        }
        .status-options {
            margin: 1rem 0;
        }
.placed-orders .box-container .box {
    border: var(--border);
    padding: 1.5rem;
    background-color: var(--white);
}       
.placed-orders .box-container .box p {
    margin-bottom: 1rem;
    line-height: 1;
    font-size: 1.8rem;
    color: var(--black);
}

.placed-orders .box-container .box p span {
    color: var(--light-color);
}

.placed-orders .box-container .box .inputBox {
    margin: 1.5rem 0;
}

.placed-orders .box-container .box .inputBox label {
    display: block;
    font-size: 1.8rem;
    color: var(--black);
    margin-bottom: 0.5rem;
}

.placed-orders .box-container .box .inputBox input,
.placed-orders .box-container .box .inputBox textarea,
.placed-orders .box-container .box .inputBox select {
    width: 100%;
    border: var(--border);
    padding: 1.2rem 1.4rem;
    font-size: 1.5rem;
    color: var(--black);
    background-color: var(--white);
}
.payment-methods {
    margin: 2rem 0;
}

.payment-methods label {
    display: block;
    font-size: 1.8rem;
    color: var(--black);
    margin-bottom: 1rem;
}

.payment-method {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
}

.payment-method input {
    margin-right: 1rem;
}

.payment-method label {
    margin: 0;
    font-size: 1.6rem;
    color: var(--black);
}

.status-options {
    margin: 2rem 0;
}

.status-options label {
    display: block;
    font-size: 1.8rem;
    color: var(--black);
    margin-bottom: 1rem;
}

.status-option {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
}

.status-option input {
    margin-right: 1rem;
}

.status-option label {
    margin: 0;
    font-size: 1.6rem;
    color: var(--black);
}



</style>
    <script>
        function calcularTotales() {
            const subtotal = parseFloat(document.getElementById('subtotal').value) || 0;
            const descuento = parseFloat(document.getElementById('descuento').value) || 0;
            
            // Calcular IGV (18%)
            const baseImponible = subtotal / 1.18;
            const igv = subtotal - baseImponible;
            
            // Calcular total final
            const total = subtotal - descuento;
            
            // Mostrar resultados
            document.getElementById('base_imponible').textContent = baseImponible.toFixed(2);
            document.getElementById('igv').textContent = igv.toFixed(2);
            document.getElementById('total_final').textContent = total.toFixed(2);
        }

        function toggleAnulacion() {
            const motivoDiv = document.getElementById('motivo-anulacion');
            if (document.querySelector('input[name="estado_final"]:checked').value === 'no_entregado') {
                motivoDiv.style.display = 'block';
            } else {
                motivoDiv.style.display = 'none';
            }
        }
    </script>
</head>
<body>
<?php include __DIR__ . '/../header.php' ?>

<section class="placed-orders">
    <h1 class="heading">Registrar Ventas (Pedidos por Pagar)</h1>
    
    <?php if ($select_pedidos->rowCount() > 0): ?>
        <div class="box-container">
            <?php while($pedido = $select_pedidos->fetch(PDO::FETCH_ASSOC)): ?>
            <div class="box">
                <form action="" method="POST" onsubmit="calcularTotales()">
                    <input type="hidden" name="id_pedido" value="<?= e($pedido['id_pedido']) ?>">
                    <input type="hidden" id="subtotal" value="<?= e($pedido['total']) ?>">
                    
                    <p>ID Pedido: <span><?= e($pedido['id_pedido']) ?></span></p>
                    <p>Fecha: <span><?= e(date('d/m/Y H:i', strtotime($pedido['fecha_pedido']))) ?></span></p>
                    <p>Cliente: <span><?= e($pedido['nombre_cliente'] ?? 'Cliente no registrado') ?></span></p>
                    <p>Tipo: <span><?= e(ucfirst($pedido['tipo_pedido'])) ?></span></p>
                    <p>Subtotal: <span>S/ <?= e(number_format($pedido['total'], 2)) ?></span></p>
                    
                    <div class="inputBox">
                        <label>Razón Social (opcional):</label>
                        <input type="text" name="razon_social" placeholder="Para facturación" class="box">
                    </div>
                    
                    <div class="inputBox">
                        <label>Descuento (S/):</label>
                        <input type="number" id="descuento" name="descuento" min="0" step="0.01" value="0.00" class="box" onchange="calcularTotales()">
                    </div>
                    
                    <div class="totales">
                        <p>Base Imponible: <span id="base_imponible"><?= e(number_format($pedido['total'] / 1.18, 2)) ?></span></p>
                        <p>IGV (18%): <span id="igv"><?= e(number_format($pedido['total'] - ($pedido['total'] / 1.18), 2)) ?></span></p>
                        <p>Total a Pagar: <span id="total_final"><?= e(number_format($pedido['total'], 2)) ?></span></p>
                    </div>

                        <!-- Cambiar los métodos de pago para coincidir con la base de datos -->
                    <div class="payment-methods">
                        <label>Método de Pago:</label>
                        <div class="payment-method">
                            <input type="radio" id="efectivo_<?= e($pedido['id_pedido']) ?>" name="metodo_pago" value="efectivo" checked>
                            <label for="efectivo_<?= e($pedido['id_pedido']) ?>">Efectivo</label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="yape_<?= e($pedido['id_pedido']) ?>" name="metodo_pago" value="yape">
                            <label for="yape_<?= e($pedido['id_pedido']) ?>">Yape</label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="plin_<?= e($pedido['id_pedido']) ?>" name="metodo_pago" value="plin">
                            <label for="plin_<?= e($pedido['id_pedido']) ?>">Plin</label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="no_aplica_<?= e($pedido['id_pedido']) ?>" name="metodo_pago" value="no_aplica">
                            <label for="no_aplica_<?= e($pedido['id_pedido']) ?>">No Aplica</label>
                        </div>
                    </div>

                    <!-- Cambiar los estados finales para coincidir con la base de datos -->
                    <div class="status-options">
                        <label>Estado Final:</label>
                        <div class="payment-method">
                            <input type="radio" id="entregado_<?= e($pedido['id_pedido']) ?>" name="estado_final" value="entregado" checked onchange="toggleAnulacion()">
                            <label for="entregado_<?= e($pedido['id_pedido']) ?>">Entregado</label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="cancelado_<?= e($pedido['id_pedido']) ?>" name="estado_final" value="cancelado" onchange="toggleAnulacion()">
                            <label for="cancelado_<?= e($pedido['id_pedido']) ?>">Cancelado</label>
                        </div>
                        <div class="payment-method">
                            <input type="radio" id="no_reclamado_<?= e($pedido['id_pedido']) ?>" name="estado_final" value="no_reclamado" onchange="toggleAnulacion()">
                            <label for="no_reclamado_<?= e($pedido['id_pedido']) ?>">No Reclamado</label>
                        </div>
                    </div>
                    
                    <div id="motivo-anulacion" style="display: none;">
                        <div class="inputBox">
                            <label>Motivo:</label>
                            <textarea name="motivo_anulacion" placeholder="Razón de la anulación" class="box"></textarea>
                        </div>
                    </div>
                    
                    <input type="submit" value="Registrar Venta" class="btn" name="registrar_venta">
                </form>
            </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p class="empty">No hay pedidos pendientes de pago</p>
    <?php endif; ?>
</section>

<script>
    // Calcular al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        calcularTotales();
        toggleAnulacion();
    });
</script>
<script src="../../assets/js/admin_script.js"></script>
</body>
</html>