<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y permisos
require_auth();
require_role(['3']); // Solo administradores

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash_message('error', 'Método no permitido');
    redirect('/admin/categorias');
}

// Verificar token CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    set_flash_message('error', 'Token de seguridad inválido');
    redirect('/admin/categorias');
}

// Validar datos del formulario
$errores = [];
$datos = [
    'nombre' => trim($_POST['nombre'] ?? ''),
    'descripcion' => trim($_POST['descripcion'] ?? ''),
    'estado' => trim($_POST['estado'] ?? 'activa'),
];

// Validaciones básicas
if (empty($datos['nombre'])) {
    $errores['nombre'] = 'El nombre de la categoria es requerida';
}

if (!in_array($datos['estado'], ['activa', 'inactiva'])) {
    $errores['estado'] = 'Estado no válido';
}

// Procesar imagen
$imagen_binaria = null;
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
    // Validar tipo y tamaño de imagen
    $tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif'];
    $tamanio_maximo = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($_FILES['imagen']['type'], $tipos_permitidos)) {
        $errores['imagen'] = 'Formato de imagen no permitido. Use JPG, PNG o GIF.';
    } elseif ($_FILES['imagen']['size'] > $tamanio_maximo) {
        $errores['imagen'] = 'La imagen es demasiado grande. Máximo 2MB.';
    } else {
        // Leer el contenido del archivo
        $imagen_binaria = file_get_contents($_FILES['imagen']['tmp_name']);
        if ($imagen_binaria === false) {
            $errores['imagen'] = 'Error al leer la imagen. Intente nuevamente.';
        }
    }
}

// Si hay errores, redirigir con los datos
if (!empty($errores)) {
    $_SESSION['form_errors'] = $errores;
    $_SESSION['form_data'] = $datos;
    redirect('/admin/categorias/nuevo.php');
}

try {
    $pdo = get_db_connection();
    
    $stmt = $pdo->prepare("
        INSERT INTO categoria (
            nombre, 
            descripcion, 
            estado, 
            imagen
        ) VALUES (
            :nombre, 
            :descripcion, 
            :estado, 
            :imagen
        )
    ");
    
    $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
    $stmt->bindParam(':descripcion', $datos['descripcion'], PDO::PARAM_STR);
    $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);
    
    // Manejar la imagen (puede ser NULL)
    if ($imagen_binaria) {
        $stmt->bindParam(':imagen', $imagen_binaria, PDO::PARAM_LOB);
    } else {
        $null = null;
        $stmt->bindParam(':imagen', $null, PDO::PARAM_NULL);
    }
    
    $stmt->execute();
    
    $id_categoria = $pdo->lastInsertId();
    
    set_flash_message('success', 'Categoria creada correctamente');
    registrar_log($_SESSION['user_id'], 'crear_categoria', "Nueva categoria ID $id_categoria creado");
    
} catch (PDOException $e) {
    error_log("Error al guardar categoria: " . $e->getMessage());
    set_flash_message('error', 'Error al guardar la categoria: ' . $e->getMessage());
    
    $_SESSION['form_data'] = $datos;
    redirect('/admin/categorias/nuevo.php');
}

redirect('/admin/categorias');
?>