<?php
// Funciones de autenticación
function is_client_logged_in() {
    return isset($_SESSION['client_id']) && !empty($_SESSION['client_id']);
}

function client_login_required() {
    if (!is_client_logged_in()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . APP_URL . '/client/auth_login.php');
        exit;
    }
}

function get_current_client() {
    if (!is_client_logged_in()) {
        return null;
    }
    
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM cliente WHERE id_cliente = ?");
    $stmt->execute([$_SESSION['client_id']]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $client ? $client : null;
}

// Funciones de mensajes flash
function set_flash_message($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function get_flash_message($type) {
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}

// Funciones de seguridad
function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Función para redireccionar
function redirect($url) {
    header("Location: " . APP_URL . $url);
    exit;
}

/**
 * Redirige al usuario autenticado según su rol
 */
function redirect_auth_user() {
    if (isset($_SESSION['user_rol_id'])) {
        switch ($_SESSION['user_rol_id']) {
            case 3: // Administrador
                redirect('/admin/dashboard.php');
                break;
            case 1: // Vendedor
                redirect('/vendedor/inicio.php');
                break;
            case 2: // Mesero
                redirect('/mesero/pedidos.php');
                break;
            case 4: // Cajero
                redirect('/caja/pagos.php');
                break;
            case 5: // Repartidor
                redirect('/repartidor/entregas.php');
                break;
            default:
                redirect('/inicio.php');
        }
    } else {
        redirect('/inicio.php');
    }
}

/**
 * Obtiene los permisos de un rol de usuario
 * @param int $rol_id ID del rol
 * @return array Array de permisos
 */
function obtener_permisos_usuario($rol_id) {
    $pdo = get_db_connection();
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.nombre_permiso 
            FROM rol_permiso rp
            JOIN permiso p ON rp.id_permiso = p.id_permiso
            WHERE rp.id_rol = :rol_id
        ");
        $stmt->bindParam(':rol_id', $rol_id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    } catch (PDOException $e) {
        error_log("Error al obtener permisos: " . $e->getMessage());
        return [];
    }
}

/**
 * Verifica si el usuario tiene un permiso específico
 * @param string $permiso Nombre del permiso requerido
 * @return bool True si tiene permiso, false si no
 */
function tiene_permiso($permiso) {
    // Si es administrador (rol_id = 3), tiene todos los permisos
    if (isset($_SESSION['user_rol_id']) && $_SESSION['user_rol_id'] == 3) {
        return true;
    }
    
    // Verifica si el permiso existe en los permisos del usuario
    return isset($_SESSION['user_permisos']) && in_array($permiso, $_SESSION['user_permisos']);
}

/**
 * Registra un evento en el log del sistema
 * @param int|null $user_id ID del usuario (null si no aplica)
 * @param string $tipo Tipo de evento
 * @param string $mensaje Mensaje descriptivo
 */
function registrar_log($user_id, $tipo, $mensaje) {
    $pdo = get_db_connection();
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO logs_sistema (id_usuario, tipo_log, mensaje, ip, user_agent)
            VALUES (:user_id, :tipo, :mensaje, :ip, :user_agent)
        ");
        
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        $stmt->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
        $stmt->bindValue(':ip', $_SERVER['REMOTE_ADDR'] ?? '', PDO::PARAM_STR);
        $stmt->bindValue(':user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '', PDO::PARAM_STR);
        
        $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error al registrar log: " . $e->getMessage());
    }
}

/**
 * Verifica si el usuario está autenticado
 * @return bool True si está autenticado, false si no
 */
function is_authenticated() {
    return isset($_SESSION['user_id']);
}

/**
 * Forza la autenticación del usuario
 */
function require_auth() {
    if (!is_authenticated()) {
        set_flash_message('error', 'Debes iniciar sesión para acceder a esta página');
        redirect('/admin/auth_admin_login.php');
    }
}

/**
 * Forza que el usuario tenga un rol específico
 * @param array $roles_permitidos Array de IDs de roles permitidos
 */
function require_role($roles_permitidos) {
    require_auth();
    
    if (!isset($_SESSION['user_rol_id']) || !in_array($_SESSION['user_rol_id'], $roles_permitidos)) {
        set_flash_message('error', 'No tienes permiso para acceder a esta área');
        redirect('/inicio.php');
    }
}

/**
 * Escapa output para prevenir XSS
 * @param string $data Datos a escapar
 * @return string Datos escapados
 */
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Obtiene la información del usuario admin actual
 * @return array Información del usuario actual
 */
function get_current_admin() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("
            SELECT u.*, r.nombre_rol 
            FROM usuario u
            INNER JOIN rol r ON u.id_rol = r.id_rol
            WHERE u.id_usuario = :user_id
            LIMIT 1
        ");
        $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener admin actual: " . $e->getMessage());
        return null;
    }
}


/**
 * Verifica si el usuario tiene al menos uno de los permisos requeridos
 * @param array $permisos_requeridos Array de nombres de permisos
 * @return bool True si tiene al menos uno, false si no
 */
function tiene_algun_permiso($permisos_requeridos) {
    // Si no hay sesión de usuario o no tiene permisos asignados
    if (!isset($_SESSION['user_permisos']) || !is_array($_SESSION['user_permisos'])) {
        return false;
    }
    
    // Verificar cada permiso requerido
    foreach ($permisos_requeridos as $permiso) {
        if (in_array($permiso, $_SESSION['user_permisos'])) {
            return true;
        }
    }
    
    return false;
}

function format_date($dateString) {
    if (empty($dateString)) return 'Fecha no disponible';
    $date = new DateTime($dateString);
    return $date->format('d/m/Y H:i'); // Formato día/mes/año hora:minuto
}