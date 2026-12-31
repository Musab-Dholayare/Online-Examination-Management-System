# Online Examination System (PHP + MySQL)

## Setup (XAMPP / WAMP / Laragon)
1. Copy this folder to `htdocs/exam_system` (keep the name, or edit `BASE_URL` in `includes/functions.php`).
2. Start Apache + MySQL, open phpMyAdmin and import `database.sql`.
3. Edit `config/db.php` if your MySQL user/password differ.
4. Open http://localhost/exam_system/
5. Admin login: `admin` / `Admin@123` (change it!). New registrations are "not active" until the admin activates them in Manage Users.

## Structure
- index.php – public home (header, nav, left sidebar, content, footer; everything from DB)
- register.php, login.php (remember me cookie), forgot_password.php, logout.php
- css/style.css – single stylesheet; config/db.php – connection; includes/ – shared functions + layout
- dashboard/ – role-based control panel: users, exams, questions, announcements (insert/update/delete), available exams + take exam (students), results
- Session auto-expires after 5 minutes of inactivity (SESSION_TIMEOUT); a countdown is shown and the user is redirected to login with a message.

## Security practices used
PDO prepared statements, password_hash/password_verify, CSRF tokens, output escaping, session_regenerate_id on login, role checks, validated uploads.
