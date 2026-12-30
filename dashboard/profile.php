<?php
/** dashboard/profile.php - Logged-in user edits own profile, picture and password */
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pageTitle = 'My Profile';
$active    = 'profile';
$uid = (int)$_SESSION['user_id'];

$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$uid]);
$me = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $first = trim($_POST['first_name'] ?? ''); $last = trim($_POST['last_name'] ?? '');
        $sex = $_POST['sex'] ?? ''; $phone = trim($_POST['phone'] ?? ''); $email = trim($_POST['email'] ?? '');
        $err = [];
        if (!preg_match("/^[\p{L} '-]{2,50}$/u", $first) || !preg_match("/^[\p{L} '-]{2,50}$/u", $last)) { $err[] = 'Enter valid names.'; }
        if (!in_array($sex, ['Male', 'Female'], true))     { $err[] = 'Select sex.'; }
        if (!preg_match('/^[0-9+]{7,15}$/', $phone))       { $err[] = 'Invalid phone number.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))    { $err[] = 'Invalid email.'; }
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?'); $c->execute([$email, $uid]);
        if ($c->fetchColumn() > 0) { $err[] = 'Email already used by another user.'; }
        $img = null;
        if (!$err) { $img = upload_image($_FILES['profile_picture'] ?? [], 'profiles', $upErr); if ($upErr) { $err[] = $upErr; } }

        if ($err) { flash('danger', implode(' ', $err)); }
        else {
            $pdo->prepare('UPDATE users SET first_name=?, last_name=?, sex=?, phone=?, email=? WHERE id=?')->execute([$first, $last, $sex, $phone, $email, $uid]);
            if ($img) {
                delete_upload($me['profile_picture'], 'profiles');
                $pdo->prepare('UPDATE users SET profile_picture=? WHERE id=?')->execute([$img, $uid]);
            }
            flash('success', 'Profile updated.');
        }
    } elseif ($action === 'password') {
        $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? ''; $conf = $_POST['confirm'] ?? '';
        if (!password_verify($cur, $me['password']))  { flash('danger', 'Current password is incorrect.'); }
        elseif (strlen($new) < 6)                     { flash('danger', 'New password must be at least 6 characters.'); }
        elseif ($new !== $conf)                       { flash('danger', 'New passwords do not match.'); }
        else {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed successfully.');
        }
    }
    redirect('profile.php');
}
require_once __DIR__ . '/../includes/dash_header.php';
?>
<div class="grid-2" style="grid-template-columns:1.4fr 1fr">
  <div class="card">
    <div class="card-head"><h3>👤 Personal information</h3><span class="badge badge-purple"><?= e(ucfirst($me['user_type'])) ?> • ID #<?= (int)$me['id'] ?></span></div>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="form-group">
        <div class="avatar-upload">
          <div class="avatar-preview" id="pv"><?php if ($u = avatar_url($me['profile_picture'], '../')): ?><img src="<?= e($u) ?>" alt=""><?php else: ?>👤<?php endif; ?></div>
          <input type="file" name="profile_picture" accept="image/*" data-preview="pv">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>First name</label><input class="form-control" name="first_name" value="<?= e($me['first_name']) ?>" required></div>
        <div class="form-group"><label>Last name</label><input class="form-control" name="last_name" value="<?= e($me['last_name']) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Username</label><input class="form-control" value="<?= e($me['username']) ?>" readonly></div>
        <div class="form-group"><label>Sex</label><select class="form-control" name="sex"><option <?= $me['sex'] === 'Male' ? 'selected' : '' ?>>Male</option><option <?= $me['sex'] === 'Female' ? 'selected' : '' ?>>Female</option></select></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Phone</label><input class="form-control" name="phone" value="<?= e($me['phone']) ?>" pattern="[0-9+]{7,15}" required></div>
        <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="<?= e($me['email']) ?>" required></div>
      </div>
      <button class="btn btn-grad">Save profile</button>
    </form>
  </div>
  <div class="card">
    <div class="card-head"><h3>🔑 Change password</h3></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="form-group"><label>Current password</label><input class="form-control" type="password" name="current" required></div>
      <div class="form-group"><label>New password</label><input class="form-control" type="password" name="new" minlength="6" required></div>
      <div class="form-group"><label>Confirm new password</label><input class="form-control" type="password" name="confirm" minlength="6" required></div>
      <button class="btn btn-grad">Update password</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
