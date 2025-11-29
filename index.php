<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if (!is_logged_in()) {
    redirect(BASE_URL . '/login.php');
}

// Usuario logueado: mostrar dashboard
header('Location: ' . BASE_URL . '/pages/dashboard.php');
exit;
?>