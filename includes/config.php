<?php
// Configuración de sesión segura
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 86400,
        'cookie_secure' => false,    
        'cookie_httponly' => true,
        'use_strict_mode' => true
    ]);
}

// Configuración de base de datos 
define('DB_HOST', 'localhost');
define('DB_NAME', 'brosteria');  
define('DB_USER', 'root');      
define('DB_PASS', '');           
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'Brosteria');
define('APP_URL', 'http://localhost/BROSTERIA-CECI');

// Otras configuraciones
date_default_timezone_set('America/Lima');