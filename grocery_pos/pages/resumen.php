<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();
// productos más vendidos
$top = $db->query('SELECT p.name, SUM(si.quantity) as qty FROM sales_items si JOIN products p ON p.id = si.product_id GROUP BY p.id ORDER BY qty DESC LIMIT 10')->fetchAll();
// ventas por día últimos 30 días
$days = $db->query("SELECT DATE(created_at) as day, SUM(total) as total FROM sales WHERE created_at >= (NOW() - INTERVAL 30 DAY) GROUP BY DATE(created_at) ORDER BY day")->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Resumen mensual - Grocery POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="d-flex">
  <?php include __DIR__ . '/../partials/sidebar.php'; ?>
  <div class="flex-grow-1 p-4">
    <div class="container-fluid">
      <div class="row g-3">
        <div class="col-lg-4">
          <div class="card p-3">
            <h6>Productos más vendidos</h6>
            <ul>
              <?php foreach($top as $t) echo '<li>'.h($t['name']).' — '.h($t['qty']).'</li>'; ?>
            </ul>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card p-3">
            <h6>Ventas últimos 30 días</h6>
            <canvas id="salesChart"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const daysLabels = <?= json_encode(array_column($days,'day')) ?>;
const daysData = <?= json_encode(array_map(function($r){return floatval($r['total']);}, $days)) ?>;
const ctx = document.getElementById('salesChart');
if (ctx) new Chart(ctx,{type:'bar',data:{labels:daysLabels,datasets:[{label:'Ventas',data:daysData,backgroundColor:'#3b82f6'}]}});
</script>
</body>
</html>