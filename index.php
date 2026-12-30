<?php
/**
 * index.php - Public home page
 * Header, horizontal navigation, left sidebar, content area and footer.
 * Everything shown here is read from the database.
 */
$root = '';
$pageTitle = 'Home';
require_once __DIR__ . '/includes/functions.php';

// ---- Filters (search + category + pagination) ----
$q      = trim($_GET['q'] ?? '');
$cat    = (int)($_GET['cat'] ?? 0);
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

$where  = [];
$params = [];
if ($q !== '') {
    $where[]  = '(m.name LIKE ? OR m.generic_name LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($cat > 0) {
    $where[]  = 'm.category_id = ?';
    $params[] = $cat;
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM medicines m $sqlWhere");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$st = $pdo->prepare(
    "SELECT m.*, c.name AS category, c.icon
     FROM medicines m LEFT JOIN categories c ON c.id = m.category_id
     $sqlWhere ORDER BY m.name LIMIT $perPage OFFSET $offset"
);
$st->execute($params);
$medicines = $st->fetchAll();

$news = $pdo->query('SELECT * FROM announcements WHERE is_published = 1 ORDER BY created_at DESC LIMIT 5')->fetchAll();
$hero = $news[0] ?? ['title' => 'Welcome to PharmaCare', 'body' => 'Your trusted pharmacy.'];

// ---- Full-width hero (built here, printed by public_header.php) ----
ob_start(); ?>
<section class="hero-m">
  <div class="bg"></div><div class="curve"></div>
  <div class="container">
    <h1>Pharmacy<br>Management<br><span>System</span></h1>
    <p>Manage Medicines, Sales and Customers with Ease and Security</p>
    <div class="hero-btns">
      <a class="btn btn-pill" href="<?= is_logged_in() ? 'dashboard/index.php' : 'login.php' ?>">Get Started <?= icon('arrow', 16) ?></a>
      <a class="btn btn-ghost btn-pill" href="#about">Learn More</a>
    </div>
    <div class="trust">
      <div><span><?= icon('shield', 30) ?></span>Safe &amp; Secure</div>
      <div><span><?= icon('zap', 30) ?></span>Fast Service</div>
      <div><span><?= icon('headphones', 30) ?></span>24/7 Support</div>
    </div>
  </div>
</section>
<?php
$fullHero = ob_get_clean();
require_once __DIR__ . '/includes/public_header.php';

function page_url(int $p): string
{
    $qs = $_GET;
    $qs['page'] = $p;
    return '?' . http_build_query($qs) . '#medicines';
}
?>
<?php show_flash(); ?>

<form class="search-bar" method="get" action="index.php#medicines">
  <input type="text" name="q" placeholder="🔍 Search medicine or generic name…" value="<?= e($q) ?>">
  <?php if ($cat): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
  <button class="btn btn-grad" type="submit">Search</button>
</form>

<h2 class="section-title" id="medicines">Available medicines</h2>
<p class="section-sub"><?= $total ?> product<?= $total === 1 ? '' : 's' ?> found<?= $q !== '' ? ' for “' . e($q) . '”' : '' ?></p>

<?php if (!$medicines): ?>
  <div class="empty"><div class="big">🔎</div><h3>No medicines found</h3><p>Try another keyword or category.</p></div>
<?php else: ?>
  <div class="med-grid">
    <?php foreach ($medicines as $i => $m):
        $out = (int)$m['quantity'] <= 0;
        $low = !$out && (int)$m['quantity'] <= (int)$m['reorder_level'];
    ?>
      <article class="med-card" style="animation-delay:<?= $i * 0.05 ?>s">
        <div class="med-thumb">
          <?php if ($m['image']): ?>
            <img src="uploads/medicines/<?= e(rawurlencode($m['image'])) ?>" alt="<?= e($m['name']) ?>">
          <?php else: ?><?= e($m['icon'] ?: '💊') ?><?php endif; ?>
          <span class="stock badge <?= $out ? 'badge-danger' : ($low ? 'badge-warning' : 'badge-success') ?>">
            <?= $out ? 'Out of stock' : ($low ? 'Low stock' : 'In stock') ?>
          </span>
        </div>
        <div class="med-body">
          <span class="cat"><?= e($m['category'] ?? 'General') ?></span>
          <h4><?= e($m['name']) ?></h4>
          <p><?= e($m['description']) ?></p>
          <div class="price"><?= money($m['price']) ?></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($pages > 1): ?>
    <div class="pagination">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a class="<?= $p === $page ? 'active' : '' ?>" href="<?= e(page_url($p)) ?>"><?= $p ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<h2 class="section-title" id="services" style="margin-top:42px">Our services</h2>
<p class="section-sub">Product categories available at our pharmacy</p>
<div class="svc-grid">
<?php foreach ($sideCats as $c): ?>
  <a class="svc" href="?cat=<?= (int)$c['id'] ?>#medicines"><span class="e"><?= e($c['icon']) ?></span><?= e($c['name']) ?><small><?= (int)$c['total'] ?> products</small></a>
<?php endforeach; ?>
</div>

<h2 class="section-title" id="about" style="margin-top:42px">About us</h2>
<p class="section-sub">Who we are</p>
<div class="about">
  <img src="assets/img/store.jpg" alt="Our pharmacy">
  <div>
    <h3><?= e($hero['title']) ?></h3>
    <p><?= e($hero['body']) ?></p>
    <div class="nums">
      <span><b><?= (int)$sideStats['meds'] ?></b>Medicines</span>
      <span><b><?= count($sideCats) ?></b>Categories</span>
      <span><b><?= (int)$sideStats['instock'] ?></b>In stock</span>
    </div>
  </div>
</div>

<h2 class="section-title" id="team" style="margin-top:42px">Our pharmacy team</h2>
<p class="section-sub">Friendly, qualified and always ready to help</p>
<div class="gallery">
  <figure><img src="assets/img/shelf.jpg" alt="Pharmacist checking shelves"></figure>
  <figure><img src="assets/img/tablet.jpg" alt="Pharmacist with tablet"></figure>
  <figure><img src="assets/img/scanner2.jpg" alt="Pharmacist scanning medicine"></figure>
  <figure><img src="assets/img/team.jpg" alt="Pharmacists working together"></figure>
  <figure><img src="assets/img/store.jpg" alt="Pharmacist helping a customer"></figure>
  <figure><img src="assets/img/scanner.jpg" alt="Pharmacy counter"></figure>
</div>

<h2 class="section-title" id="news" style="margin-top:42px">Latest news &amp; announcements</h2>
<p class="section-sub">Updates from our pharmacy team</p>
<?php $imgs = ['store.jpg', 'shelf.jpg', 'tablet.jpg', 'scanner.jpg', 'team.jpg']; ?>
<div class="news-grid">
<?php foreach ($news as $i => $n): ?>
  <article class="news-card">
    <img src="assets/img/<?= $imgs[$i % count($imgs)] ?>" alt="">
    <div><small>🗓 <?= e(date('d M Y', strtotime($n['created_at']))) ?></small>
    <h4><?= e($n['title']) ?></h4><p><?= e($n['body']) ?></p></div>
  </article>
<?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/public_footer.php'; ?>
