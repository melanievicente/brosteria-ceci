<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y permisos
require_auth();
require_role(['3']); // Solo administradores

// Verificar que se haya proporcionado un ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash_message('error', 'ID de producto no válido');
    redirect('/admin/productos');
}

$id_producto = (int)$_GET['id'];

// Verificar si el producto existe antes de eliminar
try {
    $pdo = get_db_connection();
    
    // Primero verificamos que el producto exista
    $stmt = $pdo->prepare("SELECT id_producto FROM producto WHERE id_producto = ?");
    $stmt->execute([$id_producto]);
    $producto = $stmt->fetch();

    if (!$producto) {
        set_flash_message('error', 'El producto no existe o ya fue eliminado');
        redirect('/admin/productos');
    }

    // Alternativa para eliminación física (descomenta si prefieres):
    $stmt = $pdo->prepare("DELETE FROM producto WHERE id_producto = ?");
    $stmt->execute([$id_producto]);

    set_flash_message('success', 'Producto eliminado correctamente');
    registrar_log($_SESSION['user_id'], 'eliminar_producto', "Producto ID $id_producto eliminado");

} catch (PDOException $e) {
    error_log("Error al eliminar producto: " . $e->getMessage());
    set_flash_message('error', 'Error al eliminar el producto: ' . $e->getMessage());
}

redirect('/admin/productos');
?>