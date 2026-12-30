<?php
/**
 * forgot_password.php - Reset password
 * Simplified for a coursework project: the user proves identity with username + email,
 * then chooses a new password (a real system would send a reset link by email).
 */
require_once __DIR__ . '/includes/functions.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '')           { $errors[] = 'Username and email are required.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))   { $errors[] = 'Enter a valid email address.'; }
    if (strlen($pass) < 6)                            { $errors[] = 'New password must be at least 6 characters.'; }
    if ($pass !== $confirm)                           { $errors[] = 'Passwords do not match.'; }

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE username = ? AND email = ?');
        $st->execute([$username, $email]);
        $u = $st->fetch();
        if (!$u) {
            $errors[] = 'No account matches that username and email.';
        } else {
            $pdo->prepare('UPDATE users SET password = ?, remember_token = NULL WHERE id = ?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            redirect('login.php?reset=1');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Forgot password | PharmaCare</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <?php require __DIR__ . '/includes/auth_side.php'; ?>
  <main class="auth-main">
    <div class="auth-card">
      <h1>Forgot password? 🔑</h1>
      <p class="sub">Confirm your username and email, then choose a new password.</p>
      <?php if ($errors): ?>
        <div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label>Username</label><input class="form-control" name="username" value="<?= e($_POST['username'] ?? '') ?>" required></div>
        <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
        <div class="form-group"><label>New password</label>
          <div class="pw-wrap"><input class="form-control" type="password" name="password" minlength="6" required><button type="button" class="toggle-pw">👁</button></div></div>
        <div class="form-group"><label>Confirm new password</label>
          <div class="pw-wrap"><input class="form-control" type="password" name="confirm_password" minlength="6" required><button type="button" class="toggle-pw">👁</button></div></div>
        <button class="btn btn-grad btn-block" type="submit">Reset password</button>
      </form>
      <p class="auth-foot"><a href="login.php">← Back to login</a></p>
    </div>
  </main>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
