<?php
/**
 * Logout - PagAlumnosP
 * Cierra sesión, invalida JWT y redirige a login
 */
require_once __DIR__ . '/classes/Auth.php';

$auth = new Auth();
$auth->logout();

set_flash('success', 'Sesión cerrada correctamente');
header('Location: ' . BASE_URL . '/login.php');
exit;
