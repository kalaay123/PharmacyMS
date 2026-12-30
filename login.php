<?php
/**
 * login.php - Login page
 * Controls: username, password, remember me, sign up, forgot password, submit.
 * Uses SESSIONS (user info) and COOKIES (remember me).
 */
require_once __DIR__ . '/includes/functions.php';
ensure_default_admin($pdo);   // creates admin / Admin@123 on first run only

// Session expired in the browser timer -> destroy the old session cleanly
if (isset($_GET['expired']) && is_logged_in()) {
    end_session();
    session_start();
}

// Already logged in and session still valid -> go to dashboard
if (is_logged_in() && !isset($_GET['expired']) && (time() - ($_SESSION['last_activity'] ?? 0)) <= SESSION_TIMEOUT) {
    redirect('dashboard/index.php');
}

$errors   = [];
$username = $_COOKIE['remember_user'] ?? '';   // pre-fill from cookie

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    // ---- Validation ----
    if ($username === '') { $errors[] = 'Username is required.'; }
    if ($password === '') { $errors[] = 'Password is required.'; }

    if (!$errors) {
        $st = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $st->execute([$username, $username]);
        $user = $st->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Incorrect username or password.';
        } elseif ($user['user_status'] !== 'active') {
            $errors[] = 'Your account is not active yet. Please ask the administrator to activate it.';
        } else {
            start_user_session($user);

            if ($remember) {                                    // set cookies (30 days)
                $token  = bin2hex(random_bytes(32));
                $expire = time() + 60 * 60 * 24 * 30;
                $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?')
                    ->execute([hash('sha256', $token), $user['id']]);
                setcookie('remember_user', $user['username'], $expire, '/', '', false, true);
                setcookie('remember_token', $user['id'] . ':' . $token, $expire, '/', '', false, true);
            } else {                                            // remove cookies
                setcookie('remember_user', '', time() - 3600, '/');
                setcookie('remember_token', '', time() - 3600, '/');
                $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?')->execute([$user['id']]);
            }
            flash('success', 'Welcome back, ' . $user['first_name'] . '! 👋');
            redirect('dashboard/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | PharmaCare</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-bg">
  <div></div>
  <div class="login-card">
    <div class="brand" style="justify-content:center"><div class="brand-logo"><?= icon('pill', 26) ?></div><div><b style="color:#0a1f5c;font-size:24px">PharmaCare</b><small>Pharmacy Management System</small></div></div>
    <h1>Login to Your Account</h1>

    <?php if (isset($_GET['expired'])): ?>
      <div class="alert alert-warning">⏰ Your session expired after <?= SESSION_TIMEOUT / 60 ?> minutes of inactivity. Please log in again.</div>
    <?php elseif (isset($_GET['need'])): ?>
      <div class="alert alert-info">🔐 Please log in to open the dashboard.</div>
    <?php elseif (isset($_GET['disabled'])): ?>
      <div class="alert alert-danger">Your account is no longer active.</div>
    <?php elseif (isset($_GET['loggedout'])): ?>
      <div class="alert alert-success">✅ You have been logged out successfully.</div>
    <?php elseif (isset($_GET['reset'])): ?>
      <div class="alert alert-success">✅ Password changed. You can log in now.</div>
    <?php elseif (isset($_GET['registered'])): ?>
      <div class="alert alert-success">✅ Registration successful. Wait for the administrator to activate your account.</div>
    <?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="form-group has-icon"><span class="ic"><?= icon('user', 18) ?></span>
        <input class="form-control" type="text" name="username" value="<?= e($username) ?>" placeholder="Username" required autofocus></div>
      <div class="form-group has-icon pw-wrap"><span class="ic"><?= icon('lock', 18) ?></span>
        <input class="form-control" type="password" name="password" placeholder="Password" required>
        <button type="button" class="toggle-pw" title="Show / hide">👁</button></div>
      <div class="auth-links">
        <label class="check"><input type="checkbox" name="remember" <?= isset($_COOKIE['remember_user']) ? 'checked' : '' ?>> Remember Me</label>
        <a href="forgot_password.php">Forgot Password?</a>
      </div>
      <button class="btn btn-grad btn-block" type="submit">Login</button>
    </form>
    <p class="auth-foot">Don't have an account? <a href="register.php"><b>Sign Up</b></a> &nbsp;•&nbsp; <a href="index.php">← Website</a></p>
    <p class="auth-foot" style="font-size:12px;margin-top:8px">Demo admin: <b>admin</b> / <b>Admin@123</b></p>
  </div>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
