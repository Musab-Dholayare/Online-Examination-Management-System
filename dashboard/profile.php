<?php
/** profile.php - every logged-in user: view profile, change/remove profile picture, change password. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin', 'teacher', 'student']);
$uid = (int)$_SESSION['user_id'];
$pwErrors = [];

$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$uid]);
$me = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'picture') {                                   // UPDATE picture
        if (empty($_FILES['profile_picture']['name'])) {
            set_flash('error', 'Please choose a picture first.');
        } else {
            [$pic, $err] = upload_picture($_FILES['profile_picture']);
            if ($err) {
                set_flash('error', $err);
            } else {
                delete_picture($me['profile_picture']);
                $pdo->prepare('UPDATE users SET profile_picture = ? WHERE id = ?')->execute([$pic, $uid]);
                $_SESSION['picture'] = $pic;
                set_flash('success', 'Profile picture updated.');
            }
        }
        redirect('profile.php');
    }

    if ($action === 'remove_picture') {                            // remove picture
        delete_picture($me['profile_picture']);
        $pdo->prepare('UPDATE users SET profile_picture = NULL WHERE id = ?')->execute([$uid]);
        $_SESSION['picture'] = null;
        set_flash('success', 'Profile picture removed.');
        redirect('profile.php');
    }

    if ($action === 'password') {                                  // change password
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $me['password'])) { $pwErrors['current_password'] = 'Current password is wrong.'; }
        if (strlen($new) < 6 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $pwErrors['new_password'] = 'At least 6 characters with a letter and a number.';
        } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
            $pwErrors['confirm_password'] = 'Passwords do not match.';
        }
        if (!$pwErrors) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            set_flash('success', 'Password changed.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'My Profile';
require __DIR__ . '/layout_top.php';
?>
<div class="panel profile-card">
  <div id="bigAvatar"><?= avatar_html($me['profile_picture'], $me['first_name'] . ' ' . $me['last_name'], 120) ?></div>
  <dl>
    <dt>Name</dt><dd><?= e($me['first_name'] . ' ' . $me['last_name']) ?></dd>
    <dt>Username</dt><dd><?= e($me['username']) ?></dd>
    <dt>Email</dt><dd><?= e($me['email']) ?></dd>
    <dt>Phone</dt><dd><?= e($me['phone']) ?></dd>
    <dt>Sex</dt><dd><?= e($me['sex']) ?></dd>
    <dt>Type</dt><dd><span class="badge"><?= e($me['user_type']) ?></span></dd>
    <dt>Status</dt><dd><span class="badge <?= $me['status'] === 'active' ? 'ok' : 'bad' ?>"><?= e($me['status']) ?></span></dd>
  </dl>
</div>

<div class="panel">
  <h3>Profile picture</h3>
  <form method="post" enctype="multipart/form-data" class="pic-upload">
    <?= csrf_field() ?><input type="hidden" name="action" value="picture">
    <div style="flex:1">
      <label for="picInput">Choose a new picture <small>(JPG/PNG/GIF, max 2MB)</small></label>
      <input type="file" id="picInput" name="profile_picture" accept="image/*">
      <p style="margin-bottom:0"><button type="submit">Upload picture</button></p>
    </div>
  </form>
  <?php if ($me['profile_picture']): ?>
    <form method="post" style="margin-top:12px" onsubmit="return confirm('Remove your profile picture?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="remove_picture">
      <button class="btn-danger btn-sm">Remove picture</button>
    </form>
  <?php endif; ?>
</div>

<div class="panel">
  <h3>Change password</h3>
  <form method="post" novalidate class="form-box" style="margin:0">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label>Current password</label><input type="password" name="current_password">
    <?php if (isset($pwErrors['current_password'])): ?><span class="error"><?= e($pwErrors['current_password']) ?></span><?php endif; ?>
    <label>New password</label><input type="password" name="new_password">
    <?php if (isset($pwErrors['new_password'])): ?><span class="error"><?= e($pwErrors['new_password']) ?></span><?php endif; ?>
    <label>Confirm new password</label><input type="password" name="confirm_password">
    <?php if (isset($pwErrors['confirm_password'])): ?><span class="error"><?= e($pwErrors['confirm_password']) ?></span><?php endif; ?>
    <p><button type="submit">Change password</button></p>
  </form>
</div>
<script>
/* preview the chosen picture before uploading */
document.getElementById('picInput').addEventListener('change', function () {
  var f = this.files[0];
  if (!f || f.type.indexOf('image/') !== 0) { return; }
  var r = new FileReader();
  r.onload = function (ev) { document.getElementById('bigAvatar').innerHTML = '<img class="avatar" style="width:120px;height:120px" src="' + ev.target.result + '" alt="">'; };
  r.readAsDataURL(f);
});
</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
