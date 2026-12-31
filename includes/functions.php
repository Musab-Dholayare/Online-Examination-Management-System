<?php
/**
 * functions.php - shared helpers: sessions, auth, CSRF, validation, uploads.
 */
require_once __DIR__ . '/../config/db.php';

define('SESSION_TIMEOUT', 300);        // 5 minutes of inactivity
define('BASE_URL', '/exam_system');    // change if folder name differs

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Escape output (prevents XSS). */
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

/** Redirect and stop. */
function redirect($url) { header('Location: ' . $url); exit; }

/** Flash messages shown once. */
function set_flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

/** CSRF protection for every POST form. */
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        http_response_code(400);
        die('Invalid request token. Go back and try again.');
    }
}

/** Completely destroy the session and its cookie. */
function destroy_session() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    setcookie('last_login', '', time() - 3600, '/');
    session_destroy();
}

/** Auto-expire the session after SESSION_TIMEOUT seconds of inactivity. */
function check_session_timeout() {
    if (isset($_SESSION['user_id'])) {
        if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
            destroy_session();
            redirect(BASE_URL . '/login.php?expired=1');
        }
        $_SESSION['last_activity'] = time();
    }
}

/** Require a logged-in user whose type is in $roles. */
function require_role(array $roles) {
    check_session_timeout();
    if (!isset($_SESSION['user_id'])) {
        redirect(BASE_URL . '/login.php?login=required');
    }
    if (!in_array($_SESSION['user_type'], $roles, true)) {
        http_response_code(403);
        die('Access denied. <a href="' . BASE_URL . '/dashboard/index.php">Back to dashboard</a>');
    }
}

/** Keep the old value of a form field after a failed submit. */
function old(array $src, $key, $default = '') { return e($src[$key] ?? $default); }

/**
 * Upload a profile picture. Returns [filename|null, error|null].
 */
function upload_picture(array $file) {
    if ($file['error'] !== UPLOAD_ERR_OK) { return [null, 'Upload failed.']; }
    if ($file['size'] > 2 * 1024 * 1024) { return [null, 'Picture must be 2MB or smaller.']; }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Only JPG, PNG or GIF images are allowed.'];
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        return [null, 'Could not save the picture.'];
    }
    return [$name, null];
}

/** Delete an uploaded picture file safely. */
function delete_picture($name) {
    if ($name && preg_match('/^[a-f0-9]+\.(jpg|jpeg|png|gif)$/', $name)) {
        @unlink(__DIR__ . '/../uploads/' . $name);
    }
}

/**
 * Validate user form input (used by registration and dashboard).
 * @return array field => error message (empty array = valid)
 */
function validate_user_input(PDO $pdo, array $in, $editId, $requirePassword, array $allowedTypes) {
    $err = [];
    $id  = (int)($editId ?? 0);

    if (!preg_match("/^[A-Za-z][A-Za-z\s'-]{1,49}$/", trim($in['first_name'] ?? ''))) {
        $err['first_name'] = 'First name: 2-50 letters only.';
    }
    if (!preg_match("/^[A-Za-z][A-Za-z\s'-]{1,49}$/", trim($in['last_name'] ?? ''))) {
        $err['last_name'] = 'Last name: 2-50 letters only.';
    }
    if (!in_array($in['sex'] ?? '', ['Male', 'Female'], true)) {
        $err['sex'] = 'Please select sex.';
    }

    $username = trim($in['username'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
        $err['username'] = 'Username: 4-20 letters, numbers or underscore.';
    } else {
        $st = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
        $st->execute([$username, $id]);
        if ($st->fetch()) { $err['username'] = 'Username already taken.'; }
    }

    $pw = $in['password'] ?? '';
    if ($requirePassword || $pw !== '') {
        if (strlen($pw) < 6 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
            $err['password'] = 'Password: at least 6 characters with a letter and a number.';
        } elseif ($pw !== ($in['confirm_password'] ?? '')) {
            $err['confirm_password'] = 'Passwords do not match.';
        }
    }

    if (!preg_match('/^\+?[0-9]{7,15}$/', trim($in['phone'] ?? ''))) {
        $err['phone'] = 'Phone: 7-15 digits, optional leading +.';
    }

    $email = trim($in['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $err['email'] = 'Enter a valid email address.';
    } else {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $st->execute([$email, $id]);
        if ($st->fetch()) { $err['email'] = 'Email already registered.'; }
    }

    if (!in_array($in['user_type'] ?? '', $allowedTypes, true)) {
        $err['user_type'] = 'Select a valid user type.';
    }
    if (!in_array($in['status'] ?? '', ['active', 'not active'], true)) {
        $err['status'] = 'Select a valid status.';
    }
    return $err;
}

/** Can the current user manage this exam? (admin = all, teacher = own) */
function exam_accessible(PDO $pdo, $examId) {
    $st = $pdo->prepare('SELECT * FROM exams WHERE id = ?');
    $st->execute([(int)$examId]);
    $exam = $st->fetch();
    if (!$exam) { return false; }
    if ($_SESSION['user_type'] === 'admin' || (int)$exam['created_by'] === (int)$_SESSION['user_id']) {
        return $exam;
    }
    return false;
}

/** Avatar: uploaded picture, or rounded square with the user's initials. */
function avatar_html($picture, $name, $size = 38) {
    $px = (int)$size;
    $style = 'width:' . $px . 'px;height:' . $px . 'px';
    if ($picture) {
        return '<img class="avatar" style="' . $style . '" src="' . BASE_URL . '/uploads/' . e($picture) . '" alt="">';
    }
    $words = preg_split('/\s+/', trim((string)$name)) ?: [];
    $ini = '';
    foreach (array_slice($words, 0, 2) as $w) { $ini .= mb_strtoupper(mb_substr($w, 0, 1)); }
    return '<span class="avatar avatar-ph" style="' . $style . ';font-size:' . max(11, round($px * 0.36)) . 'px">' . e($ini ?: '?') . '</span>';
}

/** Inline SVG icon (Lucide-style outline icons). */
function icon($name, $size = 18) {
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'exams'     => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4M12 16h4M8 11h.01M8 16h.01"/>',
        'question'  => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
        'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'cap'       => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'award'     => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
        'user'      => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'menu'      => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'home'      => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'check'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m22 4-10 10-3-3"/>',
        'file'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'book'      => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    ];
    $px = (int)$size;
    return '<svg class="ico" width="' . $px . '" height="' . $px . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Brand mark + name (logo). */
function brand_html($inverted = true) {
    return '<div class="brand' . ($inverted ? ' brand-inv' : '') . '"><span class="brand-mark">'
        . '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V6l8 5 8-5v13"/><path d="M4 19h16"/><circle cx="12" cy="5.5" r="1.5" fill="currentColor" stroke="none"/></svg>'
        . '</span><span class="brand-text"><b>Online Examination</b><small>Management System</small></span></div>';
}

/** Google Fonts link used by all layouts. */
function font_links() {
    return '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
         . '<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">';
}
