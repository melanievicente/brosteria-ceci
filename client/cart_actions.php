<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar que la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/client/cart_view.php');
}

// Obtener conexión a la base de datos
$pdo = get_db_connection();

// Verificar si el usuario está logueado
if (!isset($_SESSION['client_id'])) {
    set_flash_message('error', 'Debes iniciar sesión para realizar esta acción');
    redirect(APP_URL . '/client/auth_login.php');
}

$client_id = $_SESSION['client_id'];
$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            // Añadir producto al carrito
            $product_id = (int)($_POST['pid'] ?? 0);
            $quantity = (int)($_POST['qty'] ?? 1);
            $name = $_POST['name'] ?? '';
            $price = (float)($_POST['price'] ?? 0);

            // Validar datos
            if ($product_id <= 0 || $quantity <= 0 || $price <= 0) {
                throw new Exception('Datos del producto inválidos');
            }

            // Verificar stock disponible
            $stmt = $pdo->prepare("SELECT stock FROM producto WHERE id_producto = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if (!$product || $product['stock'] < $quantity) {
                throw new Exception('No hay suficiente stock disponible');
            }

            // Obtener o crear carrito activo del cliente
            $stmt = $pdo->prepare("SELECT id_carrito FROM carrito WHERE id_cliente = ? AND estado = 'activo'");
            $stmt->execute([$client_id]);
            $carrito = $stmt->fetch();

            if (!$carrito) {
                // Crear nuevo carrito si no existe uno activo
                $stmt = $pdo->prepare("INSERT INTO carrito (id_cliente, estado) VALUES (?, 'activo')");
                $stmt->execute([$client_id]);
                $carrito_id = $pdo->lastInsertId();
            } else {
                $carrito_id = $carrito['id_carrito'];
            }

            // Verificar si el producto ya está en el carrito
            $stmt = $pdo->prepare("SELECT * FROM item_carrito WHERE id_carrito = ? AND id_producto = ?");
            $stmt->execute([$carrito_id, $product_id]);
            $existing_item = $stmt->fetch();

            if ($existing_item) {
                // Actualizar cantidad si ya existe
                $new_quantity = $existing_item['cantidad'] + $quantity;
                $stmt = $pdo->prepare("UPDATE item_carrito SET cantidad = ? WHERE id_item = ?");
                $stmt->execute([$new_quantity, $existing_item['id_item']]);
            } else {
                // Insertar nuevo item
                $stmt = $pdo->prepare("INSERT INTO item_carrito (id_carrito, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
                $stmt->execute([$carrito_id, $product_id, $quantity, $price]);
            }

            set_flash_message('success', 'Producto añadido al carrito');
            break;

        case 'update':
        // Actualizar cantidad de un producto en el carrito
        $item_id = (int)($_POST['item_id'] ?? 0);
        $quantity = (int)($_POST['qty'] ?? 1);

        if ($item_id <= 0 || $quantity <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Datos inválidos para actualización']);
            exit;
        }

        // Verificar que el item pertenece al cliente
        $stmt = $pdo->prepare("SELECT i.id_producto, i.cantidad 
                            FROM item_carrito i
                            JOIN carrito c ON i.id_carrito = c.id_carrito
                            WHERE i.id_item = ? AND c.id_cliente = ?");
        $stmt->execute([$item_id, $client_id]);
        $item = $stmt->fetch();
        
        if (!$item) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Item no encontrado en tu carrito']);
            exit;
        }

        // Verificar stock disponible
        $stmt = $pdo->prepare("SELECT stock FROM producto WHERE id_producto = ?");
        $stmt->execute([$item['id_producto']]);
        $product = $stmt->fetch();

        if ($product['stock'] < $quantity) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'No hay suficiente stock disponible']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE item_carrito SET cantidad = ? WHERE id_item = ?");
        $stmt->execute([$quantity, $item_id]);

        // Respuesta JSON para AJAX
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Cantidad actualizada',
                'newSubtotal' => number_format($quantity * $item['precio_unitario'], 2),
                'newTotal' => calculateCartTotal($pdo, $client_id) // Necesitarías implementar esta función
            ]);
            exit;
        }
        
        set_flash_message('success', 'Cantidad actualizada');
        break;

        case 'remove':
            // Eliminar producto del carrito
            $item_id = (int)($_POST['item_id'] ?? 0);

            if ($item_id <= 0) {
                throw new Exception('ID de item inválido');
            }

            // Verificar que el item pertenece al cliente
            $stmt = $pdo->prepare("DELETE i FROM item_carrito i
                                  JOIN carrito c ON i.id_carrito = c.id_carrito
                                  WHERE i.id_item = ? AND c.id_cliente = ?");
            $stmt->execute([$item_id, $client_id]);

            if ($stmt->rowCount() === 0) {
                throw new Exception('No se pudo eliminar el item del carrito');
            }

            set_flash_message('success', 'Producto eliminado del carrito');
            break;

        case 'clear':
            // Vaciar todo el carrito (eliminar todos los items del carrito activo)
            $stmt = $pdo->prepare("DELETE i FROM item_carrito i
                                  JOIN carrito c ON i.id_carrito = c.id_carrito
                                  WHERE c.id_cliente = ? AND c.estado = 'activo'");
            $stmt->execute([$client_id]);

            set_flash_message('success', 'Carrito vaciado');
            break;

        default:
            throw new Exception('Acción no válida');
    }

} catch (Exception $e) {
    error_log("Error en cart_actions: " . $e->getMessage());
    set_flash_message('error', $e->getMessage());
}

// Redirección segura sin duplicación de URL
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$base_path = parse_url(APP_URL, PHP_URL_PATH);
$redirect_path = str_replace(APP_URL, '', $referer);
$redirect_path = preg_replace("|^$base_path|", '', $redirect_path);

if (empty($redirect_path)) {
    $redirect_path = '/client/cart_view.php';
}

$redirect_url = rtrim(APP_URL, '/') . '/' . ltrim($redirect_path, '/');
header("Location: $redirect_url");
exit();