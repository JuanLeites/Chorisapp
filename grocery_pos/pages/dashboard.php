<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - Grocery POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="d-flex">
  <?php include __DIR__ . '/../partials/sidebar.php'; ?>
  <div class="flex-grow-1 p-4">
    <div class="container-fluid">
      <div class="row g-4">
        <div class="col-12">
          <div class="card p-3">
            <h5>Resumen rápido</h5>
            <p class="text-muted">Resumen de ventas, caja y stock.</p>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card p-3">
            <canvas id="salesChart" height="120"></canvas>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="card p-3">
            <h6>Productos con bajo stock</h6>
            <ul id="lowStock" class="list-unstyled mb-0"></ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Cargar datos mínimos via AJAX
$(function(){
  // placeholder chart
  const ctx = document.getElementById('salesChart');
  if (ctx) {
    new Chart(ctx, {type:'line', data:{labels:['Lun','Mar','Mie','Jue','Vie','Sab','Dom'], datasets:[{label:'Ventas',data:[12,19,7,14,20,10,22],borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,0.08)'}]}});
  }
});
</script>
</body>
</html>