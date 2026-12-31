<?php
/** header.php - public page layout (header, horizontal nav, left sidebar). */
require_once __DIR__ . '/functions.php';
check_session_timeout();
$pageTitle = $pageTitle ?? 'Online Examination System';
$sideExams = $pdo->query("SELECT id, title, duration_minutes FROM exams WHERE status='active' ORDER BY id DESC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Online Examination System</title>
<?= font_links() ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
<header class="site-header">
  <?= brand_html(true) ?>
  <p>Learn. Practice. Get your results instantly.</p>
</header>
<nav class="topnav">
  <a href="<?= BASE_URL ?>/index.php">Home</a>
  <?php if (isset($_SESSION['user_id'])): ?>
    <a href="<?= BASE_URL ?>/dashboard/index.php">Dashboard</a>
    <a href="<?= BASE_URL ?>/logout.php">Logout</a>
  <?php else: ?>
    <a href="<?= BASE_URL ?>/register.php">Register</a>
    <a href="<?= BASE_URL ?>/login.php">Login</a>
  <?php endif; ?>
</nav>
<div class="layout">
  <aside class="sidebar">
    <h3>Active Exams</h3>
    <ul>
      <?php foreach ($sideExams as $ex): ?>
        <li><?= e($ex['title']) ?><br><small><?= (int)$ex['duration_minutes'] ?> minutes</small></li>
      <?php endforeach; ?>
      <?php if (!$sideExams): ?><li>No active exams yet.</li><?php endif; ?>
    </ul>
    <?php if (!isset($_SESSION['user_id'])): ?>
      <a class="btn btn-block" href="<?= BASE_URL ?>/login.php">Login to take exams</a>
    <?php endif; ?>
  </aside>
  <main class="content">
