<?php
/**
 * includes/dash_header.php
 * Dashboard layout (top): navy sidebar, top bar (menu, session countdown, admin chip), page title.
 * The page must call require_login() BEFORE including this file.
 * Expects: $pageTitle, $active
 */
$root   = '../';
$active = $active ?? 'dashboard';
$fullName = $_SESSION['full_name'] ?? 'User';
$role     = $_SESSION['user_type'] ?? '';
$remaining = max(0, SESSION_TIMEOUT - (time() - ($_SESSION['last_activity'] ?? time())));
$all = ['admin', 'pharmacist', 'cashier'];
$ap  = ['admin', 'pharmacist'];

$nav = [
  ['dashboard',     'index.php',         'home',  'Dashboard',     $all],
  ['medicines',     'medicines.php',     'pill',  'Medicines',     $all],
  ['categories',    'categories.php',    'grid',  'Categories',    $ap],
  ['suppliers',     'suppliers.php',     'truck', 'Suppliers',     $ap],
  ['customers',     'customers.php',     'users', 'Customers',     $all],
  ['sales',         'sales.php',         'cart',  'Sales',         $all],
  ['users',         'users.php',         'user',  'Users',         ['admin']],
  ['announcements', 'announcements.php', 'bell',  'Announcements', $ap],
  ['profile',       'profile.php',       'user',  'My Profile',    $all],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Dashboard') ?> | PharmaCare</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dash" id="dash">
  <aside class="dash-side">
    <a class="brand" href="../index.php">
      <div class="brand-logo"><?= icon('pill', 24) ?></div>
      <div><b>PharmaCare</b><small><?= e(ucfirst($role)) ?> Panel</small></div>
    </a>
    <ul class="dash-nav">
      <?php foreach ($nav as $n): if (!in_array($role, $n[4], true)) { continue; } ?>
        <li><a class="<?= $active === $n[0] ? 'active' : '' ?>" href="<?= $n[1] ?>"><?= icon($n[2], 19) ?><span><?= $n[3] ?></span></a></li>
      <?php endforeach; ?>
      <li><a href="../logout.php"><?= icon('logout', 19) ?><span>Logout</span></a></li>
    </ul>
  </aside>

  <div class="dash-main">
    <header class="dash-top">
      <button class="menu-btn" id="menuBtn" type="button" aria-label="Menu"><?= icon('menu', 22) ?></button>
      <div class="top-right">
        <div class="session-chip" id="sessionChip" data-remaining="<?= $remaining ?>" title="Time left before automatic logout">
          ⏳ <span class="t">Session</span> <span id="sessionTime"><?= sprintf('%02d:%02d', intdiv($remaining, 60), $remaining % 60) ?></span>
        </div>
        <a class="user-chip" href="profile.php">
          <div class="avatar">
            <?php if ($url = avatar_url($_SESSION['profile'] ?? null, '../')): ?><img src="<?= e($url) ?>" alt=""><?php else: ?><?= e(initials($fullName)) ?><?php endif; ?>
          </div>
          <div><b><?= e(explode(' ', $fullName)[0]) ?></b></div>
          <?= icon('chevron', 16) ?>
        </a>
      </div>
    </header>
    <div class="dash-body">
      <?php show_flash(); ?>
      <div class="page-head"><h1 class="page-title"><?= e($pageTitle ?? '') ?></h1><div class="page-actions" id="pageActions"></div></div>
