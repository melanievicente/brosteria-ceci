<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // DEBUG: Mostrar valores recibidos (eliminar después)
    error_log("Intento de login con email: $email y password: $password");

    try {
        $pdo = get_db_connection();
        
        $stmt = $pdo->prepare("SELECT * FROM cliente WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // DEBUG: Mostrar hash almacenado
            error_log("Hash almacenado: " . $user['contrasena']);
            
            // Verificación mejorada
            if ($user['contrasena'] === $password || password_verify($password, $user['contrasena'])) {
                $_SESSION['client_id'] = $user['id_cliente'];
                $_SESSION['client_email'] = $user['email'];
                header('Location: ' . APP_URL . '/client/home.php');
                exit;
            } else {
                error_log("Falló la verificación para: $email");
            }
        }

        set_flash_message('error', 'Credenciales incorrectas');
        header('Location: ' . APP_URL . '/client/auth_login.php');
        exit;

    } catch (PDOException $e) {
        error_log("Error en login: " . $e->getMessage());
        set_flash_message('error', 'Error en el sistema. Por favor intente más tarde');
        header('Location: ' . APP_URL . '/client/auth_login.php');
        exit;
    }
}