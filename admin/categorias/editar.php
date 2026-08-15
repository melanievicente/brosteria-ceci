<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verificar autenticación y permisos
require_auth();
require_role(['3']); // Solo administradores

// Verificar que se haya proporcionado un ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    set_flash_message('error', 'ID de categoria no válido');
    redirect('/admin/categorias');
}

$id_categoria = (int)$_GET['id'];

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM categoria WHERE id_categoria = ?");
    $stmt->execute([$id_categoria]);
    $categoria = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$categoria) {
        set_flash_message('error', 'Categoria no encontrado');
        redirect('/admin/categorias');
    }
} catch (PDOException $e) {
    set_flash_message('error', 'Error al cargar el categoria: ' . $e->getMessage());
    redirect('/admin/categorias');
}

// Procesar el formulario de actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        set_flash_message('error', 'Token de seguridad inválido');
        redirect("/admin/categorias/editar.php?id=$id_categoria");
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
        redirect("/admin/categorias/editar.php?id=$id_categoria");
    }

    try {

        $sql = "UPDATE categoria SET 
                nombre = :nombre,
                descripcion = :descripcion,
                estado = :estado";
        
        // Agregar imagen a la consulta si se está actualizando
        if (!$mantener_imagen) {
            $sql .= ", imagen = :imagen";
        }
        
        $sql .= " WHERE id_categoria = :id_categoria";
        
        $stmt = $pdo->prepare($sql);
        
        $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
        $stmt->bindParam(':descripcion', $datos['descripcion'], PDO::PARAM_STR);
        $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);
        $stmt->bindParam(':id_categoria', $id_categoria, PDO::PARAM_INT);
        
        if (!$mantener_imagen) {
            if ($imagen_binaria) {
                $stmt->bindParam(':imagen', $imagen_binaria, PDO::PARAM_LOB);
            } else {
                $null = null;
                $stmt->bindParam(':imagen', $null, PDO::PARAM_NULL);
            }
        }
        
        $stmt->execute();
        
        set_flash_message('success', 'Categoria actualizada correctamente');
        registrar_log($_SESSION['user_id'], 'actualizar_categoria', "Categoria ID $id_categoria actualizado");
        
        redirect('/admin/categorias');
    } catch (PDOException $e) {
        error_log("Error al actualizar categoria: " . $e->getMessage());
        set_flash_message('error', 'Error al actualizar el categoria: ' . $e->getMessage());
        
        $_SESSION['form_data'] = $datos;
        redirect("/admin/categorias/editar.php?id=$id_categoria");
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
    <title>Editar Categoria - Brostería Ceci</title>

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
                    <h2 class="h4 mb-0">Editar Categoria</h2>
                </div>
                <div class="card-body">
                    <form action="<?= APP_URL ?>/admin/categorias/editar.php?id=<?= $id_categoria ?>" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre de la Categoria *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required
                                   value="<?= htmlspecialchars($categoria['nombre']) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"><?= htmlspecialchars($categoria['descripcion']) ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                                <label for="estado" class="form-label">Estado *</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="activa" <?= $categoria['estado'] == 'activa' ? 'selected' : '' ?>>Activa</option>
                                    <option value="inactiva" <?= $categoria['estado'] == 'inactiva' ? 'selected' : '' ?>>Inactiva</option>
                                </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Imagen Actual</label>
                            <?php if (!empty($categoria['imagen'])): ?>
                                <div class="mb-2">
                                    <img src="data:image/jpeg;base64,<?= base64_encode($categoria['imagen']) ?>" 
                                         alt="<?= htmlspecialchars($categoria['nombre']) ?>" 
                                         class="img-thumbnail" style="max-width: 200px;">
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="mantener_imagen" id="mantener_imagen" value="1" checked>
                                    <label class="form-check-label" for="mantener_imagen">
                                        Mantener imagen actual
                                    </label>
                                </div>
                            <?php endif; ?>
                            
                            <label for="imagen" class="form-label">Nueva Imagen de la Categoria</label>
                            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                            <div class="form-text">Formatos aceptados: JPG, PNG, GIF. Tamaño máximo: 2MB</div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="<?= APP_URL ?>/admin/categorias" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Actualizar Categoria</button>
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