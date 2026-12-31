<?php
/**
 * forgot_password.php - reset a password by proving username + registered email.
 * (A production system would e-mail a one-time token instead.)
 */
require_once __DIR__ . '/includes/functions.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $pw       = $_POST['password'] ?? '';

    if ($username === '') { $errors['username'] = 'Username is required.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Enter a valid email.'; }
    if (strlen($pw) < 6 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        $errors['password'] = 'Password: at least 6 characters with a letter and a number.';
    } elseif ($pw !== ($_POST['confirm_password'] ?? '')) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE username = ? AND email = ?');
        $st->execute([$username, $email]);
        $row = $st->fetch();
        if ($row) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($pw, PASSWORD_DEFAULT), $row['id']]);
            set_flash('success', 'Password changed. You can log in now.');
            redirect('login.php');
        }
        $errors['match'] = 'Username and email do not match any account.';
    }
}
$pageTitle = 'Forgot password';
require __DIR__ . '/includes/auth_top.php';
?>
<div class="form-box auth-card">
<div class="form-head"><h2>Reset password</h2><p>Enter your username and registered email</p></div>
<?php if (isset($errors['match'])): ?><div class="alert alert-error"><?= e($errors['match']) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <label>Username</label>
  <input type="text" name="username" value="<?= old($_POST, 'username') ?>" required>
  <?php if (isset($errors['username'])): ?><span class="error"><?= e($errors['username']) ?></span><?php endif; ?>
  <label>Registered email</label>
  <input type="email" name="email" value="<?= old($_POST, 'email') ?>" required>
  <?php if (isset($errors['email'])): ?><span class="error"><?= e($errors['email']) ?></span><?php endif; ?>
  <label>New password</label>
  <input type="password" name="password" required>
  <?php if (isset($errors['password'])): ?><span class="error"><?= e($errors['password']) ?></span><?php endif; ?>
  <label>Confirm new password</label>
  <input type="password" name="confirm_password" required>
  <?php if (isset($errors['confirm_password'])): ?><span class="error"><?= e($errors['confirm_password']) ?></span><?php endif; ?>
  <button type="submit" class="btn-block">Reset password</button>
  <div class="links"><a href="login.php">Back to login</a></div>
</form>
</div>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
