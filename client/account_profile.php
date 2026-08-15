<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

// Requiere autenticación
client_login_required();
$pdo = get_db_connection();
$page_title = "Mi Perfil";
include __DIR__ . '/../includes/header.php';

$client = get_current_client();

// Mostrar mensajes flash
if ($message = get_flash_message('success')) {
    echo '<div class="flash-message success">'.$message.'</div>';
}
if ($message = get_flash_message('error')) {
    echo '<div class="flash-message error">'.$message.'</div>';
}
?>

<section class="user-details">
    
    <div class="user">
        <img src="<?= APP_URL ?>/assets/images/user-icon.png" alt="Icono de usuario" class="profile-image">
        <p><i class="fas fa-user"></i> <span><?= htmlspecialchars($client['nombre'] . ' ' . htmlspecialchars($client['apellido'])) ?></span></p>
        <p><i class="fas fa-envelope"></i> <span><?= htmlspecialchars($client['email']) ?></span></p>
        <p><i class="fas fa-phone"></i> <span><?= htmlspecialchars($client['telefono']) ?></span></p>
        <p class="address"><i class="fas fa-map-marker-alt"></i> <span><?= !empty($client['direccion']) ? htmlspecialchars($client['direccion']) : 'No has ingresado una dirección' ?></span></p>
            
        <a href="<?= APP_URL ?>/client/update_profile.php" class="btn">Editar Perfil</a>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>