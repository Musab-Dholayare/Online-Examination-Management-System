<?php
/** login.php - authenticate with session + "remember me" cookie (stores username only, never the password). */
require_once __DIR__ . '/includes/functions.php';

// Redirected here because the session timed out: clear anything left over
if (isset($_GET['expired'])) {
    if (isset($_SESSION['user_id'])) { destroy_session(); session_start(); }
    $notice = 'Your session expired after 5 minutes of inactivity. Please log in again.';
} elseif (isset($_GET['login'])) {
    $notice = 'Please log in to access that page.';
} elseif (isset($_GET['loggedout'])) {
    $notice = 'You have been logged out.';
}

if (isset($_SESSION['user_id']) && !isset($_GET['expired'])) { redirect('dashboard/index.php'); }

$errors = [];
$username = $_COOKIE['remember_user'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '') { $errors['username'] = 'Username is required.'; }
    if ($password === '') { $errors['password'] = 'Password is required.'; }

    if (!$errors) {
        $st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([$username]);
        $user = $st->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors['login'] = 'Invalid username or password.';
        } elseif ($user['status'] !== 'active') {
            $errors['login'] = 'Your account is not active. Contact the administrator.';
        } else {
            session_regenerate_id(true);             // prevent session fixation
            $_SESSION['user_id']       = (int)$user['id'];
            $_SESSION['username']      = $user['username'];
            $_SESSION['full_name']     = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_type']     = $user['user_type'];
            $_SESSION['picture']       = $user['profile_picture'];
            $_SESSION['last_activity'] = time();
            $_SESSION['prev_login']    = $_COOKIE['last_login'] ?? null;

            // Cookies: remember username (30 days) and last login time
            if (!empty($_POST['remember'])) {
                setcookie('remember_user', $user['username'], ['expires' => time() + 86400 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
            } else {
                setcookie('remember_user', '', time() - 3600, '/');
            }
            setcookie('last_login', date('d M Y H:i'), ['expires' => time() + 86400 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);

            redirect('dashboard/index.php');
        }
    }
}
$pageTitle = 'Login';
require __DIR__ . '/includes/auth_top.php';
?>
<div class="form-box auth-card">
<div class="form-head"><h2>Sign in to portal</h2><p>Enter your username and password to continue.</p></div>
<?php show_flash(); ?>
<?php if (!empty($notice)): ?><div class="alert alert-warning"><?= e($notice) ?></div><?php endif; ?>
<?php if (isset($errors['login'])): ?><div class="alert alert-error"><?= e($errors['login']) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <label>Username</label>
  <input type="text" name="username" value="<?= e($username) ?>" required>
  <?php if (isset($errors['username'])): ?><span class="error"><?= e($errors['username']) ?></span><?php endif; ?>

  <label>Password</label>
  <input type="password" name="password" required>
  <?php if (isset($errors['password'])): ?><span class="error"><?= e($errors['password']) ?></span><?php endif; ?>

  <div class="check"><input type="checkbox" id="remember" name="remember" <?= isset($_COOKIE['remember_user']) ? 'checked' : '' ?>>
    <label for="remember" style="margin:0;font-weight:normal">Remember me</label></div>

  <button type="submit" class="btn-block">Login</button>
  <div class="links"><a href="register.php">Sign up</a><a href="forgot_password.php">Forgot password?</a></div>
</form>
</div>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
