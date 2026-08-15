<?php
// /includes/header.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// Inicializar variables
$total_cart_items = 0;
$fetch_profile = null;

if (is_client_logged_in()) {
    try {
        $pdo = get_db_connection();
        
        // Obtener el ID del carrito activo del cliente
        $get_cart_id = $pdo->prepare("SELECT id_carrito FROM `carrito` WHERE id_cliente = ? AND estado = 'activo'");
        $get_cart_id->execute([$_SESSION['client_id']]);
        $cart_id = $get_cart_id->fetchColumn();

        // Calcular el total de ítems en el carrito (sumando cantidades)
        if ($cart_id) {
            $count_cart_items = $pdo->prepare("SELECT SUM(cantidad) FROM `item_carrito` WHERE id_carrito = ?");
            $count_cart_items->execute([$cart_id]);
            $total_cart_items = $count_cart_items->fetchColumn() ?? 0;
        }

        // Obtener datos del perfil
        $select_profile = $pdo->prepare("SELECT * FROM `cliente` WHERE id_cliente = ?");
        $select_profile->execute([$_SESSION['client_id']]);
        $fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Error en header.php: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/fontawesome-free-6.4.0-web/css/all.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/styles.css">
</head>
<body>
    <header class="header">
        <section class="flex">
            <a href="<?= APP_URL ?>/client/home.php" class="logo">Brosteria</a>
            <nav class="navbar">
                <a href="<?= APP_URL ?>/includes/about.php">Acerca de</a>
                <a href="<?= APP_URL ?>/client/menu_all.php">Productos</a>
                <a href="<?= APP_URL ?>/client/account_orders.php">Ordenes</a>
                <a href="<?= APP_URL ?>/includes/contact.php">Contacto</a>
            </nav>

            <div class="icons">
                <?php if (is_client_logged_in()): ?>
                    <a href="<?= APP_URL ?>/client/cart_view.php"><i class="fas fa-shopping-cart"></i><span>(<?= $total_cart_items ?>)</span></a>
                    <div id="user-btn" class="fas fa-user"></div>
                <?php else: ?>
                    <a href="<?= APP_URL ?>/client/auth_login.php"><i class="fas fa-user"></i></a>
                <?php endif; ?>
                <div id="menu-btn" class="fas fa-bars"></div>
            </div>

            <div class="profile">
                <?php if (is_client_logged_in() && $fetch_profile): ?>
                    <p class="name"><?= htmlspecialchars($fetch_profile['nombre']) ?></p>
                    <div class="flex">
                        <a href="<?= APP_URL ?>/client/account_profile.php" class="btn">Mi Perfil</a>
                        <a href="<?= APP_URL ?>/includes/logout.php" onclick="return confirm('¿Estás seguro de cerrar sesión?');" class="delete-btn">Salir</a>
                    </div>
                <?php else: ?>
                    <p class="name">¡Por favor inicia sesión!</p>
                    <div class="flex">
                        <a href="<?= APP_URL ?>/client/auth_login.php" class="btn">Ingresar</a>
                        <a href="<?= APP_URL ?>/client/auth_register.php" class="btn">Registrarse</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </header>

    <main class="container">
        <?php include __DIR__ . '/alerts.php'; ?>
</body>
</html>