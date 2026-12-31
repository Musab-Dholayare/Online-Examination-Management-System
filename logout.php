<?php
/** logout.php - destroy session data, session cookie and the last_login cookie. */
require_once __DIR__ . '/includes/functions.php';
destroy_session();
// The "remember me" cookie only holds the username for the login form; it is kept on purpose.
redirect('login.php?loggedout=1');
