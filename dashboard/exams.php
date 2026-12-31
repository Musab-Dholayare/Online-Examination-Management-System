<?php
/** exams.php - admin/teacher: insert, update, delete, list exams. Teachers only see their own. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'teacher']);
$uid = (int)$_SESSION['user_id'];
$isAdmin = $_SESSION['user_type'] === 'admin';
$errors = [];
$form = ['duration_minutes' => 10, 'pass_mark' => 50, 'status' => 'active'];
$editId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {                                   // DELETE
        if (exam_accessible($pdo, $_POST['id'] ?? 0)) {
            $pdo->prepare('DELETE FROM exams WHERE id = ?')->execute([(int)$_POST['id']]);
            set_flash('success', 'Exam deleted (with its questions and results).');
        }
        redirect('exams.php');
    }
    if ($action === 'save') {                                     // INSERT / UPDATE
        $editId = (int)($_POST['id'] ?? 0);
        $form = $_POST;
        $title = trim($_POST['title'] ?? '');
        if (strlen($title) < 3 || strlen($title) > 150) { $errors['title'] = 'Title: 3-150 characters.'; }
        if (strlen($_POST['description'] ?? '') > 2000) { $errors['description'] = 'Description is too long.'; }
        $dur = filter_var($_POST['duration_minutes'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 300]]);
        if ($dur === false) { $errors['duration_minutes'] = 'Duration: 1-300 minutes.'; }
        $pass = filter_var($_POST['pass_mark'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        if ($pass === false) { $errors['pass_mark'] = 'Pass mark: 1-100 %.'; }
        if (!in_array($_POST['status'] ?? '', ['active', 'inactive'], true)) { $errors['status'] = 'Invalid status.'; }
        if ($editId && !exam_accessible($pdo, $editId)) { $errors['title'] = 'You cannot edit this exam.'; }

        if (!$errors) {
            if ($editId === 0) {
                $pdo->prepare('INSERT INTO exams (title,description,duration_minutes,pass_mark,status,created_by) VALUES (?,?,?,?,?,?)')
                    ->execute([$title, trim($_POST['description']), $dur, $pass, $_POST['status'], $uid]);
                set_flash('success', 'Exam added. Now add questions to it.');
            } else {
                $pdo->prepare('UPDATE exams SET title=?,description=?,duration_minutes=?,pass_mark=?,status=? WHERE id=?')
                    ->execute([$title, trim($_POST['description']), $dur, $pass, $_POST['status'], $editId]);
                set_flash('success', 'Exam updated.');
            }
            redirect('exams.php');
        }
    }
} elseif (isset($_GET['edit']) && ($row = exam_accessible($pdo, $_GET['edit']))) {
    $form = $row; $editId = (int)$row['id'];
}

$sql = 'SELECT e.*, u.username, (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS qcount
        FROM exams e JOIN users u ON u.id = e.created_by ' . ($isAdmin ? '' : 'WHERE e.created_by = ' . $uid) . ' ORDER BY e.id DESC';
$exams = $pdo->query($sql)->fetchAll();

$pageTitle = 'Manage Exams';
require __DIR__ . '/layout_top.php';
?>
<div class="panel">
<h3><?= $editId ? 'Edit exam #' . $editId : 'Add exam' ?></h3>
<form method="post" novalidate class="form-box wide" style="margin:0">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $editId ?>">
  <label>Title</label><input type="text" name="title" value="<?= old($form, 'title') ?>">
  <?php if (isset($errors['title'])): ?><span class="error"><?= e($errors['title']) ?></span><?php endif; ?>
  <label>Description</label><textarea name="description"><?= old($form, 'description') ?></textarea>
  <?php if (isset($errors['description'])): ?><span class="error"><?= e($errors['description']) ?></span><?php endif; ?>
  <label>Duration (minutes)</label><input type="number" name="duration_minutes" value="<?= old($form, 'duration_minutes') ?>">
  <?php if (isset($errors['duration_minutes'])): ?><span class="error"><?= e($errors['duration_minutes']) ?></span><?php endif; ?>
  <label>Pass mark (%)</label><input type="number" name="pass_mark" value="<?= old($form, 'pass_mark') ?>">
  <?php if (isset($errors['pass_mark'])): ?><span class="error"><?= e($errors['pass_mark']) ?></span><?php endif; ?>
  <label>Status</label><select name="status">
    <?php foreach (['active', 'inactive'] as $s): ?><option <?= ($form['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <p><button type="reset" class="btn-grey">Reset</button> <button type="submit"><?= $editId ? 'Update' : 'Add exam' ?></button>
     <?php if ($editId): ?><a class="btn btn-grey" href="exams.php">Cancel</a><?php endif; ?></p>
</form>
</div>
<div class="panel table-wrap">
<h3>Exams</h3>
<table>
  <tr><th>ID</th><th>Title</th><th>Duration</th><th>Pass %</th><th>Questions</th><th>Status</th><th>Owner</th><th>Actions</th></tr>
  <?php foreach ($exams as $x): ?>
  <tr>
    <td><?= (int)$x['id'] ?></td><td><?= e($x['title']) ?></td><td><?= (int)$x['duration_minutes'] ?> min</td>
    <td><?= (int)$x['pass_mark'] ?></td><td><?= (int)$x['qcount'] ?></td>
    <td><span class="badge <?= $x['status'] === 'active' ? 'ok' : 'bad' ?>"><?= e($x['status']) ?></span></td>
    <td><?= e($x['username']) ?></td>
    <td class="row-actions">
      <a class="btn btn-sm" href="questions.php?exam_id=<?= (int)$x['id'] ?>">Questions</a>
      <a class="btn btn-sm btn-grey" href="exams.php?edit=<?= (int)$x['id'] ?>">Edit</a>
      <form method="post" class="inline" onsubmit="return confirm('Delete this exam and all its questions and results?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
        <button class="btn-danger btn-sm">Delete</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
