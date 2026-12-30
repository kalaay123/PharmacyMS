<?php
/** dashboard/suppliers.php - Supplier CRUD */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role(['admin', 'pharmacist']);
$pageTitle = 'Suppliers Management';
$active    = 'suppliers';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $f  = ['name', 'contact_person', 'phone', 'email', 'address'];
        $d  = [];
        foreach ($f as $k) { $d[$k] = trim($_POST[$k] ?? ''); }
        $err = [];
        if (strlen($d['name']) < 2)                          { $err[] = 'Supplier name is required.'; }
        if (!preg_match('/^[0-9+]{7,15}$/', $d['phone']))    { $err[] = 'Phone must be 7–15 digits.'; }
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { $err[] = 'Invalid email address.'; }
        if ($err) { flash('danger', implode(' ', $err)); }
        elseif ($id) {
            $pdo->prepare('UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=? WHERE id=?')
                ->execute([$d['name'], $d['contact_person'], $d['phone'], $d['email'] ?: null, $d['address'], $id]);
            flash('success', 'Supplier updated.');
        } else {
            $pdo->prepare('INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?,?,?,?,?)')
                ->execute([$d['name'], $d['contact_person'], $d['phone'], $d['email'] ?: null, $d['address']]);
            flash('success', 'Supplier added.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM suppliers WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Supplier deleted.');
    }
    redirect('suppliers.php');
}

$items = $pdo->query('SELECT s.*, COUNT(m.id) AS total FROM suppliers s LEFT JOIN medicines m ON m.supplier_id = s.id GROUP BY s.id ORDER BY s.name')->fetchAll();
require_once __DIR__ . '/../includes/dash_header.php';
?>
<div class="card">
  <div class="card-head">
    <h3>All suppliers (<?= count($items) ?>)</h3>
    <div class="toolbar">
      <input class="form-control table-search" data-table="#tbl" placeholder="🔍 Search…">
      <button class="btn btn-grad js-add" data-page-action data-open="formModal" data-title="Add supplier">+ Add supplier</button>
    </div>
  </div>
  <div class="table-wrap"><table id="tbl">
    <thead><tr><th>#</th><th>Supplier</th><th>Contact</th><th>Phone</th><th>Email</th><th>Products</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><div class="cell-user"><div class="thumb">🚚</div><div><b><?= e($r['name']) ?></b><small><?= e($r['address']) ?></small></div></div></td>
        <td><?= e($r['contact_person']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['email']) ?></td>
        <td><span class="badge badge-info"><?= (int)$r['total'] ?></span></td>
        <td><div class="actions">
          <button class="ibtn ibtn-blue js-edit" data-open="formModal" data-title="Edit supplier" data-item='<?= e(json_encode($r)) ?>'><?= icon('edit', 16) ?></button>
          <form method="post" data-confirm="Delete this supplier?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="ibtn ibtn-red"><?= icon('trash', 16) ?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="modal" id="formModal"><div class="modal-box">
  <form method="post">
    <div class="modal-head"><h3 class="modal-title">Add supplier</h3><button type="button" class="modal-x" data-close>✕</button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
      <div class="form-row">
        <div class="form-group"><label>Company name</label><input class="form-control" name="name" required></div>
        <div class="form-group"><label>Contact person</label><input class="form-control" name="contact_person"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Phone</label><input class="form-control" name="phone" pattern="[0-9+]{7,15}" required></div>
        <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email"></div>
      </div>
      <div class="form-group"><label>Address</label><input class="form-control" name="address"></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-light" data-close>Cancel</button><button class="btn btn-grad">Save</button></div>
  </form>
</div></div>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
