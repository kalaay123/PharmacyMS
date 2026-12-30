<?php
/**
 * dashboard/index.php - Control panel overview (statistics, sales chart, recent sales)
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pageTitle = 'Dashboard';
$active    = 'dashboard';

// ---- Statistics (all from the database) ----
$totalMeds      = (int)$pdo->query('SELECT COUNT(*) FROM medicines')->fetchColumn();
$totalCustomers = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalSales     = (float)$pdo->query('SELECT COALESCE(SUM(total),0) FROM sales')->fetchColumn();
$totalUsers     = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

// Last 6 months sales for the bar chart
$rows = $pdo->query(
    "SELECT DATE_FORMAT(sale_date,'%Y-%m') m, SUM(total) t FROM sales
     WHERE sale_date >= DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY m"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$chart = []; $max = 0;
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i month"));
    $v   = (float)($rows[$key] ?? 0);
    $chart[] = ['label' => date('M', strtotime($key . '-01')), 'value' => $v];
    $max = max($max, $v);
}
$top   = max(50, (int)(ceil($max / 50) * 50));
$ticks = [$top, (int)round($top * 2 / 3), (int)round($top / 3), 0];

$recent = $pdo->query(
    'SELECT s.*, c.full_name FROM sales s LEFT JOIN customers c ON c.id = s.customer_id ORDER BY s.sale_date DESC LIMIT 5'
)->fetchAll();
$alerts = $pdo->query(
    'SELECT name, quantity, reorder_level, expiry_date FROM medicines
     WHERE quantity <= reorder_level OR expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
     ORDER BY quantity ASC LIMIT 6'
)->fetchAll();

require_once __DIR__ . '/../includes/dash_header.php';
?>
<div class="card banner">
  <img src="../assets/img/tablet.jpg" alt="">
  <div><h3>Welcome back, <?= e(explode(' ', $_SESSION['full_name'])[0]) ?>!</h3><p>Here is what is happening in your pharmacy today.</p></div>
  <a class="btn btn-grad" href="sales.php">New Sale</a>
</div>

<div class="stats">
  <div class="stat"><div class="ico"><?= icon('pill', 44) ?></div><div><div class="lbl">Total Medicines</div><div class="num"><?= $totalMeds ?></div></div></div>
  <div class="stat"><div class="ico"><?= icon('users', 44) ?></div><div><div class="lbl">Total Customers</div><div class="num"><?= $totalCustomers ?></div></div></div>
  <div class="stat"><div class="ico"><?= icon('cart', 44) ?></div><div><div class="lbl">Total Sales</div><div class="num"><?= money($totalSales) ?></div></div></div>
  <div class="stat"><div class="ico"><?= icon('users', 44) ?></div><div><div class="lbl">Total Users</div><div class="num"><?= $totalUsers ?></div></div></div>
</div>

<div class="grid-2" style="grid-template-columns:1fr 1fr">
  <div class="card">
    <div class="card-head"><h3>Sales Overview</h3></div>
    <div class="chart-box">
      <div class="yaxis"><?php foreach ($ticks as $t): ?><span><?= $t ?></span><?php endforeach; ?></div>
      <div class="bars">
        <?php foreach ($chart as $c): ?>
          <div class="bcol">
            <div class="barzone"><div class="bar" style="height:<?= $top ? round($c['value'] / $top * 100) : 0 ?>%" title="<?= money($c['value']) ?>"></div></div>
            <span class="day"><?= e($c['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h3>Recent Sales</h3><a class="link-arrow" href="sales.php">View All <?= icon('arrow', 14) ?></a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>#</th><th>Customer</th><th>Amount</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $i => $r): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e($r['full_name'] ?? 'Walk-in') ?></td><td><?= money($r['total']) ?></td><td><?= e(date('Y-m-d', strtotime($r['sale_date']))) ?></td></tr>
      <?php endforeach; if (!$recent): ?><tr><td colspan="4" style="text-align:center;color:var(--muted)">No sales yet.</td></tr><?php endif; ?>
      </tbody></table></div>
  </div>
</div>

<?php if ($alerts): ?>
<div class="card">
  <div class="card-head"><h3>Stock alerts</h3><a class="link-arrow" href="medicines.php">Open medicines <?= icon('arrow', 14) ?></a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Medicine</th><th>Stock</th><th>Expiry</th><th>Alert</th></tr></thead>
    <tbody>
    <?php foreach ($alerts as $m): $low = $m['quantity'] <= $m['reorder_level']; $exp = strtotime($m['expiry_date']) <= strtotime('+90 days'); ?>
      <tr><td><b><?= e($m['name']) ?></b></td><td><?= (int)$m['quantity'] ?></td><td><?= e(date('d M Y', strtotime($m['expiry_date']))) ?></td>
        <td><?php if ($low): ?><span class="badge badge-warning">Low stock</span> <?php endif; ?><?php if ($exp): ?><span class="badge badge-danger">Expiring soon</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/dash_footer.php'; ?>
