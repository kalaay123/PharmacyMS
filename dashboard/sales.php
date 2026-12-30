<?php
/** dashboard/sales.php - Point of sale: create sale (insert), invoice (select), edit (update), delete (restores stock) */
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pageTitle = 'Sales Management';
$active    = 'sales';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {                                                 // INSERT sale + items
        $customer = (int)($_POST['customer_id'] ?? 0) ?: null;
        $payment  = in_array($_POST['payment_method'] ?? '', ['Cash', 'EVC Plus', 'Card'], true) ? $_POST['payment_method'] : 'Cash';
        $ids  = $_POST['medicine_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];

        // merge duplicate medicines
        $lines = [];
        foreach ($ids as $i => $mid) {
            $mid = (int)$mid; $q = (int)($qtys[$i] ?? 0);
            if ($mid > 0 && $q > 0) { $lines[$mid] = ($lines[$mid] ?? 0) + $q; }
        }
        if (!$lines) {
            flash('danger', 'Add at least one medicine with a valid quantity.');
            redirect('sales.php');
        }
        try {
            $pdo->beginTransaction();
            $total = 0; $items = [];
            foreach ($lines as $mid => $q) {
                $st = $pdo->prepare('SELECT * FROM medicines WHERE id = ? FOR UPDATE');
                $st->execute([$mid]);
                $m = $st->fetch();
                if (!$m)                                         { throw new Exception('Medicine not found.'); }
                if (strtotime($m['expiry_date']) < strtotime('today')) { throw new Exception($m['name'] . ' is expired and cannot be sold.'); }
                if ($m['quantity'] < $q)                         { throw new Exception('Only ' . $m['quantity'] . ' of ' . $m['name'] . ' left in stock.'); }
                $sub = $m['price'] * $q; $total += $sub;
                $items[] = [$m, $q, $sub];
            }
            $invoice = 'INV-' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO sales (invoice_no, customer_id, user_id, total, payment_method) VALUES (?,?,?,?,?)')
                ->execute([$invoice, $customer, $_SESSION['user_id'], $total, $payment]);
            $saleId = (int)$pdo->lastInsertId();
            foreach ($items as [$m, $q, $sub]) {
                $pdo->prepare('INSERT INTO sale_items (sale_id, medicine_id, medicine_name, quantity, unit_price, subtotal) VALUES (?,?,?,?,?,?)')
                    ->execute([$saleId, $m['id'], $m['name'], $q, $m['price'], $sub]);
                $pdo->prepare('UPDATE medicines SET quantity = quantity - ? WHERE id = ?')->execute([$q, $m['id']]);
            }
            $pdo->commit();
            flash('success', "Sale $invoice completed – total " . money($total));
            redirect('sales.php?view=' . $saleId . (isset($_POST['print']) ? '&print=1' : ''));
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash('danger', $ex->getMessage());
            redirect('sales.php');
        }
    } elseif ($action === 'update') {                                           // UPDATE customer / payment
        $id = (int)($_POST['id'] ?? 0);
        $customer = (int)($_POST['customer_id'] ?? 0) ?: null;
        $payment  = in_array($_POST['payment_method'] ?? '', ['Cash', 'EVC Plus', 'Card'], true) ? $_POST['payment_method'] : 'Cash';
        $pdo->prepare('UPDATE sales SET customer_id=?, payment_method=? WHERE id=?')->execute([$customer, $payment, $id]);
        flash('success', 'Sale updated.');
    } elseif ($action === 'delete') {                                           // DELETE (admin/pharmacist) + restore stock
        require_role(['admin', 'pharmacist']);
        $id = (int)($_POST['id'] ?? 0);
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT medicine_id, quantity FROM sale_items WHERE sale_id = ?');
        $st->execute([$id]);
        foreach ($st->fetchAll() as $it) {
            if ($it['medicine_id']) {
                $pdo->prepare('UPDATE medicines SET quantity = quantity + ? WHERE id = ?')->execute([$it['quantity'], $it['medicine_id']]);
            }
        }
        $pdo->prepare('DELETE FROM sales WHERE id = ?')->execute([$id]);
        $pdo->commit();
        flash('success', 'Sale deleted and stock restored.');
    }
    redirect('sales.php');
}

// SELECT
$sales = $pdo->query(
    'SELECT s.*, c.full_name, u.first_name AS cashier FROM sales s
     LEFT JOIN customers c ON c.id = s.customer_id LEFT JOIN users u ON u.id = s.user_id ORDER BY s.sale_date DESC'
)->fetchAll();
$customers = $pdo->query('SELECT id, full_name FROM customers ORDER BY full_name')->fetchAll();
$meds = $pdo->query('SELECT id, name, price, quantity FROM medicines WHERE quantity > 0 AND expiry_date >= CURDATE() ORDER BY name')->fetchAll();

$invoice = null; $invItems = [];
if (isset($_GET['view'])) {
    $st = $pdo->prepare('SELECT s.*, c.full_name, c.phone, u.first_name, u.last_name FROM sales s
                         LEFT JOIN customers c ON c.id = s.customer_id LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ?');
    $st->execute([(int)$_GET['view']]);
    $invoice = $st->fetch();
    if ($invoice) {
        $st = $pdo->prepare('SELECT * FROM sale_items WHERE sale_id = ?');
        $st->execute([$invoice['id']]);
        $invItems = $st->fetchAll();
    }
}
$canDelete = has_role(['admin', 'pharmacist']);
require_once __DIR__ . '/../includes/dash_header.php';
?>
<?php if ($invoice): ?>
<div class="card" id="invoice">
  <div class="card-head no-print"><h3>🧾 Invoice</h3>
    <div class="toolbar"><button class="btn btn-light" onclick="window.print()">🖨 Print</button><a class="btn btn-light" href="sales.php">Close</a></div></div>
  <div class="invoice-head">
    <div><div class="brand"><div class="brand-logo">⚕️</div><div><b>PharmaCare</b><small>Pharmacy Management System</small></div></div></div>
    <div class="invoice-meta">
      <p><b>Invoice:</b> <?= e($invoice['invoice_no']) ?></p>
      <p><b>Date:</b> <?= e(date('d M Y, H:i', strtotime($invoice['sale_date']))) ?></p>
      <p><b>Customer:</b> <?= e($invoice['full_name'] ?? 'Walk-in') ?></p>
      <p><b>Served by:</b> <?= e(trim(($invoice['first_name'] ?? '') . ' ' . ($invoice['last_name'] ?? ''))) ?></p>
      <p><b>Payment:</b> <?= e($invoice['payment_method']) ?></p>
    </div>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>Medicine</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($invItems as $it): ?>
      <tr><td><?= e($it['medicine_name']) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= money($it['unit_price']) ?></td><td><b><?= money($it['subtotal']) ?></b></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <div class="sale-total"><span>Total</span><span><?= money($invoice['total']) ?></span></div>
</div>
<?php endif; ?>

<div class="pos-grid no-print">
  <div class="card pos-img"><img src="../assets/img/scanner.jpg" alt="Pharmacy counter"></div>
  <form class="card" method="post" id="posForm" style="margin:0">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="card-head" style="margin-bottom:14px">
      <h3 style="display:flex;align-items:center;gap:10px;color:#1d6fe0"><?= icon('cart', 24) ?> <span style="color:#0a1f5c">Sales Management</span></h3>
      <button type="button" class="btn btn-grad" id="posNew">New Sale</button>
    </div>
    <div class="pos-row">
      <div class="form-group"><label>Customer</label><select class="form-control" name="customer_id"><option value="">Walk-in customer</option>
        <?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Medicine</label><select class="form-control" id="posMed"><option value="">Select Medicine</option>
        <?php foreach ($meds as $m): ?><option value="<?= (int)$m['id'] ?>" data-name="<?= e($m['name']) ?>" data-price="<?= e($m['price']) ?>" data-stock="<?= (int)$m['quantity'] ?>"><?= e($m['name']) ?> (<?= (int)$m['quantity'] ?> left)</option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Quantity</label><input class="form-control" type="number" id="posQty" min="1" value="1"></div>
      <button type="button" class="btn btn-grad" id="posAdd">Add</button>
    </div>
    <div id="posErr" class="field-error" style="margin:-6px 0 10px"></div>
    <div class="table-wrap"><table>
      <thead><tr><th>#</th><th>Medicine</th><th>Price</th><th>Qty</th><th>Total</th><th>Action</th></tr></thead>
      <tbody id="posBody" data-trash="<?= e(icon('trash', 16)) ?>"></tbody></table></div>
    <div class="grand"><span>Grand Total:</span><b id="posTotal">$0.00</b></div>
    <div class="pos-actions">
      <select class="form-control" name="payment_method" style="width:150px"><option>Cash</option><option>EVC Plus</option><option>Card</option></select>
      <div style="display:flex;gap:10px"><button class="btn btn-light">Complete sale</button><button class="btn btn-grad" name="print" value="1"><?= icon('printer', 17) ?> Print Receipt</button></div>
    </div>
  </form>
</div>

<div class="card no-print">
  <div class="card-head">
    <h3>Sales history (<?= count($sales) ?>)</h3>
    <input class="form-control table-search" style="width:240px" data-table="#tbl" placeholder="Search invoice…">
  </div>
  <div class="table-wrap"><table id="tbl">
    <thead><tr><th>Invoice</th><th>Customer</th><th>Cashier</th><th>Payment</th><th>Total</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($sales as $r): ?>
      <tr>
        <td><b><?= e($r['invoice_no']) ?></b></td><td><?= e($r['full_name'] ?? 'Walk-in') ?></td><td><?= e($r['cashier']) ?></td>
        <td><span class="badge badge-info"><?= e($r['payment_method']) ?></span></td><td><b><?= money($r['total']) ?></b></td>
        <td><?= e(date('d M Y, H:i', strtotime($r['sale_date']))) ?></td>
        <td><div class="actions">
          <a class="btn btn-light btn-sm" href="sales.php?view=<?= (int)$r['id'] ?>">View</a>
          <button class="ibtn ibtn-blue js-edit" data-open="editSaleModal" data-title="Edit sale" data-item='<?= e(json_encode(['id' => $r['id'], 'customer_id' => $r['customer_id'], 'payment_method' => $r['payment_method']])) ?>'><?= icon('edit', 16) ?></button>
          <?php if ($canDelete): ?>
          <form method="post" data-confirm="Delete this sale? Stock will be restored.">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="ibtn ibtn-red"><?= icon('trash', 16) ?></button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<!-- Edit sale -->
<div class="modal" id="editSaleModal"><div class="modal-box" style="width:min(480px,100%)">
  <form method="post">
    <div class="modal-head"><h3 class="modal-title">Edit sale</h3><button type="button" class="modal-x" data-close>✕</button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id">
      <div class="form-group"><label>Customer</label><select class="form-control" name="customer_id"><option value="">Walk-in customer</option>
        <?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Payment method</label><select class="form-control" name="payment_method"><option>Cash</option><option>EVC Plus</option><option>Card</option></select></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-light" data-close>Cancel</button><button class="btn btn-grad">Save</button></div>
  </form>
</div></div>
<?php if ($invoice && isset($_GET['print'])): ?><script>window.addEventListener('load', function () { window.print(); });</script><?php endif; ?>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
