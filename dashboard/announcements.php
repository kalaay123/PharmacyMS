<?php
/** dashboard/announcements.php - Website news CRUD (shown on the public home page) */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role(['admin', 'pharmacist']);
$pageTitle = 'Announcements';
$active    = 'announcements';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? '');
        $pub = (int)($_POST['is_published'] ?? 1) === 1 ? 1 : 0;
        if (strlen($title) < 3 || strlen($body) < 5) { flash('danger', 'Title (3+ chars) and message (5+ chars) are required.'); }
        elseif ($id) {
            $pdo->prepare('UPDATE announcements SET title=?, body=?, is_published=? WHERE id=?')->execute([$title, $body, $pub, $id]);
            flash('success', 'Announcement updated.');
        } else {
            $pdo->prepare('INSERT INTO announcements (title, body, is_published) VALUES (?,?,?)')->execute([$title, $body, $pub]);
            flash('success', 'Announcement published.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Announcement deleted.');
    }
    redirect('announcements.php');
}

$items = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll();
require_once __DIR__ . '/../includes/dash_header.php';
?>
<div class="card">
  <div class="card-head">
    <h3>Website announcements (<?= count($items) ?>)</h3>
    <button class="btn btn-grad js-add" data-page-action data-open="formModal" data-title="New announcement">+ New announcement</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Title</th><th>Message</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td><td><b><?= e($r['title']) ?></b></td>
        <td><?= e(mb_strimwidth($r['body'], 0, 70, '…')) ?></td>
        <td><span class="badge <?= $r['is_published'] ? 'badge-success' : 'badge-muted' ?>"><?= $r['is_published'] ? 'Published' : 'Hidden' ?></span></td>
        <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
        <td><div class="actions">
          <button class="ibtn ibtn-blue js-edit" data-open="formModal" data-title="Edit announcement" data-item='<?= e(json_encode($r)) ?>'><?= icon('edit', 16) ?></button>
          <form method="post" data-confirm="Delete this announcement?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="ibtn ibtn-red"><?= icon('trash', 16) ?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="modal" id="formModal"><div class="modal-box">
  <form method="post">
    <div class="modal-head"><h3 class="modal-title">New announcement</h3><button type="button" class="modal-x" data-close>✕</button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
      <div class="form-group"><label>Title</label><input class="form-control" name="title" required minlength="3" maxlength="150"></div>
      <div class="form-group"><label>Message</label><textarea class="form-control" name="body" required minlength="5"></textarea></div>
      <div class="form-group"><label>Visibility</label>
        <select class="form-control" name="is_published"><option value="1">Published on website</option><option value="0">Hidden</option></select></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-light" data-close>Cancel</button><button class="btn btn-grad">Save</button></div>
  </form>
</div></div>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
