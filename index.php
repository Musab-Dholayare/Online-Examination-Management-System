<?php
/** index.php - public home page. All content is read from the database. */
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';

$news  = $pdo->query('SELECT title, body, created_at FROM announcements ORDER BY created_at DESC LIMIT 5')->fetchAll();
$stats = $pdo->query("SELECT (SELECT COUNT(*) FROM exams WHERE status='active') AS exams,
                             (SELECT COUNT(*) FROM users WHERE user_type='student' AND status='active') AS students")->fetch();
?>
<section class="hero">
  <h2>Welcome to the Online Examination System</h2>
  <p>Register, get activated, take your exams and see your results instantly.</p>
  <div class="hero-stats">
    <div><b><?= (int)$stats['exams'] ?></b>Active exams</div>
    <div><b><?= (int)$stats['students'] ?></b>Students</div>
  </div>
</section>
<h3>Latest Announcements</h3>
<?php foreach ($news as $n): ?>
  <div class="card">
    <strong><?= e($n['title']) ?></strong><br>
    <small><?= e(date('d M Y', strtotime($n['created_at']))) ?></small>
    <p><?= nl2br(e($n['body'])) ?></p>
  </div>
<?php endforeach; ?>
<?php if (!$news): ?><p>No announcements yet.</p><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
