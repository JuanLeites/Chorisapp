<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();
// handler para obtener ventas por día via GET date
if (isset($_GET['date'])) {
    $date = $_GET['date'];
    $stmt = $db->prepare('SELECT * FROM sales WHERE DATE(created_at) = ?');
    $stmt->execute([$date]);
    header('Content-Type: application/json');
    echo json_encode($stmt->fetchAll());
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Calendario - Grocery POS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="d-flex">
  <?php include __DIR__ . '/../partials/sidebar.php'; ?>
  <div class="flex-grow-1 p-4">
    <div class="container-fluid">
      <div class="card p-3">
        <h5>Calendario</h5>
        <input type="month" id="monthPicker" class="form-control mb-3" value="<?= date('Y-m') ?>">
        <div id="calendarGrid" class="row g-2"></div>
        <div id="daySales" class="mt-3"></div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
<script>
function renderMonth(y,m){
  const first = new Date(y,m-1,1);
  const last = new Date(y,m,0);
  const grid = document.getElementById('calendarGrid'); grid.innerHTML='';
  for(let d=1; d<=last.getDate(); d++){
    const dateStr = `${y}-${String(m).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const col = document.createElement('div'); col.className='col-2';
    col.innerHTML = `<div class="card p-2 hover-scale" style="cursor:pointer;">${d}</div>`;
    col.querySelector('div').addEventListener('click', ()=>{
      fetch('?date='+dateStr).then(r=>r.json()).then(data=>{
        const el = document.getElementById('daySales');
        el.innerHTML = `<h6>Ventas de ${dateStr}</h6>` + (data.length? data.map(s=>`<div>Venta ${s.id} - ${s.total} - ${s.payment_method}</div>`).join('') : '<div>No hay ventas</div>');
      });
    });
    grid.appendChild(col);
  }
}

document.getElementById('monthPicker').addEventListener('change', function(){
  const [y,m] = this.value.split('-').map(Number); renderMonth(y,m);
});
const [yy,mm] = document.getElementById('monthPicker').value.split('-').map(Number); renderMonth(yy,mm);
</script>
</body>
</html>