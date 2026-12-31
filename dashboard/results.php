<?php
/** results.php - students see their own results; teachers see results of their exams; admin sees all; staff can delete. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'teacher', 'student']);
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['user_type'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && $role !== 'student') {   // DELETE
    csrf_check();
    if ($role === 'admin') {
        $pdo->prepare('DELETE FROM results WHERE id = ?')->execute([(int)$_POST['id']]);
    } else {
        $pdo->prepare('DELETE r FROM results r JOIN exams e ON e.id = r.exam_id WHERE r.id = ? AND e.created_by = ?')
            ->execute([(int)$_POST['id'], $uid]);
    }
    set_flash('success', 'Result deleted (the student may retake the exam).');
    redirect('results.php');
}

$sql = 'SELECT r.*, e.title, u.first_name, u.last_name, u.username
        FROM results r JOIN exams e ON e.id = r.exam_id JOIN users u ON u.id = r.user_id';
$args = [];
if ($role === 'student') { $sql .= ' WHERE r.user_id = ?'; $args[] = $uid; }
elseif ($role === 'teacher') { $sql .= ' WHERE e.created_by = ?'; $args[] = $uid; }
$st = $pdo->prepare($sql . ' ORDER BY r.taken_at DESC');
$st->execute($args);
$rows = $st->fetchAll();

$pageTitle = 'Results';
require __DIR__ . '/layout_top.php';
?>
<div class="panel table-wrap"><table>
  <tr><th>Exam</th><?php if ($role !== 'student'): ?><th>Student</th><?php endif; ?><th>Score</th><th>%</th><th>Outcome</th><th>Date</th><?php if ($role !== 'student'): ?><th>Action</th><?php endif; ?></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e($r['title']) ?></td>
    <?php if ($role !== 'student'): ?><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?> <small>(<?= e($r['username']) ?>)</small></td><?php endif; ?>
    <td><?= (int)$r['score'] ?> / <?= (int)$r['total'] ?></td><td><?= e($r['percentage']) ?></td>
    <td><span class="badge <?= $r['passed'] ? 'ok' : 'bad' ?>"><?= $r['passed'] ? 'Passed' : 'Failed' ?></span></td>
    <td><?= e($r['taken_at']) ?></td>
    <?php if ($role !== 'student'): ?><td>
      <form method="post" class="inline" onsubmit="return confirm('Delete this result?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="btn-danger btn-sm">Delete</button></form></td><?php endif; ?>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7">No results yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
