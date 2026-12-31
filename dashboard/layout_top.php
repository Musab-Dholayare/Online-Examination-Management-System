<?php
/** layout_top.php - dashboard header + sidebar. Pages must call require_role() BEFORE including this. */
$role     = $_SESSION['user_type'];
$current  = basename($_SERVER['PHP_SELF']);
$left     = max(0, SESSION_TIMEOUT - (time() - $_SESSION['last_activity']));
$roleLabel = ['admin' => 'Admin Portal', 'teacher' => 'Faculty Portal', 'student' => 'Student Portal'][$role] ?? 'Portal';
// file => [label, allowed roles, icon]
$menu = [
    'index.php'           => ['Dashboard',        ['admin', 'teacher', 'student'], 'dashboard'],
    'users.php'           => ['Manage Users',     ['admin'],                       'users'],
    'exams.php'           => ['Manage Exams',     ['admin', 'teacher'],            'exams'],
    'questions.php'       => ['Manage Questions', ['admin', 'teacher'],            'question'],
    'announcements.php'   => ['Announcements',    ['admin'],                       'megaphone'],
    'available_exams.php' => ['Available Exams',  ['student'],                     'exams'],
    'results.php'         => ['Results',          ['admin', 'teacher', 'student'], 'award'],
    'profile.php'         => ['My Profile',       ['admin', 'teacher', 'student'], 'user'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Dashboard') ?> | Control Panel</title>
<?= font_links() ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
<div class="nav-overlay" id="navOverlay"></div>
<aside class="dash-side" id="dashSide">
  <div class="dash-brand"><?= brand_html(true) ?></div>
  <div class="dash-role"><?= e($roleLabel) ?></div>
  <nav class="dash-nav">
    <?php foreach ($menu as $file => [$label, $roles, $ico]): ?>
      <?php if (in_array($role, $roles, true)): ?>
        <a href="<?= BASE_URL ?>/dashboard/<?= $file ?>" class="<?= $current === $file ? 'active' : '' ?>"><?= icon($ico) ?><span><?= e($label) ?></span></a>
      <?php endif; ?>
    <?php endforeach; ?>
    <a href="<?= BASE_URL ?>/index.php"><?= icon('home') ?><span>Public site</span></a>
  </nav>
  <div class="dash-foot"><a href="<?= BASE_URL ?>/logout.php"><?= icon('logout', 16) ?><span>Sign Out</span></a></div>
</aside>
<div class="dash-main">
  <header class="dash-top">
    <div class="dash-top-left">
      <button type="button" class="menu-btn" id="menuBtn" aria-label="Open menu"><?= icon('menu', 20) ?></button>
      <div class="crumb"><span><?= e($roleLabel) ?> /</span><b><?= e($pageTitle ?? 'Dashboard') ?></b></div>
    </div>
    <div class="dash-top-right">
      <span class="timer">Session expires in <b id="sessLeft"></b></span>
      <a class="who" href="<?= BASE_URL ?>/dashboard/profile.php">
        <?= avatar_html($_SESSION['picture'] ?? null, $_SESSION['full_name'], 34) ?>
        <div><b><?= e($_SESSION['full_name']) ?></b><small><?= e(ucfirst($role)) ?></small></div>
      </a>
    </div>
  </header>
  <div class="dash-body">
    <h2><?= e($pageTitle ?? 'Dashboard') ?></h2>
    <?php show_flash(); ?>
<script>
/* mobile sidebar toggle */
(function () {
  var side = document.getElementById('dashSide'), ov = document.getElementById('navOverlay');
  function toggle(open) { side.classList.toggle('open', open); ov.classList.toggle('open', open); }
  document.getElementById('menuBtn').addEventListener('click', function () { toggle(true); });
  ov.addEventListener('click', function () { toggle(false); });
})();
/* Visible session countdown; redirects to login when it reaches zero. */
var sessionLeft = <?= (int)$left ?>;
function renderSess() {
  var m = Math.floor(sessionLeft / 60), s = sessionLeft % 60;
  document.getElementById('sessLeft').textContent = m + ':' + (s < 10 ? '0' : '') + s;
}
setInterval(function () {
  sessionLeft--;
  if (sessionLeft <= 0) { window.location = '<?= BASE_URL ?>/login.php?expired=1'; return; }
  renderSess();
}, 1000);
window.addEventListener('DOMContentLoaded', renderSess);
</script>
