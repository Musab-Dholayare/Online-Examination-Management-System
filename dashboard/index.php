<?php
/** dashboard/index.php - overview with role-based statistics. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'teacher', 'student']);
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['user_type'];
$stats = [];

if ($role === 'admin') {
    $stats['Users']     = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['Pending users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE status='not active'")->fetchColumn();
    $stats['Exams']     = $pdo->query('SELECT COUNT(*) FROM exams')->fetchColumn();
    $stats['Questions'] = $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
    $stats['Results']   = $pdo->query('SELECT COUNT(*) FROM results')->fetchColumn();
} elseif ($role === 'teacher') {
    $q = $pdo->prepare('SELECT COUNT(*) FROM exams WHERE created_by = ?'); $q->execute([$uid]);
    $stats['My exams'] = $q->fetchColumn();
    $q = $pdo->prepare('SELECT COUNT(*) FROM questions qu JOIN exams e ON e.id=qu.exam_id WHERE e.created_by = ?'); $q->execute([$uid]);
    $stats['My questions'] = $q->fetchColumn();
    $q = $pdo->prepare('SELECT COUNT(*) FROM results r JOIN exams e ON e.id=r.exam_id WHERE e.created_by = ?'); $q->execute([$uid]);
    $stats['Submissions'] = $q->fetchColumn();
} else {
    $q = $pdo->prepare('SELECT COUNT(*), COALESCE(ROUND(AVG(percentage),1),0) FROM results WHERE user_id = ?'); $q->execute([$uid]);
    [$taken, $avg] = $q->fetch(PDO::FETCH_NUM);
    $stats['Exams taken'] = $taken;
    $stats['Average score %'] = $avg;
    $stats['Open exams'] = $pdo->query("SELECT COUNT(*) FROM exams WHERE status='active'")->fetchColumn();
}

$pageTitle = 'Dashboard';
require __DIR__ . '/layout_top.php';
?>
<p>Welcome back, <b><?= e($_SESSION['full_name']) ?></b>.
<?php if (!empty($_SESSION['prev_login'])): ?>Last login on this browser: <?= e($_SESSION['prev_login']) ?>.<?php endif; ?></p>
<?php
$icons = ['Users' => ['users', ''], 'Pending users' => ['clock', 'warning'], 'Exams' => ['exams', 'royal'], 'Questions' => ['question', ''],
          'Results' => ['award', 'success'], 'My exams' => ['exams', 'royal'], 'My questions' => ['question', ''], 'Submissions' => ['award', 'success'],
          'Exams taken' => ['check', 'success'], 'Average score %' => ['award', 'royal'], 'Open exams' => ['exams', '']];
?>
<div class="stats">
  <?php foreach ($stats as $label => $val): [$ico, $tone] = $icons[$label] ?? ['dashboard', '']; ?>
    <div class="stat">
      <div class="stat-top"><span><?= e($label) ?></span><div class="stat-ico <?= $tone ?>"><?= icon($ico) ?></div></div>
      <b><?= e($val) ?></b>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
