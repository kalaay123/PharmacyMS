<?php
/** dashboard/customers.php - Customer CRUD (all roles) */
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pageTitle = 'Customers Management';
$active    = 'customers';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['full_name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');    $addr = trim($_POST['address'] ?? '');
        $err = [];
        if (!preg_match("/^[\p{L} '.-]{2,100}$/u", $name)) { $err[] = 'Enter a valid full name.'; }
        if (!preg_match('/^[0-9+]{7,15}$/', $phone))        { $err[] = 'Phone must be 7–15 digits.'; }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $err[] = 'Invalid email address.'; }
        if ($err) { flash('danger', implode(' ', $err)); }
        elseif ($id) {
            $pdo->prepare('UPDATE customers SET full_name=?, phone=?, email=?, address=? WHERE id=?')->execute([$name, $phone, $email ?: null, $addr, $id]);
            flash('success', 'Customer updated.');
        } else {
            $pdo->prepare('INSERT INTO customers (full_name, phone, email, address) VALUES (?,?,?,?)')->execute([$name, $phone, $email ?: null, $addr]);
            flash('success', 'Customer added.');
        }
    } elseif ($action === 'delete') {
        require_role(['admin', 'pharmacist']);
        $pdo->prepare('DELETE FROM customers WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Customer deleted.');
    }
    redirect('customers.php');
}

$items = $pdo->query(
    'SELECT c.*, COUNT(s.id) AS orders, COALESCE(SUM(s.total),0) AS spent
     FROM customers c LEFT JOIN sales s ON s.customer_id = c.id GROUP BY c.id ORDER BY c.full_name'
)->fetchAll();
$canDelete = has_role(['admin', 'pharmacist']);
require_once __DIR__ . '/../includes/dash_header.php';
?>
<div class="card">
  <div class="card-head">
    <h3>All customers (<?= count($items) ?>)</h3>
    <div class="toolbar">
      <input class="form-control table-search" data-table="#tbl" placeholder="🔍 Search…">
      <button class="btn btn-grad js-add" data-page-action data-open="formModal" data-title="Add customer">+ Add customer</button>
    </div>
  </div>
  <div class="table-wrap"><table id="tbl">
    <thead><tr><th>#</th><th>Customer</th><th>Phone</th><th>Email</th><th>Orders</th><th>Total spent</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><div class="cell-user"><div class="avatar"><?= e(initials($r['full_name'])) ?></div><div><b><?= e($r['full_name']) ?></b><small><?= e($r['address']) ?></small></div></div></td>
        <td><?= e($r['phone']) ?></td><td><?= e($r['email']) ?></td>
        <td><span class="badge badge-purple"><?= (int)$r['orders'] ?></span></td><td><b><?= money($r['spent']) ?></b></td>
        <td><div class="actions">
          <button class="ibtn ibtn-blue js-edit" data-open="formModal" data-title="Edit customer" data-item='<?= e(json_encode($r)) ?>'><?= icon('edit', 16) ?></button>
          <?php if ($canDelete): ?>
          <form method="post" data-confirm="Delete this customer?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="ibtn ibtn-red"><?= icon('trash', 16) ?></button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="modal" id="formModal"><div class="modal-box">
  <form method="post">
    <div class="modal-head"><h3 class="modal-title">Add customer</h3><button type="button" class="modal-x" data-close>✕</button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
      <div class="form-group"><label>Full name</label><input class="form-control" name="full_name" required></div>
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
