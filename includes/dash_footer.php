<?php /** includes/dash_footer.php - closes dashboard layout + session-expired popup */ ?>
    </div>
  </div>
</div>

<!-- Shown automatically by JavaScript when the session countdown reaches zero -->
<div class="modal" id="expiredModal">
  <div class="modal-box" style="width:min(440px,100%)">
    <div class="expired-box">
      <div class="big">⏰</div>
      <h3>Session expired</h3>
      <p>You were inactive for <?= SESSION_TIMEOUT / 60 ?> minutes, so you were logged out to keep the system safe.</p>
      <a class="btn btn-grad" href="../login.php?expired=1">Log in again</a>
    </div>
  </div>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>
