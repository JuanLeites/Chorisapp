<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();
$errors = [];
// Abrir caja
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['open_cash'])) {
        $initial = floatval($_POST['initial_amount']);
        $stmt = $db->prepare('INSERT INTO cash_register (opened_by, opened_at, initial_amount, status) VALUES (?, NOW(), ?, ? )');
        $stmt->execute([$_SESSION['user_id'], $initial, 'open']);
    }
    if (isset($_POST['close_cash'])) {
        $id = intval($_POST['cash_id']);
        $final = floatval($_POST['final_amount']);
        // calcular efectivo teórico: sum de ventas en efectivo entre apertura y ahora
        $stmt = $db->prepare('SELECT opened_at FROM cash_register WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $opened_at = $row['opened_at'];
        $stmt = $db->prepare("SELECT COALESCE(SUM(total),0) as total_cash FROM sales WHERE payment_method = 'efectivo' AND created_at >= ? AND created_at <= NOW()");
        $stmt->execute([$opened_at]);
        $t = $stmt->fetch();
        $theoretical = floatval($t['total_cash']);
        $diff = $final - ($theoretical);
        $stmt = $db->prepare('UPDATE cash_register SET closed_at = NOW(), final_amount = ?, status = ?, diff = ? WHERE id = ?');
        $stmt->execute([$final, 'closed', $diff, $id]);
    }
}
// Obtener caja abierta
$open = $db->query("SELECT * FROM cash_register WHERE status = 'open' ORDER BY opened_at DESC LIMIT 1")->fetch();
$cashes = $db->query('SELECT * FROM cash_register ORDER BY opened_at DESC LIMIT 50')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Caja - Grocery POS</title>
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
        <h5>Caja</h5>
        <?php if ($open): ?>
          <div class="alert alert-success">Caja abierta por usuario <?= h($open['opened_by']) ?> desde <?= h($open['opened_at']) ?>. Monto inicial: <?= number_format($open['initial_amount'],2) ?></div>
          <form method="post" class="row g-2 align-items-end">
            <input type="hidden" name="cash_id" value="<?= $open['id'] ?>">
            <div class="col-md-4"><label>Monto final contado</label><input name="final_amount" type="number" step="0.01" class="form-control"></div>
            <div class="col-md-2"><button name="close_cash" class="btn btn-danger w-100">Cerrar caja</button></div>
          </form>
        <?php else: ?>
          <form method="post" class="row g-2 align-items-end">
            <div class="col-md-4"><label>Monto inicial</label><input name="initial_amount" type="number" step="0.01" class="form-control"></div>
            <div class="col-md-2"><button name="open_cash" class="btn btn-success w-100">Abrir caja</button></div>
          </form>
        <?php endif; ?>

        <hr>
        <h6>Historial de cajas</h6>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Apertura</th><th>Cierre</th><th>Inicial</th><th>Final</th><th>Diff</th><th>Usuario</th></tr></thead>
            <tbody>
              <?php foreach($cashes as $c): ?>
                <tr>
                  <td><?= h($c['opened_at']) ?></td>
                  <td><?= h($c['closed_at']) ?></td>
                  <td><?= number_format($c['initial_amount'],2) ?></td>
                  <td><?= number_format($c['final_amount'],2) ?></td>
                  <td><?= number_format($c['diff'],2) ?></td>
                  <td><?= h($c['opened_by']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>