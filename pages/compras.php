<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_purchase'])) {
        $material_id = intval($_POST['material_id']);
        $quantity = floatval($_POST['quantity']);
        $unit_price = floatval($_POST['unit_price']);
        $status = in_array($_POST['status'] ?? 'paid', ['paid','pending']) ? $_POST['status'] : 'paid';
        if ($quantity <= 0) $errors[] = 'Cantidad inválida.';
        if ($unit_price <= 0) $errors[] = 'Precio unitario inválido.';
        if (!$errors) {
            $total = $quantity * $unit_price;
            // validar user_id: si no existe o no está logueado, usar NULL para evitar FK error
            $user_id = null;
            if (!empty($_SESSION['user_id'])) {
                $u = $db->prepare('SELECT id FROM users WHERE id = ? LIMIT 1'); $u->execute([$_SESSION['user_id']]);
                if ($u->fetch()) $user_id = $_SESSION['user_id'];
            }
            $paid_at = $status === 'paid' ? date('Y-m-d H:i:s') : null;
            $stmt = $db->prepare('INSERT INTO material_purchases (material_id, quantity, unit_price, total_price, created_at, user_id, status, paid_at) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?)');
            $stmt->execute([$material_id, $quantity, $unit_price, $total, $user_id, $status, $paid_at]);
            // incrementar stock
            $stmt = $db->prepare('UPDATE materials SET stock = stock + ? WHERE id = ?');
            $stmt->execute([$quantity, $material_id]);
        }
    }
    if (isset($_POST['pay_purchase'])) {
        $id = intval($_POST['purchase_id']);
        $user_id = null;
        if (!empty($_SESSION['user_id'])) { $user_id = $_SESSION['user_id']; }
        $stmt = $db->prepare('UPDATE material_purchases SET status = ?, paid_at = NOW(), user_id = ? WHERE id = ?');
        $stmt->execute(['paid', $user_id, $id]);
    }
}
$materials = $db->query('SELECT * FROM materials ORDER BY name')->fetchAll();
$purchases = $db->query('SELECT p.*, m.name FROM material_purchases p JOIN materials m ON m.id = p.material_id ORDER BY p.created_at DESC LIMIT 200')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Compras - Grocery POS</title>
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
        <h5>Registrar compra</h5>
        <?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo '<div>'.h($e).'</div>'; ?></div><?php endif; ?>
        <form method="post" class="row g-2 align-items-end">
          <div class="col-md-5">
            <label>Materia</label>
            <select name="material_id" class="form-select">
              <?php foreach($materials as $m): ?><option value="<?= $m['id'] ?>"><?= h($m['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2"><label>Cantidad</label><input type="number" step="0.01" name="quantity" class="form-control"></div>
          <div class="col-md-2"><label>Precio unitario</label><input type="number" step="0.01" name="unit_price" class="form-control"></div>
          <div class="col-md-1"><label>Estado</label>
            <select name="status" class="form-select">
              <option value="paid">Pagado</option>
              <option value="pending">Pendiente</option>
            </select>
          </div>
          <div class="col-md-2"><button name="create_purchase" class="btn btn-success w-100">Registrar compra</button></div>
        </form>

        <hr>
        <h6>Historial de compras</h6>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Fecha</th><th>Materia</th><th>Cantidad</th><th>Unitario</th><th>Total</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach($purchases as $p): ?>
                <tr>
                  <td><?= h($p['created_at']) ?></td>
                  <td><?= h($p['name']) ?></td>
                  <td><?= number_format($p['quantity'],2) ?></td>
                  <td><?= number_format($p['unit_price'],2) ?></td>
                  <td><?= number_format($p['total_price'],2) ?></td>
                  <td><?= h($p['status']) ?><?= $p['paid_at'] ? ' - ' . h($p['paid_at']) : '' ?></td>
                  <td>
                    <?php if ($p['status'] === 'pending'): ?>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
                        <button name="pay_purchase" class="btn btn-sm btn-primary">Pagar</button>
                      </form>
                    <?php endif; ?>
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