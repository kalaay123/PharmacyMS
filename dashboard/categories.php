<?php
/** dashboard/categories.php - Category CRUD (insert, select, update, delete) */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role(['admin', 'pharmacist']);
$pageTitle = 'Categories Management';
$active    = 'categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '') ?: '💊';
        $err  = [];
        if (strlen($name) < 2 || strlen($name) > 80) { $err[] = 'Category name must be 2–80 characters.'; }
        if (mb_strlen($icon) > 4)                     { $err[] = 'Icon must be a single emoji.'; }
        $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?');
        $st->execute([$name, $id]);
        if ($st->fetchColumn() > 0) { $err[] = 'That category already exists.'; }
        if ($err) { flash('danger', implode(' ', $err)); }
        elseif ($id) {                                                          // UPDATE
            $pdo->prepare('UPDATE categories SET name=?, description=?, icon=? WHERE id=?')->execute([$name, $desc, $icon, $id]);
            flash('success', 'Category updated.');
        } else {                                                                // INSERT
            $pdo->prepare('INSERT INTO categories (name, description, icon) VALUES (?,?,?)')->execute([$name, $desc, $icon]);
            flash('success', 'Category added.');
        }
    } elseif ($action === 'delete') {                                           // DELETE
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Category deleted.');
    }
    redirect('categories.php');
}

// SELECT
$items = $pdo->query(
    'SELECT c.*, COUNT(m.id) AS total FROM categories c LEFT JOIN medicines m ON m.category_id = c.id GROUP BY c.id ORDER BY c.name'
)->fetchAll();

require_once __DIR__ . '/../includes/dash_header.php';
?>
<div class="card">
  <div class="card-head">
    <h3>All categories (<?= count($items) ?>)</h3>
    <div class="toolbar">
      <input class="form-control table-search" data-table="#tbl" placeholder="🔍 Search…">
      <button class="btn btn-grad js-add" data-page-action data-open="formModal" data-title="Add category">+ Add category</button>
    </div>
  </div>
  <div class="table-wrap"><table id="tbl">
    <thead><tr><th>#</th><th>Category</th><th>Description</th><th>Medicines</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><div class="cell-user"><div class="thumb"><?= e($r['icon']) ?></div><b><?= e($r['name']) ?></b></div></td>
        <td><?= e($r['description']) ?></td>
        <td><span class="badge badge-info"><?= (int)$r['total'] ?></span></td>
        <td><div class="actions">
          <button class="ibtn ibtn-blue js-edit" data-open="formModal" data-title="Edit category" data-item='<?= e(json_encode($r)) ?>'><?= icon('edit', 16) ?></button>
          <form method="post" data-confirm="Delete this category? Its medicines will become uncategorised.">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="ibtn ibtn-red"><?= icon('trash', 16) ?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="modal" id="formModal"><div class="modal-box">
  <form method="post">
    <div class="modal-head"><h3 class="modal-title">Add category</h3><button type="button" class="modal-x" data-close>✕</button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
      <div class="form-row">
        <div class="form-group"><label>Name</label><input class="form-control" name="name" required minlength="2" maxlength="80"></div>
        <div class="form-group"><label>Icon (emoji)</label><input class="form-control" name="icon" maxlength="4" placeholder="💊"></div>
      </div>
      <div class="form-group"><label>Description</label><textarea class="form-control" name="description" maxlength="255"></textarea></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-light" data-close>Cancel</button><button class="btn btn-grad">Save</button></div>
  </form>
</div></div>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
