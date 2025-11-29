<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['collect'])) {
        $sale_id = intval($_POST['sale_id']);
        $method = $_POST['method'];
        if ($method === 'pendiente') {
            // invalid
        } else {
            $stmt = $db->prepare('UPDATE sales SET payment_method = ?, status = ?, paid_at = NOW() WHERE id = ?');
            $stmt->execute([$method, 'paid', $sale_id]);
        }
    }
}
$pending = $db->query("SELECT s.*, u.username FROM sales s LEFT JOIN users u ON u.id = s.user_id WHERE s.status = 'pending' ORDER BY s.created_at DESC")->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ventas pendientes - Grocery POS</title>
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
        <h5>Ventas pendientes</h5>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>ID</th><th>Total</th><th>Usuario</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach($pending as $p): ?>
                <tr>
                  <td><?= $p['id'] ?></td>
                  <td><?= number_format($p['total'],2) ?></td>
                  <td><?= h($p['username']) ?></td>
                  <td>
                    <form method="post" class="d-flex gap-2">
                      <input type="hidden" name="sale_id" value="<?= $p['id'] ?>">
                      <select name="method" class="form-select form-select-sm">
                        <option value="efectivo">Efectivo</option>
                        <option value="transferencia">Transferencia</option>
                      </select>
                      <button name="collect" class="btn btn-sm btn-primary">Cobrar</button>
                    </form>
                  </td>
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