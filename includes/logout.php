<?php
require_once __DIR__ . '/config.php';

// Destruye la sesión completamente
$_SESSION = [];
session_destroy();

header('Location: ' . APP_URL . '/client/auth_login.php');
exit;
?>