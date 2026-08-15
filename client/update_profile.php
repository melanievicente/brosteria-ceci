<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/database.php';

// Requiere autenticación
client_login_required();
$pdo = get_db_connection();
$page_title = "Actualizar Perfil";
include __DIR__ . '/../includes/header.php';

$client = get_current_client();

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validar contraseña actual si se quiere cambiar
    $password_changed = false;
    if (!empty($new_password)) {
        if (!verify_password($current_password, $client['contrasena'])) {
            $error = "La contraseña actual es incorrecta";
        } elseif ($new_password !== $confirm_password) {
            $error = "Las nuevas contraseñas no coinciden";
        } else {
            $hashed_password = hash_password($new_password);
            $password_changed = true;
        }
    }
    
    if (!isset($error)) {
        // Actualizar datos
        $sql = "UPDATE cliente SET 
                nombre = ?, 
                apellido = ?, 
                telefono = ?, 
                direccion = ?" . 
                ($password_changed ? ", contrasena = ?" : "") . 
                " WHERE id_cliente = ?";
        
        $params = [$nombre, $apellido, $telefono, $direccion];
        if ($password_changed) {
            $params[] = $hashed_password;
        }
        $params[] = $client['id_cliente'];
        
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            // Actualizar datos en sesión
            $_SESSION['client_name'] = $nombre;
            set_flash_message('success', 'Perfil actualizado correctamente');
            header('Location: ' . APP_URL . '/client/account_profile.php');
            exit;
        } else {
            $error = "Error al actualizar el perfil";
        }
    }
}
?>

<div class="user-details">
    
    <section class="form-container update-form">
        <form method="POST">
            <h3>Actualizar Perfil</h3>
            
            <?php if (isset($error)): ?>
                <div class="alert error"><?= $error ?></div>
            <?php endif; ?>
            
            <div class="input-box">
                <input type="text" name="nombre" value="<?= htmlspecialchars($client['nombre']) ?>" class="box" maxlength="50" required>
            </div>
            
            <div class="input-box">
                <input type="text" name="apellido" value="<?= htmlspecialchars($client['apellido']) ?>" class="box" maxlength="50" required>
            </div>
            
            <div class="input-box">
                <input type="email" value="<?= htmlspecialchars($client['email']) ?>" class="box" disabled>
                <small>Para cambiar tu email, contacta al soporte</small>
            </div>
            
            <div class="input-box">
                <input type="tel" name="telefono" value="<?= htmlspecialchars($client['telefono']) ?>" class="box" maxlength="15" required>
            </div>
            
            <div class="input-box">
                <input type="text" name="direccion" value="<?= htmlspecialchars($client['direccion'] ?? '') ?>" class="box" placeholder="Ingresa tu dirección">
            </div>
            
            <h3>Cambiar Contraseña</h3>
            <div class="input-box">
                <input type="password" name="current_password" placeholder="Contraseña actual" class="box" maxlength="50">
            </div>
            
            <div class="input-box">
                <input type="password" name="new_password" placeholder="Nueva contraseña" class="box" maxlength="50">
            </div>
            
            <div class="input-box">
                <input type="password" name="confirm_password" placeholder="Confirmar nueva contraseña" class="box" maxlength="50">
            </div>
            
            <input type="submit" value="Guardar Cambios" name="submit" class="btn">
            <a href="<?= APP_URL ?>/client/account_profile.php" class="btn cancel-btn">Cancelar</a>
        </form>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>