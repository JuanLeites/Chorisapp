<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();

// actions: create/update/delete
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_product'])) {
        $name = trim($_POST['name']);
        $price = floatval($_POST['price']);
        $promo = isset($_POST['has_promo']) ? 1:0;
        $promo_price = floatval($_POST['promo_price']);
        $promo_min_qty = intval($_POST['promo_min_qty']);
        if ($name === '' || $price <= 0) $errors[] = 'Nombre y precio son obligatorios.';
        if (!$errors) {
            $stmt = $db->prepare('INSERT INTO products (name, price, has_promo, promo_price, promo_min_qty) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name,$price,$promo,$promo_price,$promo_min_qty]);
        }
    }

    // AJAX handler para añadir receta sin recargar
    if (isset($_POST['add_recipe_ajax'])) {
        $product_id = intval($_POST['product_id']);
        $material_id = intval($_POST['material_id']);
        $quantity = floatval($_POST['quantity']);
        if ($product_id <= 0 || $material_id <= 0 || $quantity <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
            exit;
        }
        $stmt = $db->prepare('INSERT INTO product_recipe (product_id, material_id, quantity) VALUES (?, ?, ?)');
        $stmt->execute([$product_id,$material_id,$quantity]);
        // obtener nombre del material para respuesta
        $m = $db->prepare('SELECT name, unit FROM materials WHERE id = ? LIMIT 1'); $m->execute([$material_id]); $mat = $m->fetch();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'material' => $mat, 'quantity' => $quantity]);
        exit;
    }

    // AJAX handler: actualizar cantidad de receta
    if (isset($_POST['update_recipe_ajax'])) {
        $rid = intval($_POST['recipe_id']);
        $qty = floatval($_POST['quantity']);
        if ($rid <= 0 || $qty <= 0) {
            header('Content-Type: application/json'); echo json_encode(['success'=>false,'message'=>'Datos inválidos']); exit;
        }
        $stmt = $db->prepare('UPDATE product_recipe SET quantity = ? WHERE id = ?');
        $stmt->execute([$qty, $rid]);
        header('Content-Type: application/json'); echo json_encode(['success'=>true,'quantity'=>$qty]); exit;
    }

    // AJAX handler: eliminar item de receta
    if (isset($_POST['delete_recipe_ajax'])) {
        $rid = intval($_POST['recipe_id']);
        if ($rid <= 0) { header('Content-Type: application/json'); echo json_encode(['success'=>false]); exit; }
        $stmt = $db->prepare('DELETE FROM product_recipe WHERE id = ?');
        $stmt->execute([$rid]);
        header('Content-Type: application/json'); echo json_encode(['success'=>true]); exit;
    }

    if (isset($_POST['add_recipe'])) {
        $product_id = intval($_POST['product_id']);
        $material_id = intval($_POST['material_id']);
        $quantity = floatval($_POST['quantity']);
        if ($quantity <= 0) $errors[] = 'Cantidad debe ser mayor que 0.';
        if (!$errors) {
            $stmt = $db->prepare('INSERT INTO product_recipe (product_id, material_id, quantity) VALUES (?, ?, ?)');
            $stmt->execute([$product_id,$material_id,$quantity]);
        }
    }
}

// fetch products and materials
$products = $db->query('SELECT * FROM products ORDER BY name')->fetchAll();
$materials = $db->query('SELECT * FROM materials ORDER BY name')->fetchAll();

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Productos - Grocery POS</title>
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
            <div class="d-flex justify-content-between align-items-center">
              <h5>Productos</h5>
              <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#newProduct">Nuevo producto</button>
            </div>
            <div class="collapse mt-3" id="newProduct">
              <form method="post">
                <div class="row g-2">
                  <div class="col-md-6"><input name="name" class="form-control" placeholder="Nombre"></div>
                  <div class="col-md-3"><input name="price" type="number" step="0.01" class="form-control" placeholder="Precio"></div>
                  <div class="col-md-3"><button name="create_product" class="btn btn-success w-100">Crear</button></div>
                </div>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="has_promo" name="has_promo">
                  <label class="form-check-label" for="has_promo">Tiene promoción</label>
                </div>
                <div class="row g-2 mt-2">
                  <div class="col-md-6"><input name="promo_price" type="number" step="0.01" class="form-control" placeholder="Precio promocional"></div>
                  <div class="col-md-6"><input name="promo_min_qty" type="number" class="form-control" placeholder="Cantidad mínima"></div>
                </div>
              </form>
            </div>

            <hr>
            <div class="table-responsive">
              <table class="table">
                <thead><tr><th>Nombre</th><th>Precio</th><th>Promo</th><th>Receta</th></tr></thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                  <tr>
                    <td><?= h($p['name']) ?></td>
                    <td><?= number_format($p['price'],2) ?></td>
                    <td><?= $p['has_promo'] ? 'Sí' : 'No' ?></td>
                    <td>
                      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#rec_<?= $p['id'] ?>">Ver / Añadir</button>
                      <div class="collapse mt-2" id="rec_<?= $p['id'] ?>">
                        <!-- form de receta ahora usa AJAX -->
                        <form class="add-recipe-form" data-product-id="<?= $p['id'] ?>">
                          <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                          <div class="row g-2">
                            <div class="col-md-6">
                              <select name="material_id" class="form-select">
                                <?php foreach($materials as $m): ?>
                                  <option value="<?= $m['id'] ?>"><?= h($m['name']) ?> (<?= h($m['unit']) ?>)</option>
                                <?php endforeach; ?>
                              </select>
                            </div>
                            <div class="col-md-4"><input name="quantity" type="number" step="0.01" class="form-control" placeholder="Cantidad"></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Añadir</button></div>
                          </div>
                        </form>
                        <div class="mt-2">
                          <strong>Receta:</strong>
                          <ul id="recList_<?= $p['id'] ?>">
                            <?php
                            $stmt = $db->prepare('SELECT r.*, m.name, m.unit FROM product_recipe r JOIN materials m ON m.id = r.material_id WHERE r.product_id = ?');
                            $stmt->execute([$p['id']]);
                            $rec = $stmt->fetchAll();
                            foreach($rec as $r) {
                                echo '<li data-recipe-id="' . $r['id'] . '">'
                                  . h($r['name']) . ' - <span class="rec-qty">' . h($r['quantity']) . '</span> ' . h($r['unit'])
                                  . ' <button class="btn btn-sm btn-outline-secondary ms-2 btn-edit-recipe" data-rid="' . $r['id'] . '" data-qty="' . h($r['quantity']) . '">Editar</button>'
                                  . ' <button class="btn btn-sm btn-outline-danger ms-1 btn-delete-recipe" data-rid="' . $r['id'] . '">Eliminar</button>'
                                  . '</li>';
                            }
                            ?>
                          </ul>
                        </div>
                      </div>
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
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
<script>
$(function(){
  $('.add-recipe-form').on('submit', function(e){
    e.preventDefault();
    var form = $(this);
    var productId = form.data('product-id');
    var data = form.serialize() + '&add_recipe_ajax=1';
    $.post('', data, function(res){
      if (res && res.success) {
        var mat = res.material;
        var qty = res.quantity;
        var li = $('<li>').text(mat.name + ' - ' + qty + ' ' + mat.unit);
        $('#recList_' + productId).append(li);
        // mostrar aviso ligero
        var alert = $('<div class="alert alert-success alert-dismissible fade show mt-2" role="alert">Añadido a la receta<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>');
        form.closest('.collapse').prepend(alert);
        setTimeout(function(){ alert.alert('close'); }, 3000);
        form[0].reset();
      } else {
        var msg = (res && res.message) ? res.message : 'Error';
        var alert = $('<div class="alert alert-danger alert-dismissible fade show mt-2" role="alert">'+msg+'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>');
        form.closest('.collapse').prepend(alert);
        setTimeout(function(){ alert.alert('close'); }, 4000);
      }
    }, 'json').fail(function(){
      var alert = $('<div class="alert alert-danger alert-dismissible fade show mt-2" role="alert">Error de servidor<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>');
      form.closest('.collapse').prepend(alert);
      setTimeout(function(){ alert.alert('close'); }, 4000);
    });
  });
});

// handler para editar cantidad de receta
$(document).on('click', '.btn-edit-recipe', function(e){
    e.preventDefault();
    var btn = $(this);
    var rid = btn.data('rid');
    var current = parseFloat(btn.data('qty')) || 0;
    var val = prompt('Nueva cantidad:', current);
    if (val === null) return;
    val = parseFloat(val);
    if (isNaN(val) || val <= 0) { alert('Cantidad inválida'); return; }
    $.post('', {update_recipe_ajax:1, recipe_id: rid, quantity: val}, function(res){
        if (res && res.success) {
            btn.data('qty', res.quantity);
            $('li[data-recipe-id="'+rid+'"] .rec-qty').text(res.quantity);
            var alert = $('<div class="alert alert-success alert-dismissible fade show mt-2" role="alert">Receta actualizada<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>');
            btn.closest('.collapse').prepend(alert);
            setTimeout(function(){ alert.alert('close'); }, 3000);
        } else alert(res.message || 'Error');
    }, 'json').fail(function(){ alert('Error servidor'); });
});

// handler eliminar
$(document).on('click', '.btn-delete-recipe', function(e){
    e.preventDefault();
    if (!confirm('Eliminar este item de la receta?')) return;
    var btn = $(this);
    var rid = btn.data('rid');
    $.post('', {delete_recipe_ajax:1, recipe_id: rid}, function(res){
        if (res && res.success) {
            $('li[data-recipe-id="'+rid+'"]').remove();
            var alert = $('<div class="alert alert-success alert-dismissible fade show mt-2" role="alert">Item eliminado<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>');
            btn.closest('.collapse').prepend(alert);
            setTimeout(function(){ alert.alert('close'); }, 3000);
        } else alert('Error');
    }, 'json').fail(function(){ alert('Error servidor'); });
});
</script>
</body>
</html>