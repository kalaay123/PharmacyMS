<?php /** includes/public_footer.php - closes the public layout and prints the footer */ ?>
  </main>
</div>

<footer class="site-footer" id="contact">
  <div class="container">
    <div class="footer-grid">
      <div>
        <h4>⚕️ PharmaCare Pharmacy</h4>
        <p>Genuine medicines, caring pharmacists and a modern management system that keeps stock safe and customers happy.</p>
      </div>
      <div>
        <h4>Quick links</h4>
        <a href="<?= $root ?>index.php">Home</a>
        <a href="<?= $root ?>login.php">Staff login</a>
        <a href="<?= $root ?>register.php">Register</a>
      </div>
      <div>
        <h4>Contact</h4>
        <p>📍 Bakaara Road, Mogadishu</p>
        <p>📞 +252 61 500 0000</p>
        <p>✉️ care@pharmacare.local</p>
      </div>
    </div>
    <div class="copyright">© <?= date('Y') ?> PharmaCare Pharmacy Management System — Jamhuriya University, CA23s PHP &amp; MySQL Project</div>
  </div>
</footer>
<script src="<?= $root ?>assets/js/app.js"></script>
</body>
</html>
