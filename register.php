<?php
/** register.php - public user registration. New accounts start as "not active" until an admin approves. */
require_once __DIR__ . '/includes/functions.php';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_POST['status'] = 'not active';   // forced: visitors cannot activate themselves
    // Only student/teacher can self-register; admins are created in the dashboard
    $errors = validate_user_input($pdo, $_POST, null, true, ['student', 'teacher']);

    $pic = null;
    if (!$errors && !empty($_FILES['profile_picture']['name'])) {
        [$pic, $picErr] = upload_picture($_FILES['profile_picture']);
        if ($picErr) { $errors['profile_picture'] = $picErr; }
    }

    if (!$errors) {
        $st = $pdo->prepare('INSERT INTO users (first_name,last_name,sex,username,password,phone,email,profile_picture,user_type,status)
                             VALUES (?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            trim($_POST['first_name']), trim($_POST['last_name']), $_POST['sex'], trim($_POST['username']),
            password_hash($_POST['password'], PASSWORD_DEFAULT), trim($_POST['phone']), trim($_POST['email']),
            $pic, $_POST['user_type'], 'not active',
        ]);
        set_flash('success', 'Registration successful. Wait for an administrator to activate your account.');
        redirect('login.php');
    }
}
$pageTitle = 'Register';
require __DIR__ . '/includes/auth_top.php';
$fields = function ($key, $label, $type = 'text') use ($errors) {
    $val = $type === 'password' ? '' : old($_POST, $key);
    echo '<div><label>' . $label . '</label><input type="' . $type . '" name="' . $key . '" value="' . $val . '">';
    if (isset($errors[$key])) { echo '<span class="error">' . e($errors[$key]) . '</span>'; }
    echo '</div>';
};
?>
<div class="form-box wide auth-card">
<div class="form-head"><h2>Create your account</h2><p>Fill in your details. An administrator will activate your account.</p></div>
<form method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <div class="pic-upload">
    <span id="previewBox"><?= avatar_html(null, 'New User', 84) ?></span>
    <div>
      <label for="picInput">Profile picture <small>(optional, JPG/PNG/GIF, max 2MB)</small></label>
      <input type="file" id="picInput" name="profile_picture" accept="image/*">
      <?php if (isset($errors['profile_picture'])): ?><span class="error"><?= e($errors['profile_picture']) ?></span><?php endif; ?>
    </div>
  </div>

  <div class="form-grid">
    <?php $fields('first_name', 'First name'); $fields('last_name', 'Last name'); ?>
    <div><label>Sex</label>
      <select name="sex">
        <option value="">-- select --</option>
        <?php foreach (['Male', 'Female'] as $sx): ?><option <?= ($_POST['sex'] ?? '') === $sx ? 'selected' : '' ?>><?= $sx ?></option><?php endforeach; ?>
      </select>
      <?php if (isset($errors['sex'])): ?><span class="error"><?= e($errors['sex']) ?></span><?php endif; ?></div>
    <?php $fields('username', 'Username'); $fields('password', 'Password', 'password'); $fields('confirm_password', 'Confirm password', 'password');
          $fields('phone', 'Phone'); $fields('email', 'Email', 'email'); ?>
    <div><label>User type</label>
      <select name="user_type">
        <?php foreach (['student', 'teacher'] as $t): ?><option value="<?= $t ?>" <?= ($_POST['user_type'] ?? 'student') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
      </select>
      <?php if (isset($errors['user_type'])): ?><span class="error"><?= e($errors['user_type']) ?></span><?php endif; ?></div>
    <div><label>Status</label><select disabled><option>not active (admin activates)</option></select></div>
  </div>

  <p style="margin-top:22px;display:flex;gap:10px">
    <button type="reset" class="btn-grey" onclick="setTimeout(resetPreview,0)">Reset</button>
    <button type="submit" style="flex:1">Submit</button>
  </p>
  <p style="text-align:center">Already registered? <a href="login.php">Login</a></p>
</form>
</div>
<script>
/* live preview of the chosen profile picture */
var box = document.getElementById('previewBox'), startHtml = box.innerHTML;
document.getElementById('picInput').addEventListener('change', function () {
  var f = this.files[0];
  if (!f || f.type.indexOf('image/') !== 0) { box.innerHTML = startHtml; return; }
  var r = new FileReader();
  r.onload = function (ev) { box.innerHTML = '<img class="avatar" style="width:84px;height:84px" src="' + ev.target.result + '" alt="">'; };
  r.readAsDataURL(f);
});
function resetPreview() { box.innerHTML = startHtml; }
</script>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
