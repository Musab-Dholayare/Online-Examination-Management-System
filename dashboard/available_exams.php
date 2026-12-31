<?php
/** available_exams.php - student: list active exams and start one. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['student']);
$st = $pdo->prepare("SELECT e.*, (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS qcount,
                            (SELECT r.percentage FROM results r WHERE r.exam_id = e.id AND r.user_id = ?) AS my_score
                     FROM exams e WHERE e.status = 'active' ORDER BY e.id DESC");
$st->execute([$_SESSION['user_id']]);
$exams = $st->fetchAll();
$pageTitle = 'Available Exams';
require __DIR__ . '/layout_top.php';
?>
<div class="panel table-wrap"><table>
  <tr><th>Exam</th><th>Questions</th><th>Duration</th><th>Pass mark</th><th>Action</th></tr>
  <?php foreach ($exams as $x): ?>
  <tr>
    <td><b><?= e($x['title']) ?></b><br><small><?= e($x['description']) ?></small></td>
    <td><?= (int)$x['qcount'] ?></td><td><?= (int)$x['duration_minutes'] ?> min</td><td><?= (int)$x['pass_mark'] ?>%</td>
    <td>
      <?php if ($x['my_score'] !== null): ?><span class="badge">Done: <?= e($x['my_score']) ?>%</span>
      <?php elseif ((int)$x['qcount'] === 0): ?><span class="badge">No questions yet</span>
      <?php else: ?><a class="btn btn-sm" href="take_exam.php?id=<?= (int)$x['id'] ?>" onclick="return confirm('Start now? The timer begins immediately and you only get one attempt.')">Start exam</a>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$exams): ?><tr><td colspan="5">No active exams right now.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
