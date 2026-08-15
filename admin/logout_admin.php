<?php
require_once __DIR__ . '/../includes/config.php';
// Destruye la sesión completamente
$_SESSION = [];
session_destroy();

header('Location: ' . APP_URL . '/admin/auth_admin_login.php');
exit;
?>