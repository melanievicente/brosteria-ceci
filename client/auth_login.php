<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brostería Ceci</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">

</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<section class="form-container">
    <form action="<?= APP_URL ?>/includes/login.php" method="POST">
        <h3>Iniciar Sesión</h3>
        <input type="email" name="email" required placeholder="Correo Electrónico" class="box">
        <input type="password" name="password" required placeholder="Contraseña" class="box">
        <input type="submit" value="Ingresar" class="btn">
        <p>¿No Tienes Cuenta? <a href="<?= APP_URL ?>/client/auth_register.php">Registrate</a></p>
    </form>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>