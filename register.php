<?php
/**
 * register.php - User registration page
 * Controls: auto ID, first name, last name, sex, username, password, phone, email,
 *           profile picture, user type, user status, reset and submit.
 * Public visitors are always saved as "not active" until the admin activates them.
 */
require_once __DIR__ . '/includes/functions.php';

$isAdmin = is_logged_in() && ($_SESSION['user_type'] ?? '') === 'admin';
$errors  = [];
$old     = ['first_name'=>'','last_name'=>'','sex'=>'','username'=>'','phone'=>'','email'=>'','user_type'=>'cashier','user_status'=>'not active'];

// Next auto ID (display only)
$nextId = (int)$pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM users')->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $v) { $old[$k] = trim($_POST[$k] ?? $v); }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // ---- Validation ----
    if (!preg_match("/^[\p{L} '-]{2,50}$/u", $old['first_name'])) { $errors[] = 'First name must be 2–50 letters.'; }
    if (!preg_match("/^[\p{L} '-]{2,50}$/u", $old['last_name']))  { $errors[] = 'Last name must be 2–50 letters.'; }
    if (!in_array($old['sex'], ['Male', 'Female'], true))        { $errors[] = 'Please select sex.'; }
    if (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $old['username']))  { $errors[] = 'Username must be 4–20 letters, numbers or underscore.'; }
    if (strlen($password) < 6)                                    { $errors[] = 'Password must be at least 6 characters.'; }
    if ($password !== $confirm)                                   { $errors[] = 'Passwords do not match.'; }
    if (!preg_match('/^[0-9+]{7,15}$/', $old['phone']))           { $errors[] = 'Phone must be 7–15 digits.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))        { $errors[] = 'Enter a valid email address.'; }

    // Only the admin may choose admin type / active status
    $type   = in_array($old['user_type'], ['pharmacist', 'cashier', 'admin'], true) ? $old['user_type'] : 'cashier';
    $status = $old['user_status'] === 'active' ? 'active' : 'not active';
    if (!$isAdmin) { $type = ($type === 'admin') ? 'cashier' : $type; $status = 'not active'; }

    if (!$errors) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $st->execute([$old['username'], $old['email']]);
        if ($st->fetchColumn() > 0) { $errors[] = 'Username or email is already registered.'; }
    }

    $photo = null;
    if (!$errors) {
        $photo = upload_image($_FILES['profile_picture'] ?? [], 'profiles', $uploadErr);
        if ($uploadErr) { $errors[] = $uploadErr; }
    }

    if (!$errors) {
        $pdo->prepare(
            'INSERT INTO users (first_name,last_name,sex,username,password,phone,email,profile_picture,user_type,user_status)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $old['first_name'], $old['last_name'], $old['sex'], $old['username'],
            password_hash($password, PASSWORD_DEFAULT), $old['phone'], $old['email'], $photo, $type, $status,
        ]);
        if ($isAdmin) {
            flash('success', 'User registered successfully.');
            redirect('dashboard/users.php');
        }
        redirect('login.php?registered=1');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register | PharmaCare</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-bg reg-bg">
  <div class="reg-card">
    <h1><?= icon('user-plus', 30) ?> Register New User</h1>

    <?php if ($errors): ?>
      <div class="alert alert-danger"><strong>Please fix the following:</strong>
        <ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="reg-layout" novalidate>
      <?= csrf_field() ?>
      <div class="reg-photo">
        <div class="avatar-preview big" id="avatarPreview"><?= icon('user', 80) ?></div>
        <label class="btn btn-grad btn-sm" style="cursor:pointer">Choose Photo
          <input type="file" name="profile_picture" accept="image/*" data-preview="avatarPreview" hidden></label>
        <div class="form-group" style="width:100%;margin:6px 0 0"><label>User ID (auto)</label><input class="form-control" value="#<?= $nextId ?>" readonly></div>
      </div>

      <div class="reg-fields">
        <div class="grid">
          <div class="form-group"><label for="first_name">First Name</label><input class="form-control" id="first_name" name="first_name" placeholder="First Name" value="<?= e($old['first_name']) ?>" required></div>
          <div class="form-group"><label for="last_name">Last Name</label><input class="form-control" id="last_name" name="last_name" placeholder="Last Name" value="<?= e($old['last_name']) ?>" required></div>
          <div class="form-group"><label for="sex">Gender</label>
            <select class="form-control" id="sex" name="sex" required>
              <option value="">Select Gender</option>
              <option <?= $old['sex'] === 'Male' ? 'selected' : '' ?>>Male</option>
              <option <?= $old['sex'] === 'Female' ? 'selected' : '' ?>>Female</option>
            </select></div>
          <div class="form-group"><label for="username">Username</label><input class="form-control" id="username" name="username" placeholder="Username" value="<?= e($old['username']) ?>" required></div>
          <div class="form-group"><label for="password">Password</label>
            <div class="pw-wrap"><input class="form-control" type="password" id="password" name="password" placeholder="Password" minlength="6" required><button type="button" class="toggle-pw">👁</button></div></div>
          <div class="form-group"><label for="confirm_password">Confirm Password</label>
            <div class="pw-wrap"><input class="form-control" type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" minlength="6" required><button type="button" class="toggle-pw">👁</button></div></div>
          <div class="form-group"><label for="phone">Phone</label><input class="form-control" id="phone" name="phone" placeholder="Phone Number" value="<?= e($old['phone']) ?>" required></div>
          <div class="form-group"><label for="email">Email</label><input class="form-control" type="email" id="email" name="email" placeholder="Email Address" value="<?= e($old['email']) ?>" required></div>
          <div class="form-group"><label for="user_type">User Type</label>
            <select class="form-control" id="user_type" name="user_type">
              <option value="cashier" <?= $old['user_type'] === 'cashier' ? 'selected' : '' ?>>Cashier</option>
              <option value="pharmacist" <?= $old['user_type'] === 'pharmacist' ? 'selected' : '' ?>>Pharmacist</option>
              <?php if ($isAdmin): ?><option value="admin" <?= $old['user_type'] === 'admin' ? 'selected' : '' ?>>Admin</option><?php endif; ?>
            </select></div>
          <div class="form-group"><label>User Status</label>
            <div class="radios">
              <label class="check"><input type="radio" name="user_status" value="active" <?= $isAdmin ? '' : 'disabled' ?> <?= $old['user_status'] === 'active' ? 'checked' : '' ?>> Active</label>
              <label class="check"><input type="radio" name="user_status" value="not active" <?= $isAdmin ? '' : 'disabled' ?> <?= $old['user_status'] !== 'active' ? 'checked' : '' ?>> Not Active</label>
            </div>
            <?php if (!$isAdmin): ?><div class="hint" style="margin-top:-8px">Admin activates new accounts.</div><?php endif; ?></div>
        </div>
        <div class="reg-actions">
          <button class="btn btn-ghost" type="reset"><?= icon('refresh', 16) ?> Reset</button>
          <button class="btn btn-grad" type="submit"><?= icon('send', 16) ?> Submit</button>
        </div>
      </div>
    </form>
    <p class="auth-foot">Already registered? <a href="login.php"><b>Log in</b></a> &nbsp;•&nbsp; <a href="index.php">← Website</a></p>
  </div>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
