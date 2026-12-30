<?php /** includes/auth_side.php - decorative left panel for login / register / forgot password */ ?>
<aside class="auth-side">
  <a class="brand" href="index.php">
    <div class="brand-logo"><?= icon('pill', 26) ?></div>
    <div><b>PharmaCare</b><small>Pharmacy Management System</small></div>
  </a>
  <div>
    <h2>Run your pharmacy smarter, safer and faster.</h2>
    <p>Track medicines, expiry dates, suppliers, customers and sales from one beautiful control panel.</p>
    <ul class="auth-points">
      <li>💊 Real-time stock &amp; low-stock alerts</li>
      <li>🧾 Fast sales with printable invoices</li>
      <li>🔐 Secure role-based access</li>
    </ul>
  </div>
  <small style="color:#99f6e4;position:relative;z-index:1">© <?= date('Y') ?> PharmaCare — Jamhuriya University CA23s</small>
</aside>
