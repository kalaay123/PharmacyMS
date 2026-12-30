<?php
/** dashboard/medicines.php - Medicine CRUD with image upload (cashiers have read-only access) */
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pageTitle = 'Medicines Management';
$active    = 'medicines';
$canManage = has_role(['admin', 'pharmacist']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_role(['admin', 'pharmacist']);
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $gen  = trim($_POST['generic_name'] ?? '');
        $cat  = (int)($_POST['category_id'] ?? 0) ?: null;
        $sup  = (int)($_POST['supplier_id'] ?? 0) ?: null;
        $desc = trim($_POST['description'] ?? '');
        $price = $_POST['price'] ?? '';
        $qty   = $_POST['quantity'] ?? '';
        $reo   = $_POST['reorder_level'] ?? '';
        $exp   = $_POST['expiry_date'] ?? '';

        $err = [];
        if (strlen($name) < 2 || strlen($name) > 100)         { $err[] = 'Medicine name must be 2–100 characters.'; }
        if (!is_numeric($price) || $price <= 0)               { $err[] = 'Price must be greater than 0.'; }
        if (!ctype_digit((string)$qty))                       { $err[] = 'Quantity must be a whole number (0 or more).'; }
        if (!ctype_digit((string)$reo))                       { $err[] = 'Reorder level must be a whole number.'; }
        $d = DateTime::createFromFormat('Y-m-d', $exp);
        if (!$d || $d->format('Y-m-d') !== $exp)              { $err[] = 'Enter a valid expiry date.'; }

        $img = null;
        if (!$err) {
            $img = upload_image($_FILES['image'] ?? [], 'medicines', $upErr);
            if ($upErr) { $err[] = $upErr; }
        }

        if ($err) {
            flash('danger', implode(' ', $err));
        } elseif ($id) {                                                            // UPDATE
            if ($img) {
                $old = $pdo->prepare('SELECT image FROM medicines WHERE id = ?'); $old->execute([$id]);
                delete_upload($old->fetchColumn() ?: null, 'medicines');
                $pdo->prepare('UPDATE medicines SET image=? WHERE id=?')->execute([$img, $id]);
            }
            $pdo->prepare('UPDATE medicines SET name=?, generic_name=?, category_id=?, supplier_id=?, description=?, price=?, quantity=?, reorder_level=?, expiry_date=? WHERE id=?')
                ->execute([$name, $gen, $cat, $sup, $desc, $price, $qty, $reo, $exp, $id]);
            flash('success', 'Medicine updated.');
        } else {                                                                    // INSERT
            $pdo->prepare('INSERT INTO medicines (name, generic_name, category_id, supplier_id, description, price, quantity, reorder_level, expiry_date, image) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$name, $gen, $cat, $sup, $desc, $price, $qty, $reo, $exp, $img]);
            flash('success', 'Medicine added.');
        }
    } elseif ($action === 'delete') {                                               // DELETE
        $id = (int)($_POST['id'] ?? 0);
        $old = $pdo->prepare('SELECT image FROM medicines WHERE id = ?'); $old->execute([$id]);
        delete_upload($old->fetchColumn() ?: null, 'medicines');
        $pdo->prepare('DELETE FROM medicines WHERE id = ?')->execute([$id]);
        flash('success', 'Medicine deleted.');
    }
    redirect('medicines.php');
}

// SELECT
$items = $pdo->query(
    'SELECT m.*, c.name AS category, c.icon, s.name AS supplier
     FROM medicines m LEFT JOIN categories c ON c.id = m.category_id LEFT JOIN suppliers s ON s.id = m.supplier_id
     ORDER BY m.name'
)->fetchAll();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$sups = $pdo->query('SELECT id, name FROM suppliers ORDER BY name')->fetchAll();
require_once __DIR__ . '/../includes/dash_header.php';
?>
<?php if ($canManage): ?><button class="btn btn-grad js-add" data-page-action data-open="formModal" data-title="Add medicine"><?= icon('plus', 16) ?> Add Medicine</button><?php endif; ?>
<div class="card">
  <div class="card-head"><h3>Medicine inventory (<?= count($items) ?>)</h3>
    <input class="form-control table-search" style="width:240px" data-table="#tbl" placeholder="Search medicine…"></div>
  <div class="table-wrap"><table id="tbl">
    <thead><tr><th>#</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><?php if ($canManage): ?><th>Action</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($items as $i => $r):
        $out = (int)$r['quantity'] <= 0;
        $low = !$out && $r['quantity'] <= $r['reorder_level'];
        $expired = strtotime($r['expiry_date']) < strtotime('today');
        $soon = !$expired && strtotime($r['expiry_date']) <= strtotime('+90 days');
    ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><div class="thumb"><?php if ($r['image']): ?><img src="../uploads/medicines/<?= e(rawurlencode($r['image'])) ?>" alt=""><?php else: ?><?= icon('pill', 22) ?><?php endif; ?></div></td>
        <td><b><?= e($r['name']) ?></b><br><small style="color:var(--muted)"><?= e($r['generic_name']) ?> • exp <?= e(date('d M Y', strtotime($r['expiry_date']))) ?><?= $expired ? ' (expired)' : ($soon ? ' (soon)' : '') ?></small></td>
        <td><?= e($r['category'] ?? '—') ?></td>
        <td><?= money($r['price']) ?></td>
        <td><?= (int)$r['quantity'] ?></td>
        <td><span class="badge <?= $out || $expired ? 'badge-danger' : ($low ? 'badge-warning' : 'badge-success') ?>"><?= $out ? 'Out of Stock' : ($expired ? 'Expired' : ($low ? 'Low Stock' : 'In Stock')) ?></span></td>
        <?php if ($canManage): ?>
        <td><div class="actions">
          <button class="ibtn ibtn-blue js-edit" data-open="formModal" data-title="Edit medicine" data-item='<?= e(json_encode($r)) ?>'><?= icon('edit', 16) ?></button>
          <form method="post" data-confirm="Delete this medicine?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="ibtn ibtn-red"><?= icon('trash', 16) ?></button></form>
        </div></td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<?php if ($canManage): ?>
<div class="modal" id="formModal"><div class="modal-box lg">
  <form method="post" enctype="multipart/form-data">
    <div class="modal-head"><h3 class="modal-title">Add medicine</h3><button type="button" class="modal-x" data-close>✕</button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
      <div class="form-row">
        <div class="form-group"><label>Medicine name</label><input class="form-control" name="name" required></div>
        <div class="form-group"><label>Generic name</label><input class="form-control" name="generic_name"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Category</label><select class="form-control" name="category_id"><option value="">— None —</option>
          <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Supplier</label><select class="form-control" name="supplier_id"><option value="">— None —</option>
          <?php foreach ($sups as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="form-row three">
        <div class="form-group"><label>Price ($)</label><input class="form-control" type="number" step="0.01" min="0.01" name="price" required></div>
        <div class="form-group"><label>Quantity</label><input class="form-control" type="number" min="0" name="quantity" required></div>
        <div class="form-group"><label>Reorder level</label><input class="form-control" type="number" min="0" name="reorder_level" value="10" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Expiry date</label><input class="form-control" type="date" name="expiry_date" required></div>
        <div class="form-group"><label>Image (optional)</label><input class="form-control" type="file" name="image" accept="image/*"></div>
      </div>
      <div class="form-group"><label>Description</label><textarea class="form-control" name="description"></textarea></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-light" data-close>Cancel</button><button class="btn btn-grad">Save medicine</button></div>
  </form>
</div></div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
