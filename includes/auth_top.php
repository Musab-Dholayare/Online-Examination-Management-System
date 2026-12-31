<?php
/** auth_top.php - split-screen layout for login, register and forgot-password pages. */
require_once __DIR__ . '/functions.php';
check_session_timeout();
$pageTitle = $pageTitle ?? 'Online Examination System';
$authStats = $pdo->query("SELECT (SELECT COUNT(*) FROM users WHERE user_type='student' AND status='active') AS students,
                                 (SELECT COUNT(*) FROM exams WHERE status='active') AS exams,
                                 (SELECT COUNT(*) FROM results) AS results")->fetch();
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
<div class="auth">
  <div class="auth-aside">
    <a href="<?= BASE_URL ?>/index.php" style="text-decoration:none"><?= brand_html(true) ?></a>
    <div>
      <h1>Online exams made clear, secure and fast.</h1>
      <p>Structured exam authoring, distraction-free timed testing and instant, transparent results for every student.</p>
      <div class="auth-stats">
        <div><b><?= (int)$authStats['students'] ?></b><span>Active Students</span></div>
        <div><b><?= (int)$authStats['exams'] ?></b><span>Active Exams</span></div>
        <div><b><?= (int)$authStats['results'] ?></b><span>Results Recorded</span></div>
      </div>
    </div>
    <div class="auth-points">
      <span><?= icon('shield', 14) ?> Protected exam sessions</span>
      <span><?= icon('check', 14) ?> Automatic grading</span>
    </div>
  </div>
  <div class="auth-main">
