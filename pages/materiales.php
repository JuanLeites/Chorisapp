<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_material'])) {
        $name = trim($_POST['name']);
        $unit = trim($_POST['unit']);
        $stock = floatval($_POST['stock']);
        if ($name==='') $errors[] = 'Nombre requerido.';
        if (!$errors) {
            $stmt = $db->prepare('INSERT INTO materials (name, unit, stock) VALUES (?, ?, ?)');
            $stmt->execute([$name,$unit,$stock]);
        }
    }
    if (isset($_POST['edit_material'])) {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $unit = trim($_POST['unit']);
        $stock = floatval($_POST['stock']);
        $stmt = $db->prepare('UPDATE materials SET name=?, unit=?, stock=? WHERE id=?');
        $stmt->execute([$name,$unit,$stock,$id]);
    }
    if (isset($_POST['delete_material'])) {
        $id = intval($_POST['id']);
        $stmt = $db->prepare('DELETE FROM materials WHERE id=?');
        $stmt->execute([$id]);
    }
}
$materials = $db->query('SELECT * FROM materials ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Materia Prima - Grocery POS</title>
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
        <div class="d-flex justify-content-between align-items-center">
          <h5>Materia Prima</h5>
          <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#newMat">Nuevo</button>
        </div>
        <div class="collapse mt-3" id="newMat">
          <form method="post">
            <div class="row g-2">
              <div class="col-md-5"><input name="name" class="form-control" placeholder="Nombre"></div>
              <div class="col-md-3">
                <select name="unit" class="form-select">
                  <option value="kg">kg</option>
                  <option value="g">g</option>
                  <option value="l">l</option>
                  <option value="ml">ml</option>
                  <option value="Unidades">Unidades</option>
                </select>
              </div>
              <div class="col-md-2"><input name="stock" type="number" step="0.01" class="form-control" placeholder="Stock"></div>
              <div class="col-md-2"><button name="create_material" class="btn btn-success w-100">Crear</button></div>
            </div>
          </form>
        </div>

        <hr>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Nombre</th><th>Unidad</th><th>Stock</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php
            $modals = '';
            foreach($materials as $m): ?>
              <tr>
                <td><?= h($m['name']) ?></td>
                <td><?= h($m['unit']) ?></td>
                <td><?= number_format($m['stock'],2) ?></td>
                <td>
                  <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editMat_<?= $m['id'] ?>">Editar</button>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Eliminar?');">
                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button name="delete_material" class="btn btn-sm btn-outline-danger">Eliminar</button>
                  </form>
                </td>
              </tr>
            <?php
              // generar modal fuera de la tabla para evitar problemas de estructura y backdrops
              ob_start(); ?>
              <div class="modal fade" id="editMat_<?= $m['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form method="post">
                      <div class="modal-header"><h5 class="modal-title">Editar materia</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                      <div class="modal-body">
                        <input type="hidden" name="id" value="<?= $m['id'] ?>">
                        <div class="mb-2"><input name="name" class="form-control" value="<?= h($m['name']) ?>"></div>
                        <div class="mb-2">
                          <select name="unit" class="form-select">
                            <option value="kg" <?= $m['unit']==='kg' ? 'selected' : '' ?>>kg</option>
                            <option value="g" <?= $m['unit']==='g' ? 'selected' : '' ?>>g</option>
                            <option value="l" <?= $m['unit']==='l' ? 'selected' : '' ?>>l</option>
                            <option value="ml" <?= $m['unit']==='ml' ? 'selected' : '' ?>>ml</option>
                            <option value="uds" <?= $m['unit']==='uds' ? 'selected' : '' ?>>uds</option>
                          </select>
                        </div>
                        <div class="mb-2"><input name="stock" type="number" step="0.01" class="form-control" value="<?= h($m['stock']) ?>"></div>
                      </div>
                      <div class="modal-footer"><button name="edit_material" class="btn btn-primary">Guardar</button></div>
                    </form>
                  </div>
                </div>
              </div>
              <?php
              $modals .= ob_get_clean();
            endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
// imprimir los modales fuera de la estructura de la tabla
echo $modals;
?>

<?php include __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>