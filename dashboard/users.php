<?php
/** users.php - admin: list, insert, update, delete users and set status. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin']);
$errors = [];
$form   = ['sex' => 'Male', 'user_type' => 'student', 'status' => 'active'];
$editId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {                                   // DELETE
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            set_flash('error', 'You cannot delete your own account.');
        } else {
            $st = $pdo->prepare('SELECT profile_picture FROM users WHERE id = ?');
            $st->execute([$id]);
            delete_picture($st->fetchColumn());
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            set_flash('success', 'User deleted.');
        }
        redirect('users.php');
    }

    if ($action === 'save') {                                     // INSERT / UPDATE
        $editId = (int)($_POST['id'] ?? 0);
        $form   = $_POST;
        $errors = validate_user_input($pdo, $_POST, $editId ?: null, $editId === 0, ['admin', 'teacher', 'student']);
        $pic = null;
        if (!$errors && !empty($_FILES['profile_picture']['name'])) {
            [$pic, $picErr] = upload_picture($_FILES['profile_picture']);
            if ($picErr) { $errors['profile_picture'] = $picErr; }
        }
        if (!$errors) {
            $vals = [trim($_POST['first_name']), trim($_POST['last_name']), $_POST['sex'], trim($_POST['username']),
                     trim($_POST['phone']), trim($_POST['email']), $_POST['user_type'], $_POST['status']];
            if ($editId === 0) {
                $st = $pdo->prepare('INSERT INTO users (first_name,last_name,sex,username,phone,email,user_type,status,password,profile_picture)
                                     VALUES (?,?,?,?,?,?,?,?,?,?)');
                $st->execute(array_merge($vals, [password_hash($_POST['password'], PASSWORD_DEFAULT), $pic]));
                set_flash('success', 'User added.');
            } else {
                $pdo->prepare('UPDATE users SET first_name=?,last_name=?,sex=?,username=?,phone=?,email=?,user_type=?,status=? WHERE id=?')
                    ->execute(array_merge($vals, [$editId]));
                if ($_POST['password'] !== '') {
                    $pdo->prepare('UPDATE users SET password=? WHERE id=?')
                        ->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $editId]);
                }
                if ($pic) {
                    $st = $pdo->prepare('SELECT profile_picture FROM users WHERE id=?');
                    $st->execute([$editId]);
                    delete_picture($st->fetchColumn());
                    $pdo->prepare('UPDATE users SET profile_picture=? WHERE id=?')->execute([$pic, $editId]);
                }
                set_flash('success', 'User updated.');
            }
            redirect('users.php');
        }
    }
} elseif (isset($_GET['edit'])) {                                 // load row into the form
    $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    if ($row = $st->fetch()) { $form = $row; $editId = (int)$row['id']; }
}

$users = $pdo->query('SELECT * FROM users ORDER BY id DESC')->fetchAll();   // SELECT
$pageTitle = 'Manage Users';
require __DIR__ . '/layout_top.php';
?>
<div class="panel">
<h3><?= $editId ? 'Edit user #' . $editId : 'Add user' ?></h3>
<form method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= $editId ?>">
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:0 18px">
    <div><label>First name</label><input type="text" name="first_name" value="<?= old($form, 'first_name') ?>">
      <?php if (isset($errors['first_name'])): ?><span class="error"><?= e($errors['first_name']) ?></span><?php endif; ?></div>
    <div><label>Last name</label><input type="text" name="last_name" value="<?= old($form, 'last_name') ?>">
      <?php if (isset($errors['last_name'])): ?><span class="error"><?= e($errors['last_name']) ?></span><?php endif; ?></div>
    <div><label>Sex</label><select name="sex">
      <?php foreach (['Male', 'Female'] as $s): ?><option <?= ($form['sex'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
      <?php if (isset($errors['sex'])): ?><span class="error"><?= e($errors['sex']) ?></span><?php endif; ?></div>
    <div><label>Username</label><input type="text" name="username" value="<?= old($form, 'username') ?>">
      <?php if (isset($errors['username'])): ?><span class="error"><?= e($errors['username']) ?></span><?php endif; ?></div>
    <div><label>Password <?= $editId ? '(leave blank to keep)' : '' ?></label><input type="password" name="password">
      <?php if (isset($errors['password'])): ?><span class="error"><?= e($errors['password']) ?></span><?php endif; ?></div>
    <div><label>Confirm password</label><input type="password" name="confirm_password">
      <?php if (isset($errors['confirm_password'])): ?><span class="error"><?= e($errors['confirm_password']) ?></span><?php endif; ?></div>
    <div><label>Phone</label><input type="text" name="phone" value="<?= old($form, 'phone') ?>">
      <?php if (isset($errors['phone'])): ?><span class="error"><?= e($errors['phone']) ?></span><?php endif; ?></div>
    <div><label>Email</label><input type="email" name="email" value="<?= old($form, 'email') ?>">
      <?php if (isset($errors['email'])): ?><span class="error"><?= e($errors['email']) ?></span><?php endif; ?></div>
    <div><label>Profile picture <?= $editId ? avatar_html($form['profile_picture'] ?? null, ($form['first_name'] ?? '') . ' ' . ($form['last_name'] ?? ''), 24) : '' ?></label><input type="file" name="profile_picture" accept="image/*">
      <?php if (isset($errors['profile_picture'])): ?><span class="error"><?= e($errors['profile_picture']) ?></span><?php endif; ?></div>
    <div><label>User type</label><select name="user_type">
      <?php foreach (['admin', 'teacher', 'student'] as $t): ?><option <?= ($form['user_type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
    <div><label>Status</label><select name="status">
      <?php foreach (['active', 'not active'] as $t): ?><option <?= ($form['status'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
  </div>
  <p><button type="reset" class="btn-grey">Reset</button>
     <button type="submit"><?= $editId ? 'Update' : 'Add user' ?></button>
     <?php if ($editId): ?><a class="btn btn-grey" href="users.php">Cancel</a><?php endif; ?></p>
</form>
</div>

<div class="panel table-wrap">
<h3>All users (<?= count($users) ?>)</h3>
<table>
  <tr><th>ID</th><th>Photo</th><th>Name</th><th>Username</th><th>Contact</th><th>Type</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($users as $u): ?>
  <tr>
    <td><?= (int)$u['id'] ?></td>
    <td><?= avatar_html($u['profile_picture'], $u['first_name'] . ' ' . $u['last_name'], 40) ?></td>
    <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?><br><small><?= e($u['sex']) ?></small></td>
    <td><?= e($u['username']) ?></td>
    <td><?= e($u['email']) ?><br><small><?= e($u['phone']) ?></small></td>
    <td><?= e($u['user_type']) ?></td>
    <td><span class="badge <?= $u['status'] === 'active' ? 'ok' : 'bad' ?>"><?= e($u['status']) ?></span></td>
    <td class="row-actions">
      <a class="btn btn-sm" href="users.php?edit=<?= (int)$u['id'] ?>">Edit</a>
      <form method="post" class="inline" onsubmit="return confirm('Delete this user?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <button class="btn-danger btn-sm">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
