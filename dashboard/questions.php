<?php
/** questions.php - admin/teacher: insert, update, delete multiple-choice questions of one exam. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'teacher']);

$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$exam   = $examId ? exam_accessible($pdo, $examId) : false;
$pageTitle = 'Manage Questions';

// No exam chosen: show a picker
if (!$exam) {
    $sql = "SELECT id, title FROM exams " . ($_SESSION['user_type'] === 'admin' ? '' : 'WHERE created_by = ' . (int)$_SESSION['user_id']) . ' ORDER BY id DESC';
    $list = $pdo->query($sql)->fetchAll();
    require __DIR__ . '/layout_top.php';
    echo '<div class="panel"><h3>Choose an exam</h3><div class="exam-picker">';
    foreach ($list as $x) { echo '<a class="btn" href="questions.php?exam_id=' . (int)$x['id'] . '">' . e($x['title']) . '</a> '; }
    if (!$list) { echo '<p>No exams yet. <a href="exams.php">Create one</a>.</p>'; }
    echo '</div></div>';
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$errors = [];
$form = ['correct_option' => 'A'];
$editId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {                                   // DELETE
        $pdo->prepare('DELETE FROM questions WHERE id = ? AND exam_id = ?')->execute([(int)$_POST['id'], $examId]);
        set_flash('success', 'Question deleted.');
        redirect('questions.php?exam_id=' . $examId);
    }
    if ($action === 'save') {                                     // INSERT / UPDATE
        $editId = (int)($_POST['id'] ?? 0);
        $form = $_POST;
        $text = trim($_POST['question_text'] ?? '');
        if (strlen($text) < 5 || strlen($text) > 1000) { $errors['question_text'] = 'Question: 5-1000 characters.'; }
        foreach (['a', 'b', 'c', 'd'] as $o) {
            $v = trim($_POST['option_' . $o] ?? '');
            if ($v === '' || strlen($v) > 255) { $errors['option_' . $o] = 'Option ' . strtoupper($o) . ' is required (max 255).'; }
        }
        if (!in_array($_POST['correct_option'] ?? '', ['A', 'B', 'C', 'D'], true)) { $errors['correct_option'] = 'Choose the correct answer.'; }

        if (!$errors) {
            $vals = [$text, trim($_POST['option_a']), trim($_POST['option_b']), trim($_POST['option_c']), trim($_POST['option_d']), $_POST['correct_option']];
            if ($editId === 0) {
                $pdo->prepare('INSERT INTO questions (question_text,option_a,option_b,option_c,option_d,correct_option,exam_id) VALUES (?,?,?,?,?,?,?)')
                    ->execute(array_merge($vals, [$examId]));
                set_flash('success', 'Question added.');
            } else {
                $pdo->prepare('UPDATE questions SET question_text=?,option_a=?,option_b=?,option_c=?,option_d=?,correct_option=? WHERE id=? AND exam_id=?')
                    ->execute(array_merge($vals, [$editId, $examId]));
                set_flash('success', 'Question updated.');
            }
            redirect('questions.php?exam_id=' . $examId);
        }
    }
} elseif (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM questions WHERE id = ? AND exam_id = ?');
    $st->execute([(int)$_GET['edit'], $examId]);
    if ($row = $st->fetch()) { $form = $row; $editId = (int)$row['id']; }
}

$st = $pdo->prepare('SELECT * FROM questions WHERE exam_id = ? ORDER BY id');
$st->execute([$examId]);
$questions = $st->fetchAll();

$pageTitle = 'Questions: ' . $exam['title'];
require __DIR__ . '/layout_top.php';
?>
<p><a class="btn btn-grey" href="exams.php">&larr; Back to exams</a></p>
<div class="panel">
<h3><?= $editId ? 'Edit question' : 'Add question' ?></h3>
<form method="post" novalidate class="form-box wide" style="margin:0">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $editId ?>">
  <input type="hidden" name="exam_id" value="<?= $examId ?>">
  <label>Question</label><textarea name="question_text"><?= old($form, 'question_text') ?></textarea>
  <?php if (isset($errors['question_text'])): ?><span class="error"><?= e($errors['question_text']) ?></span><?php endif; ?>
  <?php foreach (['a', 'b', 'c', 'd'] as $o): ?>
    <label>Option <?= strtoupper($o) ?></label><input type="text" name="option_<?= $o ?>" value="<?= old($form, 'option_' . $o) ?>">
    <?php if (isset($errors['option_' . $o])): ?><span class="error"><?= e($errors['option_' . $o]) ?></span><?php endif; ?>
  <?php endforeach; ?>
  <label>Correct answer</label><select name="correct_option">
    <?php foreach (['A', 'B', 'C', 'D'] as $c): ?><option <?= ($form['correct_option'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select>
  <?php if (isset($errors['correct_option'])): ?><span class="error"><?= e($errors['correct_option']) ?></span><?php endif; ?>
  <p><button type="reset" class="btn-grey">Reset</button> <button type="submit"><?= $editId ? 'Update' : 'Add question' ?></button>
     <?php if ($editId): ?><a class="btn btn-grey" href="questions.php?exam_id=<?= $examId ?>">Cancel</a><?php endif; ?></p>
</form>
</div>
<div class="panel table-wrap">
<h3><?= count($questions) ?> question(s)</h3>
<table>
  <tr><th>#</th><th>Question</th><th>Options</th><th>Correct</th><th>Actions</th></tr>
  <?php foreach ($questions as $i => $q): ?>
  <tr>
    <td><?= $i + 1 ?></td><td><?= e($q['question_text']) ?></td>
    <td>A) <?= e($q['option_a']) ?><br>B) <?= e($q['option_b']) ?><br>C) <?= e($q['option_c']) ?><br>D) <?= e($q['option_d']) ?></td>
    <td><b><?= e($q['correct_option']) ?></b></td>
    <td class="row-actions">
      <a class="btn btn-sm" href="questions.php?exam_id=<?= $examId ?>&edit=<?= (int)$q['id'] ?>">Edit</a>
      <form method="post" class="inline" onsubmit="return confirm('Delete this question?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="exam_id" value="<?= $examId ?>">
        <input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><button class="btn-danger btn-sm">Delete</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
