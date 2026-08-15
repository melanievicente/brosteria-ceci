<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y permisos
require_auth();
require_role(['3']); // Solo administradores

// Verificar que se haya proporcionado un ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash_message('error', 'ID de producto no válido');
    redirect('/admin/productos');
}

$id_producto = (int)$_GET['id'];

// Obtener el producto a editar
try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM producto WHERE id_producto = ?");
    $stmt->execute([$id_producto]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$producto) {
        set_flash_message('error', 'Producto no encontrado');
        redirect('/admin/productos');
    }
} catch (PDOException $e) {
    set_flash_message('error', 'Error al cargar el producto: ' . $e->getMessage());
    redirect('/admin/productos');
}

// Obtener categorías para el select
try {
    $stmt = $pdo->query("SELECT id_categoria, nombre FROM categoria WHERE estado = 'activa' ORDER BY nombre");
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    set_flash_message('error', 'Error al cargar categorías: ' . $e->getMessage());
    $categorias = [];
}

// Procesar el formulario de actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        set_flash_message('error', 'Token de seguridad inválido');
        redirect("/admin/productos/editar.php?id=$id_producto");
    }

    // Validar datos del formulario
    $errores = [];
    $datos = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'precio' => (float)($_POST['precio'] ?? 0),
        'stock' => (int)($_POST['stock'] ?? 0),
        'id_categoria' => (int)($_POST['id_categoria'] ?? 0),
        'estado' => trim($_POST['estado'] ?? 'disponible'),
    ];

    // Validaciones básicas
    if (empty($datos['nombre'])) {
        $errores['nombre'] = 'El nombre del producto es requerido';
    }

    if ($datos['precio'] <= 0) {
        $errores['precio'] = 'El precio debe ser un número positivo';
    }

    if ($datos['stock'] < 0) {
        $errores['stock'] = 'El stock debe ser un número positivo';
    }

    if (!in_array($datos['estado'], ['disponible', 'no disponible'])) {
        $errores['estado'] = 'Estado no válido';
    }

    if ($datos['id_categoria'] <= 0) {
        $errores['id_categoria'] = 'Debe seleccionar una categoría válida';
    }

    // Procesar imagen
    $imagen_binaria = null;
    $mantener_imagen = isset($_POST['mantener_imagen']) && $_POST['mantener_imagen'] === '1';
    
    if (!$mantener_imagen) {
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
    }

    // Si hay errores, redirigir con los datos
    if (!empty($errores)) {
        $_SESSION['form_errors'] = $errores;
        $_SESSION['form_data'] = $datos;
        redirect("/admin/productos/editar.php?id=$id_producto");
    }

    try {
        // Actualizar producto
        $sql = "UPDATE producto SET 
                nombre = :nombre,
                descripcion = :descripcion,
                precio = :precio,
                stock = :stock,
                id_categoria = :id_categoria,
                estado = :estado";
        
        // Agregar imagen a la consulta si se está actualizando
        if (!$mantener_imagen) {
            $sql .= ", imagen = :imagen";
        }
        
        $sql .= " WHERE id_producto = :id_producto";
        
        $stmt = $pdo->prepare($sql);
        
        $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
        $stmt->bindParam(':descripcion', $datos['descripcion'], PDO::PARAM_STR);
        $stmt->bindParam(':precio', $datos['precio']);
        $stmt->bindParam(':stock', $datos['stock'], PDO::PARAM_INT);
        $stmt->bindParam(':id_categoria', $datos['id_categoria'], PDO::PARAM_INT);
        $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);
        $stmt->bindParam(':id_producto', $id_producto, PDO::PARAM_INT);
        
        if (!$mantener_imagen) {
            if ($imagen_binaria) {
                $stmt->bindParam(':imagen', $imagen_binaria, PDO::PARAM_LOB);
            } else {
                $null = null;
                $stmt->bindParam(':imagen', $null, PDO::PARAM_NULL);
            }
        }
        
        $stmt->execute();
        
        set_flash_message('success', 'Producto actualizado correctamente');
        registrar_log($_SESSION['user_id'], 'actualizar_producto', "Producto ID $id_producto actualizado");
        
        redirect('/admin/productos');
    } catch (PDOException $e) {
        error_log("Error al actualizar producto: " . $e->getMessage());
        set_flash_message('error', 'Error al actualizar el producto: ' . $e->getMessage());
        
        $_SESSION['form_data'] = $datos;
        redirect("/admin/productos/editar.php?id=$id_producto");
    }
}

// Generar token CSRF para el formulario
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - Brostería Ceci</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
</head>

<body>
<?php include __DIR__ . '/../header.php' ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h2 class="h4 mb-0">Editar Producto</h2>
                </div>
                <div class="card-body">
                    <form action="<?= APP_URL ?>/admin/productos/editar.php?id=<?= $id_producto ?>" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre del Producto *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required
                                   value="<?= htmlspecialchars($producto['nombre']) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"><?= htmlspecialchars($producto['descripcion']) ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="precio" class="form-label">Precio *</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="precio" name="precio" 
                                           step="0.01" min="0" required
                                           value="<?= htmlspecialchars($producto['precio']) ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="stock" class="form-label">Stock Disponible *</label>
                                <input type="number" class="form-control" id="stock" name="stock" 
                                       min="0" required
                                       value="<?= htmlspecialchars($producto['stock']) ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="id_categoria" class="form-label">Categoría *</label>
                                <select class="form-select" id="id_categoria" name="id_categoria" required>
                                    <option value="">-- Seleccione una categoría --</option>
                                    <?php foreach ($categorias as $categoria): ?>
                                        <option value="<?= $categoria['id_categoria'] ?>" 
                                            <?= $producto['id_categoria'] == $categoria['id_categoria'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($categoria['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">Estado *</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="disponible" <?= $producto['estado'] == 'disponible' ? 'selected' : '' ?>>Disponible</option>
                                    <option value="no disponible" <?= $producto['estado'] == 'no disponible' ? 'selected' : '' ?>>No disponible</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Imagen Actual</label>
                            <?php if (!empty($producto['imagen'])): ?>
                                <div class="mb-2">
                                    <img src="data:image/jpeg;base64,<?= base64_encode($producto['imagen']) ?>" 
                                         alt="<?= htmlspecialchars($producto['nombre']) ?>" 
                                         class="img-thumbnail" style="max-width: 200px;">
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="mantener_imagen" id="mantener_imagen" value="1" checked>
                                    <label class="form-check-label" for="mantener_imagen">
                                        Mantener imagen actual
                                    </label>
                                </div>
                            <?php endif; ?>
                            
                            <label for="imagen" class="form-label">Nueva Imagen del Producto</label>
                            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                            <div class="form-text">Formatos aceptados: JPG, PNG, GIF. Tamaño máximo: 2MB</div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="<?= APP_URL ?>/admin/productos" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Actualizar Producto</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Deshabilitar el campo de imagen si se decide mantener la imagen actual
    document.getElementById('mantener_imagen')?.addEventListener('change', function() {
        document.getElementById('imagen').disabled = this.checked;
    });
</script>

</body>
</html>