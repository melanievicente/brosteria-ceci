<?php
session_start();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar si ya está logueado
if (isset($_SESSION['user_id'])) {
    redirect_auth_user();
}

// Protección contra fuerza bruta
if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5) {
    set_flash_message('error', 'Demasiados intentos fallidos. Por favor espere 15 minutos.');
    redirect('/admin/auth_admin_login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        set_flash_message('error', 'Token de seguridad inválido');
        redirect('/admin/auth_admin_login.php');
    }

    $email = trim($_POST['usuario'] ?? '');
    $clave = $_POST['clave'] ?? '';

    // Validación básica
    if (empty($email) || empty($clave)) {
        set_flash_message('error', 'Email y contraseña son requeridos');
        redirect('/admin/auth_admin_login.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('error', 'Email no válido');
        redirect('/admin/auth_admin_login.php');
    }

    try {
        $pdo = get_db_connection();
        
        // Consulta para obtener cualquier usuario activo
        $stmt = $pdo->prepare("
            SELECT u.*, r.nombre_rol, r.id_rol 
            FROM usuario u
            INNER JOIN rol r ON u.id_rol = r.id_rol
            WHERE u.email = :email 
            AND u.estado = 'activo'
            LIMIT 1
        ");
        
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if (password_verify($clave, $user['contrasena'])) {
                // Regenerar ID de sesión para prevenir fixation
                session_regenerate_id(true);
                
                // Configurar sesión de usuario
                $_SESSION['user_id'] = $user['id_usuario'];
                $_SESSION['user_nombre'] = $user['nombre'] . ' ' . $user['apellido'];
                $_SESSION['user_rol'] = $user['nombre_rol'];
                $_SESSION['user_rol_id'] = $user['id_rol'];
                $_SESSION['user_permisos'] = obtener_permisos_usuario($user['id_rol']);
                $_SESSION['last_activity'] = time();
                
                // Resetear intentos fallidos
                unset($_SESSION['login_attempts']);
                
                // Registrar el login exitoso
                registrar_log($user['id_usuario'], 'login_exitoso', 'Inicio de sesión exitoso');
                
                // Redirigir según el rol
                redirect_auth_user();
            } else {
                // Incrementar intentos fallidos
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                
                set_flash_message('error', 'Credenciales incorrectas');
                registrar_log(null, 'login_fallido', 'Intento de login con contraseña incorrecta para: ' . $email);
            }
        } else {
            // Incrementar intentos fallidos
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            
            set_flash_message('error', 'Credenciales incorrectas');
            registrar_log(null, 'login_fallido', 'Intento de login con usuario no existente: ' . $email);
        }
        
    } catch (PDOException $e) {
        error_log("Error de base de datos en login: " . $e->getMessage());
        set_flash_message('error', 'Error en el sistema. Por favor intente más tarde');
    } catch (Exception $e) {
        error_log("Error general en login: " . $e->getMessage());
        set_flash_message('error', $e->getMessage());
    }
    
    redirect('/admin/auth_admin_login.php');
}

// Generar token CSRF
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso al Sistema - Brostería Ceci</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">

</head>
<body>

    <section class="form-container">

        <form action="" method="POST">
            <h3>Iniciar Sesión</h3>

            <?php if ($msg = get_flash_message('error')): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <div class="form-group">
                <input type="text" id="usuario" name="usuario" required placeholder="ingresa tu email" class="box" value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
            </div>
            <div class="form-group">
                <input type="password" id="clave" name="clave" required placeholder="ingresa tu contraseña" class="box">
            </div>
            <input type="submit" value="login now" name="submit" class="btn">
        </form>

    </section>
</body>
</html>