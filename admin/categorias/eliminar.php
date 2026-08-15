<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y permisos
require_auth();
require_role(['3']); // Solo administradores

// Verificar que se haya proporcionado un ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash_message('error', 'ID de categoria no válido');
    redirect('/admin/categorias');
}

$id_categoria = (int)$_GET['id'];

try {
    $pdo = get_db_connection();
    
    // Verificar si la categoría existe
    $stmt = $pdo->prepare("SELECT id_categoria FROM categoria WHERE id_categoria = ?");
    $stmt->execute([$id_categoria]);
    $categoria = $stmt->fetch();

    if (!$categoria) {
        set_flash_message('error', 'La categoria no existe');
        redirect('/admin/categorias');
    }

    // Eliminar físicamente la categoría
    $stmt = $pdo->prepare("DELETE FROM categoria WHERE id_categoria = ?");
    $stmt->execute([$id_categoria]);

    set_flash_message('success', 'Categoria eliminada permanentemente');
    registrar_log($_SESSION['user_id'], 'eliminar_categoria', "Categoria ID $id_categoria eliminada permanentemente");

} catch (PDOException $e) {
    error_log("Error al eliminar categoria: " . $e->getMessage());
    set_flash_message('error', 'Error al eliminar la categoria: ' . $e->getMessage());
}

redirect('/admin/categorias');
?>