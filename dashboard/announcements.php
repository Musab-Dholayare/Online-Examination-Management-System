<?php
/** announcements.php - admin: insert, update, delete announcements shown on the home page. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin']);
$errors = [];
$form = [];
$editId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([(int)$_POST['id']]);
        set_flash('success', 'Announcement deleted.');
        redirect('announcements.php');
    }
    if (($_POST['action'] ?? '') === 'save') {
        $editId = (int)($_POST['id'] ?? 0);
        $form = $_POST;
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        if (strlen($title) < 3 || strlen($title) > 150) { $errors['title'] = 'Title: 3-150 characters.'; }
        if (strlen($body) < 5 || strlen($body) > 3000) { $errors['body'] = 'Message: 5-3000 characters.'; }
        if (!$errors) {
            if ($editId === 0) {
                $pdo->prepare('INSERT INTO announcements (title, body) VALUES (?, ?)')->execute([$title, $body]);
                set_flash('success', 'Announcement added.');
            } else {
                $pdo->prepare('UPDATE announcements SET title=?, body=? WHERE id=?')->execute([$title, $body, $editId]);
                set_flash('success', 'Announcement updated.');
            }
            redirect('announcements.php');
        }
    }
} elseif (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM announcements WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    if ($row = $st->fetch()) { $form = $row; $editId = (int)$row['id']; }
}
$items = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC')->fetchAll();
$pageTitle = 'Announcements';
require __DIR__ . '/layout_top.php';
?>
<div class="panel">
<h3><?= $editId ? 'Edit announcement' : 'Add announcement' ?></h3>
<form method="post" novalidate class="form-box wide" style="margin:0">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $editId ?>">
  <label>Title</label><input type="text" name="title" value="<?= old($form, 'title') ?>">
  <?php if (isset($errors['title'])): ?><span class="error"><?= e($errors['title']) ?></span><?php endif; ?>
  <label>Message</label><textarea name="body"><?= old($form, 'body') ?></textarea>
  <?php if (isset($errors['body'])): ?><span class="error"><?= e($errors['body']) ?></span><?php endif; ?>
  <p><button type="reset" class="btn-grey">Reset</button> <button type="submit"><?= $editId ? 'Update' : 'Publish' ?></button>
     <?php if ($editId): ?><a class="btn btn-grey" href="announcements.php">Cancel</a><?php endif; ?></p>
</form>
</div>
<div class="panel table-wrap"><table>
  <tr><th>ID</th><th>Title</th><th>Date</th><th>Actions</th></tr>
  <?php foreach ($items as $a): ?>
  <tr><td><?= (int)$a['id'] ?></td><td><?= e($a['title']) ?></td><td><?= e($a['created_at']) ?></td>
    <td class="row-actions"><a class="btn btn-sm" href="announcements.php?edit=<?= (int)$a['id'] ?>">Edit</a>
      <form method="post" class="inline" onsubmit="return confirm('Delete this announcement?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
        <button class="btn-danger btn-sm">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
