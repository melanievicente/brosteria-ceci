<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Si ya está logueado, redirigir al home
if (is_client_logged_in()) {
    header('Location: ' . APP_URL . '/client/home.php');
    exit;
}

$page_title = "Registro de Cliente";
include __DIR__ . '/../../includes/partials/header.php';

// Procesar registro si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once '../includes/database.php';
    
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validaciones básicas
    if ($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden";
    } else {
        // Verificar si el email ya existe
        $stmt = $pdo->prepare("SELECT id_cliente FROM cliente WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = "El correo electrónico ya está registrado";
        } else {
            // Registrar el nuevo cliente
            $hashed_password = hash_password($password);
            
            $stmt = $pdo->prepare("
                INSERT INTO cliente (nombre, apellido, email, contrasena, telefono, direccion, fecha_registro)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            if ($stmt->execute([$nombre, $apellido, $email, $hashed_password, $telefono, $direccion])) {
                set_flash_message('success', 'Registro exitoso. Por favor inicia sesión.');
                header('Location: ' . APP_URL . '/client/auth_login.php');
                exit;
            } else {
                $error = "Error al registrar. Por favor intenta nuevamente.";
            }
        }
    }
}
?>

<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title">Registro de Cliente</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="nombre">Nombres</label>
                <input type="text" id="nombre" name="nombre" required class="form-control">
            </div>
            
            <div class="form-group">
                <label for="apellido">Apellidos</label>
                <input type="text" id="apellido" name="apellido" required class="form-control">
            </div>
            
            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" required class="form-control">
            </div>
            
            <div class="form-group">
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" required class="form-control">
            </div>
            
            <div class="form-group">
                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required class="form-control">
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmar Contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password" required class="form-control">
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Registrarse</button>
                <a href="<?= APP_URL ?>/client/auth_login.php" class="btn btn-link">¿Ya tienes cuenta? Inicia Sesión</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>