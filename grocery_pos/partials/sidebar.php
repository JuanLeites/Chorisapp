<?php
require_once __DIR__ . '/../config.php';
?>
<div class="sidebar p-3 text-light d-none d-lg-block" style="width:250px;">
    <div class="mb-4">
        <h5 class="text-white">Grocery POS</h5>
        <small class="text-muted">Neo-minimalista</small>
    </div>
    <ul class="nav nav-pills flex-column">
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/productos.php">Productos</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/materiales.php">Materia Prima</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/compras.php">Compras de materia prima</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/caja.php">Caja</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/ventas.php">Ventas</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/resumen.php">Resumen mensual</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/pages/calendario.php">Calendario</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="<?= BASE_URL ?>/logout.php">Logout</a></li>
    </ul>
</div>