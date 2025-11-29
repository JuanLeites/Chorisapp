<?php
require_once __DIR__ . '/auth.php';
logout_user();
redirect(BASE_URL . '/login.php');
?>