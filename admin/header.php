<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
?>

<header class="header">
    <section class="flex">
        <a href="<?= APP_URL ?>/admin/dashboard.php" class="logo">Admin<span>Panel</span></a>

        <nav class="navbar">
            <a href="<?= APP_URL ?>/client/home.php">ver sitio</a>
            <a href="">usuarios</a>
            <a href="<?= APP_URL ?>/admin/productos/index.php">productos</a>
            <a href="<?= APP_URL ?>/admin/categorias/index.php">categorias</a>
            <a href="<?= APP_URL ?>/admin/pedidos/pedidos.php">pedidos</a>
            <a href="<?= APP_URL ?>/admin/ventas/listar.php">ventas</a>
        </nav>

        <div class="icons">
            <div id="menu-btn" class="fas fa-bars"></div>
            <div id="user-btn" class="fas fa-user"></div>
        </div>

        <div class="profile">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                <i class="fas fa-user-circle"></i> <?= e($_SESSION['user_nombre'] ?? 'Usuario') ?>
            </a>
            <a href="update_profile.php" class="btn">update profile</a>
            <div class="flex-btn">
                <a href="" class="option-btn">login</a>
                <a href="" class="option-btn">register</a>
            </div>
            <a href="<?= APP_URL ?>/admin/logout_admin.php" onclick="return confirm('logout from this website?');" class="delete-btn">logout</a>
        </div>
    </section>
</header>
