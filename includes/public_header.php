<?php
/**
 * includes/public_header.php
 * Public site layout (top): header, horizontal navigation and left sidebar.
 * Expects: $pageTitle, $active (nav highlight)
 */
require_once __DIR__ . '/functions.php';
$root   = $root ?? '';
$active = $active ?? 'home';

// Sidebar data - all read from the database
$sideCats = $pdo->query(
    'SELECT c.id, c.name, c.icon, COUNT(m.id) AS total
     FROM categories c LEFT JOIN medicines m ON m.category_id = c.id
     GROUP BY c.id ORDER BY c.name'
)->fetchAll();
$sideStats = $pdo->query(
    'SELECT COUNT(*) AS meds, COALESCE(SUM(quantity > 0),0) AS instock FROM medicines'
)->fetch();
$catId = (int)($_GET['cat'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'PharmaCare Pharmacy') ?> | PharmaCare</title>
  <link rel="stylesheet" href="<?= $root ?>assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container">
    <a class="brand" href="<?= $root ?>index.php">
      <div class="brand-logo"><?= icon('pill', 26) ?></div>
      <div><b style="color:#0a1f5c;font-size:23px">PharmaCare</b><small>Healthy Life, Better Tomorrow</small></div>
    </a>
    <!-- Horizontal navigation -->
    <ul class="pill-nav">
      <li><a class="<?= $active === 'home' ? 'active' : '' ?>" href="<?= $root ?>index.php">Home</a></li>
      <li><a href="<?= $root ?>index.php#about">About</a></li>
      <li><a href="<?= $root ?>index.php#services">Services</a></li>
      <li><a href="<?= $root ?>index.php#medicines">Medicines</a></li>
      <li><a href="<?= $root ?>index.php#contact">Contact</a></li>
    </ul>
    <div class="header-actions">
      <?php if (is_logged_in()): ?>
        <a class="btn btn-pill" href="<?= $root ?>dashboard/index.php">Dashboard</a>
      <?php else: ?>
        <a class="btn btn-ghost btn-pill" href="<?= $root ?>login.php">Login</a>
        <a class="btn btn-pill" href="<?= $root ?>register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<?php if (!empty($fullHero)) { echo $fullHero; } ?>

<div class="container layout">
  <aside class="sidebar">
    <div class="side-photo"><img src="<?= $root ?>assets/img/shelf.jpg" alt="Our pharmacist"><span>Ask our pharmacists</span></div>
    <div class="box">
      <h3>📂 Categories</h3>
      <ul class="cat-list">
        <li><a class="<?= $catId === 0 ? 'active' : '' ?>" href="<?= $root ?>index.php#medicines">All medicines <span class="count"><?= (int)$sideStats['meds'] ?></span></a></li>
        <?php foreach ($sideCats as $c): ?>
          <li><a class="<?= $catId === (int)$c['id'] ? 'active' : '' ?>" href="<?= $root ?>index.php?cat=<?= (int)$c['id'] ?>#medicines">
            <span><?= e($c['icon']) ?> <?= e($c['name']) ?></span><span class="count"><?= (int)$c['total'] ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="box">
      <h3>📊 Pharmacy at a glance</h3>
      <div class="stat-mini"><span>Medicines listed</span><b><?= (int)$sideStats['meds'] ?></b></div>
      <div class="stat-mini"><span>Currently in stock</span><b><?= (int)$sideStats['instock'] ?></b></div>
      <div class="stat-mini"><span>Categories</span><b><?= count($sideCats) ?></b></div>
    </div>
  </aside>
  <main class="content">
