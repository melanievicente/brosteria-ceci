<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    // El usuario no ha iniciado sesión como admin
    header("Location: auth_admin_login.php");
    exit();
}
