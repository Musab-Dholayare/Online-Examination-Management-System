<?php
/** keepalive.php - called by the exam page so the session does not expire mid-exam. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['student']);
header('Content-Type: text/plain');
echo 'ok';
