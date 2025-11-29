<?php
require_once __DIR__ . '/../auth.php';
require_login();
require_once __DIR__ . '/../config.php';
$db = get_db();
$errors = [];
// obtener productos y caja abierta
$products = $db->query('SELECT * FROM products ORDER BY name')->fetchAll();
$open_cash = $db->query("SELECT * FROM cash_register WHERE status='open' ORDER BY opened_at DESC LIMIT 1")->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // crear venta
    if (!$open_cash) $errors[] = 'No hay caja abierta.';
    $items = $_POST['items'] ?? [];
    $payment_method = $_POST['payment_method'] ?? 'efectivo';
    if (!$items) $errors[] = 'Agregar al menos un ítem.';

    if (!$errors) {
        $total = 0.0;
        // calcular total y aplicar promoción
        foreach ($items as $it) {
            $pid = intval($it['product_id']);
            $qty = intval($it['quantity']);
            $stmt = $db->prepare('SELECT * FROM products WHERE id = ?'); $stmt->execute([$pid]); $p = $stmt->fetch();
            if (!$p) continue;
            $price = $p['price'];
            if ($p['has_promo'] && $p['promo_min_qty']>0 && $qty >= $p['promo_min_qty']) $price = $p['promo_price'];
            $total += $price * $qty;
        }
        // insertar venta
        $stmt = $db->prepare('INSERT INTO sales (cash_register_id, user_id, total, payment_method, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $status = ($payment_method === 'pendiente') ? 'pending' : 'paid';
        $stmt->execute([$open_cash['id'], $_SESSION['user_id'], $total, $payment_method, $status]);
        $sale_id = $db->lastInsertId();
        // items & descontar stock usando receta
        foreach ($items as $it) {
            $pid = intval($it['product_id']);
            $qty = intval($it['quantity']);
            $stmt = $db->prepare('SELECT * FROM products WHERE id = ?'); $stmt->execute([$pid]); $p = $stmt->fetch();
            if (!$p) continue;
            $price = $p['price'];
            if ($p['has_promo'] && $p['promo_min_qty']>0 && $qty >= $p['promo_min_qty']) $price = $p['promo_price'];
            $stmt = $db->prepare('INSERT INTO sales_items (sale_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            $stmt->execute([$sale_id, $pid, $qty, $price]);
            // descontar materias primas
            $stmt = $db->prepare('SELECT * FROM product_recipe WHERE product_id = ?'); $stmt->execute([$pid]);
            $recipes = $stmt->fetchAll();
            foreach ($recipes as $r) {
                $consume = $r['quantity'] * $qty;
                $stmt2 = $db->prepare('UPDATE materials SET stock = stock - ? WHERE id = ?');
                $stmt2->execute([$consume, $r['material_id']]);
            }
        }
        // redirigir a comprobante
        redirect(BASE_URL . '/pages/ventas.php?sale=' . $sale_id);
    }
}
// cargar ventas recientes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['collect_pending'])) {
    $sale_id = intval($_POST['sale_id']);
    $method = in_array($_POST['method'] ?? '', ['efectivo','transferencia']) ? $_POST['method'] : 'efectivo';
    $user_id = !empty($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $stmt = $db->prepare('UPDATE sales SET payment_method = ?, status = ?, paid_at = NOW(), user_id = ? WHERE id = ?');
    $stmt->execute([$method, 'paid', $user_id, $sale_id]);
}

$recent_sales = $db->query('SELECT s.*, u.username FROM sales s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.created_at DESC LIMIT 50')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ventas - Grocery POS</title>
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
        <h5>Ventas</h5>
        <?php if (!$open_cash): ?>
          <div class="alert alert-warning">No hay caja abierta. Abrir caja en la sección Caja.</div>
        <?php endif; ?>

        <div class="row g-3">
          <div class="col-lg-8">
            <div class="card p-3">
              <h6>Productos disponibles</h6>
              <div class="row g-2" id="productCards">
                <?php foreach($products as $p): ?>
                  <div class="col-6 col-md-4 col-lg-3">
                    <div class="product-card" style="cursor:pointer;"
                          data-id="<?= $p['id'] ?>"
                          data-price="<?= $p['price'] ?>"
                          data-name="<?= h($p['name']) ?>"
                          data-haspromo="<?= $p['has_promo'] ?>"
                          data-promoprice="<?= $p['promo_price'] ?>"
                          data-promomin="<?= $p['promo_min_qty'] ?>"
                          onclick="addProductFromCard(this)">
                      <div class="d-flex justify-content-between align-items-start">
                        <div>
                          <div class="name"><?= h($p['name']) ?></div>
                          <div class="small text-muted"><?= number_format($p['price'],2) ?> <span class="price ms-2"><?= number_format($p['price'],2) ?></span></div>
                        </div>
                        <div class="text-end">
                          <?php if ($p['has_promo']): ?>
                            <div class="badge-promo">Promo</div>
                          <?php else: ?>
                            <div class="badge bg-primary">+</div>
                          <?php endif; ?>
                        </div>
                      </div>
                     </div>
                   </div>
                 <?php endforeach; ?>
              </div>
            </div>

            <div class="card p-3 mt-3">
              <h6>Ticket</h6>
              <form method="post" id="saleForm">
                <input type="hidden" name="payment_method" id="payment_method_input" value="efectivo">
                <div id="itemsList" class="mb-3"></div>

                <div class="d-flex gap-2 align-items-center">
                  <label class="mb-0">Método de pago</label>
                  <select id="payment_method" class="form-select w-auto" name="payment_method">
                    <option value="efectivo">Efectivo</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="pendiente">Pendiente</option>
                  </select>
                  <div class="ms-auto"><strong>Total: <span id="totalLabel">0.00</span></strong></div>
                </div>

                <div class="mt-3 d-flex justify-content-end">
                  <button type="button" id="registerSale" class="btn btn-success">Registrar venta</button>
                </div>
              </form>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card p-3">
              <h6>Ventas recientes</h6>
              <div class="table-responsive">
                <table class="table">
                  <thead><tr><th>#</th><th>Total</th><th>Método</th><th>Usuario</th></tr></thead>
                  <tbody>
                    <?php foreach($recent_sales as $s): ?>
                      <tr>
                        <td><?= $s['id'] ?></td>
                        <td><?= number_format($s['total'],2) ?></td>
                        <td>
                          <?= ($s['status'] === 'pending') ? '<span class="badge bg-warning text-dark">Pendiente</span>' : h($s['payment_method']) ?>
                        </td>
                        <td><?= h($s['username']) ?></td>
                        <td>
                          <?php if ($s['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-primary" data-sale-id="<?= $s['id'] ?>" data-total="<?= $s['total'] ?>" onclick="openCollectModal(this)">Cobrar</button>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <?php if (isset($_GET['sale'])): $sale_id = intval($_GET['sale']); $stmt = $db->prepare('SELECT * FROM sales WHERE id = ?'); $stmt->execute([$sale_id]); $sale = $stmt->fetch(); ?>
              <div class="card p-2 mt-3">
                <h6>Comprobante #<?= $sale['id'] ?></h6>
                <div id="ticket_<?= $sale['id'] ?>" class="p-2">
                  <strong>Grocery POS</strong>
                  <div>Venta: <?= $sale['id'] ?></div>
                  <div>Monto: <?= number_format($sale['total'],2) ?></div>
                  <div>Método: <?= h($sale['payment_method']) ?></div>
                  <div>Fecha: <?= h($sale['created_at']) ?></div>
                </div>
                <button class="btn btn-sm btn-outline-secondary mt-2" onclick="printTicket('#ticket_<?= $sale['id'] ?>')">Imprimir comprobante</button>
              </div>
            <?php endif; ?>

          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- Modal para monto abonado -->
<div class="modal fade" id="paidModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Monto abonado</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><input id="paidAmount" type="number" step="0.01" class="form-control" placeholder="Ingrese monto recibido"></div>
        <div id="changeInfo" class="small text-muted"></div>
      </div>
      <div class="modal-footer">
        <button type="button" id="confirmPayment" class="btn btn-primary">Confirmar y registrar</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal para cobrar venta pendiente -->
<div class="modal fade" id="collectModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="sale_id" id="collect_sale_id">
        <div class="modal-header"><h5 class="modal-title">Cobrar venta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label>Método de pago</label>
            <select name="method" id="collect_method" class="form-select">
              <option value="efectivo">Efectivo</option>
              <option value="transferencia">Transferencia</option>
            </select>
          </div>
          <div class="mb-2" id="collect_paid_wrapper">
            <label>Monto recibido</label>
            <input type="number" step="0.01" name="paid_amount" id="collect_paid" class="form-control" placeholder="Ingrese monto recibido">
            <div id="collect_change" class="small text-muted mt-1"></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="collect_pending" class="btn btn-primary">Registrar cobro</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
<script>
let items = []; // {id,name,basePrice,qty,has_promo,promo_price,promo_min_qty}
function recalc(){
  let total = 0;
  const el = document.getElementById('itemsList'); el.innerHTML = '';
  items.forEach((it, idx)=>{
    // aplicar precio promocional si corresponde
    const unitPrice = (it.has_promo && it.qty >= (it.promo_min_qty||0)) ? parseFloat(it.promo_price) : parseFloat(it.basePrice);
    total += unitPrice * it.qty;
    const row = document.createElement('div'); row.className='d-flex gap-2 align-items-center mb-2';
    row.innerHTML = `
      <div class="flex-grow-1">
        <div>${it.name}</div>
        <div class="small text-muted">Unit: ${unitPrice.toFixed(2)}${(it.has_promo ? ' (promo applied when qty &ge; '+it.promo_min_qty+')' : '')}</div>
      </div>
      <div class="d-flex align-items-center">
        <button class="btn btn-sm btn-outline-secondary me-1" onclick="changeQty(${idx}, -1)">-</button>
        <input type="number" min="1" value="${it.qty}" onchange="setQty(${idx}, this.value)" style="width:60px;" class="form-control form-control-sm me-1">
        <div class="me-2">${(unitPrice*it.qty).toFixed(2)}</div>
        <button class="btn btn-sm btn-outline-danger" onclick="removeItem(${idx})">Eliminar</button>
      </div>
    `;
    el.appendChild(row);
  });
  document.getElementById('totalLabel').innerText = total.toFixed(2);
}
function addProductFromCard(node){
  const id = parseInt(node.dataset.id);
  const basePrice = parseFloat(node.dataset.price);
  const name = node.dataset.name;
  const has_promo = node.dataset.haspromo == '1' || node.dataset.haspromo == 'true' || node.dataset.haspromo == '<?= 1 ?>' ? true : false;
  const promo_price = node.dataset.promoprice || 0;
  const promo_min = parseInt(node.dataset.promomin) || 0;
  const found = items.find(i=>i.id===id);
  if (found) { found.qty += 1; } else { items.push({id:id,name:name,basePrice:basePrice,qty:1,has_promo:has_promo,promo_price:promo_price,promo_min_qty:promo_min}); }
   recalc();
 }
 function changeQty(idx, delta){
  if (items[idx].qty + delta <= 0) { // si disminuye por debajo de 1, eliminar
    removeItem(idx); return;
  }
  items[idx].qty = Math.max(1, items[idx].qty + delta);
   recalc();
 }
 function setQty(idx, v){ items[idx].qty = Math.max(1, parseInt(v)||1); recalc(); }
 function removeItem(idx){ items.splice(idx,1); recalc(); }

// manejar registro de venta
$('#registerSale').on('click', function(){
  if (items.length === 0) { alert('Agregar al menos un ítem'); return; }
  const payment = $('#payment_method').val();
  if (payment === 'efectivo') {
    // mostrar modal para monto
    new bootstrap.Modal(document.getElementById('paidModal')).show();
  } else {
    submitSale();
  }
});

// calcular cambio cuando ingresa monto
$('#paidAmount').on('input', function(){
  const paid = parseFloat(this.value) || 0;
  const total = parseFloat(document.getElementById('totalLabel').innerText) || 0;
  const change = paid - total;
  const info = document.getElementById('changeInfo');
  if (change < 0) {
    info.innerText = 'Monto insuficiente. Falta ' + Math.abs(change).toFixed(2);
  } else {
    info.innerText = 'Cambio: ' + change.toFixed(2);
  }
});

$('#confirmPayment').on('click', function(){
  const paid = parseFloat($('#paidAmount').val()) || 0;
  const total = parseFloat(document.getElementById('totalLabel').innerText) || 0;
  if (paid < total) { alert('Monto recibido insuficiente'); return; }
  submitSale(paid);
});

function submitSale(paidAmount){
  const form = document.getElementById('saleForm');
  // limpiar inputs previos
  $(form).find('input[name^="items"]').remove();
  $(form).find('input[name="paid_amount"]').remove();
  items.forEach((it,i)=>{
    $('<input>').attr({type:'hidden',name:`items[${i}][product_id]`,value:it.id}).appendTo(form);
    $('<input>').attr({type:'hidden',name:`items[${i}][quantity]`,value:it.qty}).appendTo(form);
  });
  if (typeof paidAmount !== 'undefined') {
    $('<input>').attr({type:'hidden',name:'paid_amount',value:paidAmount}).appendTo(form);
  }
  form.submit();
}

// abrir modal para cobrar venta pendiente
function openCollectModal(btn){
  const saleId = btn.getAttribute('data-sale-id');
  const total = parseFloat(btn.getAttribute('data-total')) || 0;
  document.getElementById('collect_sale_id').value = saleId;
  document.getElementById('collect_paid').value = total.toFixed(2);
  document.getElementById('collect_paid').setAttribute('data-total', total.toFixed(2));
  document.getElementById('collect_change').innerText = '';
  // show modal
  new bootstrap.Modal(document.getElementById('collectModal')).show();
}

$('#collect_paid, #collect_method').on('input change', function(){
  const paid = parseFloat($('#collect_paid').val()) || 0;
  const total = parseFloat($('#collect_paid').attr('data-total')) || 0;
  const change = paid - total;
  if (change < 0) $('#collect_change').text('Monto insuficiente: falta ' + Math.abs(change).toFixed(2));
  else $('#collect_change').text('Cambio: ' + change.toFixed(2));
});

// asegurar que al enviar el form se incluya paid_amount (si corresponde)
$('#collectModal form').on('submit', function(e){
  const paid = parseFloat($('#collect_paid').val()) || 0;
  const total = parseFloat($('#collect_paid').attr('data-total')) || 0;
  if (paid < total) { e.preventDefault(); alert('Monto recibido insuficiente'); }
});
</script>
</body>
</html>