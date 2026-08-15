<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar autenticación y rol de administrador
require_auth();
require_role([3]); // Solo rol de administrador (ID 3 según tu código)

// Obtener información del usuario actual
$current_user = get_current_admin();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Brostería Ceci</title>
    
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
</head>

<body>
<?php include __DIR__ . '/header.php' ?>

<section class="dashboard">
    <h1 class="heading">dashboard</h1>

    <div class="box-container">

        <div class="box">
            <h3>welcome!</h3>
            <p><?= e($current_user['nombre'] ?? 'Administrador') ?></p>
            <a href="<?= APP_URL ?>/admin/perfil/" class="btn">update profile</a>
        </div>

        <!-- Widgets basados en permisos -->
        <?php if (tiene_permiso('ver_estadisticas')): ?>
        <div class="box">
            <h3><span>$</span>12,345<span>/-</span></h3>
            <p>total pendings</p>
            <a href="#" class="btn">see orders</a>
        </div>

        <div class="box">
            <h3><span>$</span>34,567<span>/-</span></h3>
            <p>total completes</p>
            <a href="#" class="btn">see orders</a>
        </div>

        <div class="box">
            <h3>1,234</h3>
            <p>total orders</p>
            <a href="#" class="btn">see orders</a>
        </div>

        <div class="box">
            <h3>152</h3>
            <p>products added</p>
            <a href="<?= APP_URL ?>/admin/productos/" class="btn">see products</a>
        </div>

        <div class="box">
            <h3>45</h3>
            <p>users accounts</p>
            <a href="<?= APP_URL ?>/admin/usuarios/" class="btn">see users</a>
        </div>

        <div class="box">
            <h3>3</h3>
            <p>admins</p>
            <a href="<?= APP_URL ?>/admin/usuarios/?rol=3" class="btn">see admins</a>
        </div>

        <div class="box">
            <h3>24</h3>
            <p>new messages</p>
            <a href="#" class="btn">see messages</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<div class="quick-actions">
    <?php if (tiene_algun_permiso(['crear_usuario', 'crear_producto', 'generar_reporte'])): ?>
    <div class="action-buttons">
        <?php if (tiene_permiso('crear_usuario')): ?>
        <a href="<?= APP_URL ?>/admin/usuarios/nuevo" class="btn">
            <i class="fas fa-user-plus"></i> Nuevo Usuario
        </a>
        <?php endif; ?>
        
        <?php if (tiene_permiso('crear_producto')): ?>
        <a href="<?= APP_URL ?>/admin/productos/nuevo" class="btn">
            <i class="fas fa-plus-circle"></i> Nuevo Producto
        </a>
        <?php endif; ?>
        
        <?php if (tiene_permiso('generar_reporte')): ?>
        <a href="<?= APP_URL ?>/admin/reportes/generar" class="btn">
            <i class="fas fa-file-export"></i> Generar Reporte
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php';?>

</body>