<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y rol
require_auth();
require_role([2, 3]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id_pedido'], $_POST['estado'])) {
    $_SESSION['error_message'] = "Solicitud inválida";
    redirect("/admin/pedidos/");  // Ruta corregida
}

$id_pedido = (int)$_POST['id_pedido'];
$nuevo_estado = $_POST['estado'];
$estados_permitidos = ['pendiente', 'en_preparacion', 'listo', 'entregado', 'por_pagar', 'anulado'];

if (!in_array($nuevo_estado, $estados_permitidos)) {
    $_SESSION['error_message'] = "Estado no válido";
    redirect("/admin/pedidos/");  // Ruta corregida
}

try {
    $db = get_db_connection();
    
    $stmt = $db->prepare("SELECT id_pedido FROM pedido WHERE id_pedido = ?");
    $stmt->execute([$id_pedido]);
    
    if ($stmt->rowCount() === 0) {
        $_SESSION['error_message'] = "El pedido no existe";
        redirect("/admin/pedidos/");  // Ruta corregida
    }
    
    $stmt = $db->prepare("UPDATE pedido SET estado = ? WHERE id_pedido = ?");
    $stmt->execute([$nuevo_estado, $id_pedido]);
    
    $_SESSION['success_message'] = "Estado actualizado a: " . ucfirst(str_replace('_', ' ', $nuevo_estado));
    
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Error en base de datos: " . $e->getMessage();
}

redirect('/admin/pedidos/pedidos.php');