<?php
/** dashboard/users.php - User management (ADMIN ONLY): insert, select, update, delete */
require_once __DIR__ . '/../includes/functions.php';
require_login();
require_role(['admin']);
$pageTitle = 'Users Management';
$active    = 'users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {                                  // UPDATE (new users are added via register.php)
        $id = (int)($_POST['id'] ?? 0);
        $first = trim($_POST['first_name'] ?? ''); $last = trim($_POST['last_name'] ?? '');
        $sex = $_POST['sex'] ?? ''; $username = trim($_POST['username'] ?? '');
        $phone = trim($_POST['phone'] ?? ''); $email = trim($_POST['email'] ?? '');
        $type = $_POST['user_type'] ?? ''; $status = $_POST['user_status'] ?? '';
        $pass = $_POST['password'] ?? '';

        $err = [];
        if (!preg_match("/^[\p{L} '-]{2,50}$/u", $first) || !preg_match("/^[\p{L} '-]{2,50}$/u", $last)) { $err[] = 'Enter valid first and last names.'; }
        if (!in_array($sex, ['Male', 'Female'], true))                      { $err[] = 'Select sex.'; }
        if (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username))               { $err[] = 'Username must be 4–20 letters/numbers/underscore.'; }
        if (!preg_match('/^[0-9+]{7,15}$/', $phone))                        { $err[] = 'Invalid phone number.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))                     { $err[] = 'Invalid email.'; }
        if (!in_array($type, ['admin', 'pharmacist', 'cashier'], true))     { $err[] = 'Invalid user type.'; }
        if (!in_array($status, ['active', 'not active'], true))             { $err[] = 'Invalid status.'; }
        if ($pass !== '' && strlen($pass) < 6)                              { $err[] = 'New password must be 6+ characters.'; }
        if ($id === (int)$_SESSION['user_id'] && ($status !== 'active' || $type !== 'admin')) {
            $err[] = 'You cannot deactivate or demote your own account.';
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id <> ?');
        $st->execute([$username, $email, $id]);
        if ($st->fetchColumn() > 0) { $err[] = 'Username or email already used by another user.'; }

        $img = null;
        if (!$err) { $img = upload_image($_FILES['profile_picture'] ?? [], 'profiles', $upErr); if ($upErr) { $err[] = $upErr; } }

        if ($err) {
            flash('danger', implode(' ', $err));
        } elseif ($id) {
            $pdo->prepare('UPDATE users SET first_name=?, last_name=?, sex=?, username=?, phone=?, email=?, user_type=?, user_status=? WHERE id=?')
                ->execute([$first, $last, $sex, $username, $phone, $email, $type, $status, $id]);
            if ($pass !== '') {
                $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
            }
            if ($img) {
                $old = $pdo->prepare('SELECT profile_picture FROM users WHERE id = ?'); $old->execute([$id]);
                delete_upload($old->fetchColumn() ?: null, 'profiles');
                $pdo->prepare('UPDATE users SET profile_picture=? WHERE id=?')->execute([$img, $id]);
            }
            flash('success', 'User updated.');
        }
    } elseif ($action === 'delete') {                                           // DELETE
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            flash('danger', 'You cannot delete your own account.');
        } else {
            $old = $pdo->prepare('SELECT profile_picture FROM users WHERE id = ?'); $old->execute([$id]);
            delete_upload($old->fetchColumn() ?: null, 'profiles');
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            flash('success', 'User deleted.');
        }
    } elseif ($action === 'toggle') {                                           // quick activate / deactivate
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== (int)$_SESSION['user_id']) {
            $pdo->prepare("UPDATE users SET user_status = IF(user_status='active','not active','active') WHERE id = ?")->execute([$id]);
            flash('success', 'User status changed.');
        }
    }
    redirect('users.php');
}

$items = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
require_once __DIR__ . '/../includes/dash_header.php';
?>
<div class="card">
  <div class="card-head">
    <h3>System users (<?= count($items) ?>)</h3>
    <div class="toolbar">
      <input class="form-control table-search" data-table="#tbl" placeholder="🔍 Search users…">
      <a class="btn btn-grad" data-page-action href="../register.php">+ Register user</a>
    </div>
  </div>
  <div class="table-wrap"><table id="tbl">
    <thead><tr><th>ID</th><th>User</th><th>Username</th><th>Phone</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $r): $row = $r; unset($row['password'], $row['remember_token']); $self = (int)$r['id'] === (int)$_SESSION['user_id']; ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><div class="cell-user">
          <div class="avatar"><?php if ($u = avatar_url($r['profile_picture'], '../')): ?><img src="<?= e($u) ?>" alt=""><?php else: ?><?= e(initials($r['first_name'] . ' ' . $r['last_name'])) ?><?php endif; ?></div>
          <div><b><?= e($r['first_name'] . ' ' . $r['last_name']) ?></b><small><?= e($r['email']) ?></small></div></div></td>
        <td><?= e($r['username']) ?></td><td><?= e($r['phone']) ?></td>
        <td><span class="badge <?= $r['user_type'] === 'admin' ? 'badge-purple' : ($r['user_type'] === 'pharmacist' ? 'badge-info' : 'badge-muted') ?>"><?= e(ucfirst($r['user_type'])) ?></span></td>
        <td><span class="badge <?= $r['user_status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= e(ucfirst($r['user_status'])) ?></span></td>
        <td><div class="actions">
          <button class="ibtn ibtn-blue js-edit" data-open="formModal" data-title="Edit user" data-item='<?= e(json_encode($row)) ?>'><?= icon('edit', 16) ?></button>
          <?php if (!$self): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-warning btn-sm" title="Activate / deactivate"><?= $r['user_status'] === 'active' ? '⏸' : '▶' ?></button></form>
          <form method="post" data-confirm="Delete this user permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="ibtn ibtn-red"><?= icon('trash', 16) ?></button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="modal" id="formModal"><div class="modal-box lg">
  <form method="post" enctype="multipart/form-data">
    <div class="modal-head"><h3 class="modal-title">Edit user</h3><button type="button" class="modal-x" data-close>✕</button></div>
    <div class="modal-body">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
      <div class="form-row">
        <div class="form-group"><label>First name</label><input class="form-control" name="first_name" required></div>
        <div class="form-group"><label>Last name</label><input class="form-control" name="last_name" required></div>
      </div>
      <div class="form-row three">
        <div class="form-group"><label>Sex</label><select class="form-control" name="sex"><option>Male</option><option>Female</option></select></div>
        <div class="form-group"><label>Username</label><input class="form-control" name="username" pattern="[A-Za-z0-9_]{4,20}" required></div>
        <div class="form-group"><label>Phone</label><input class="form-control" name="phone" pattern="[0-9+]{7,15}" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
        <div class="form-group"><label>New password</label><input class="form-control" type="password" name="password" minlength="6" placeholder="Leave empty to keep current"></div>
      </div>
      <div class="form-row three">
        <div class="form-group"><label>User type</label><select class="form-control" name="user_type"><option value="admin">Admin</option><option value="pharmacist">Pharmacist</option><option value="cashier">Cashier</option></select></div>
        <div class="form-group"><label>Status</label><select class="form-control" name="user_status"><option value="active">Active</option><option value="not active">Not active</option></select></div>
        <div class="form-group"><label>Profile picture</label><input class="form-control" type="file" name="profile_picture" accept="image/*"></div>
      </div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-light" data-close>Cancel</button><button class="btn btn-grad">Save changes</button></div>
  </form>
</div></div>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
