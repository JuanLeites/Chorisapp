<?php
require_once __DIR__ . '/../config.php';
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-2">
  <div class="container-fluid">
    <button class="btn btn-sm btn-light d-lg-none" id="sidebarToggle">☰</button>
    <a class="navbar-brand ms-2" href="<?= BASE_URL ?>/pages/dashboard.php">La esquina del chori</a>

    <div class="d-flex align-items-center">
      <div class="me-3 small text-muted"><?= h($_SESSION['username'] ?? '') ?></div>
      <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-secondary btn-sm">Salir</a>
    </div>
  </div>
</nav>