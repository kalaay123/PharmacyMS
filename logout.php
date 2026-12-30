<?php
/**
 * logout.php - Proper logout.
 * Destroys the session, removes the session cookie, remember-me token and cookie.
 */
require_once __DIR__ . '/includes/functions.php';
end_session(true);
redirect('login.php?loggedout=1');
