<?php
/** take_exam.php - student: answer questions, server-side timer check, automatic grading. One attempt per exam. */
require_once __DIR__ . '/../includes/functions.php';
require_role(['student']);
$uid = (int)$_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? $_POST['exam_id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM exams WHERE id = ? AND status = 'active'");
$st->execute([$id]);
$exam = $st->fetch();
if (!$exam) { set_flash('error', 'Exam not found or not active.'); redirect('available_exams.php'); }

$st = $pdo->prepare('SELECT id FROM results WHERE user_id = ? AND exam_id = ?');
$st->execute([$uid, $id]);
if ($st->fetch()) { set_flash('error', 'You have already taken this exam.'); redirect('results.php'); }

$st = $pdo->prepare('SELECT * FROM questions WHERE exam_id = ? ORDER BY id');
$st->execute([$id]);
$questions = $st->fetchAll();
if (!$questions) { set_flash('error', 'This exam has no questions yet.'); redirect('available_exams.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $started = $_SESSION['exam_start'][$id] ?? 0;
    $late    = (time() - $started) > ($exam['duration_minutes'] * 60 + 60);   // 60s grace
    $score   = 0;
    if (!$late) {
        foreach ($questions as $q) {
            if (($_POST['q'][$q['id']] ?? '') === $q['correct_option']) { $score++; }
        }
    }
    $total = count($questions);
    $pct   = round($score / $total * 100, 2);
    try {
        $pdo->prepare('INSERT INTO results (user_id, exam_id, score, total, percentage, passed) VALUES (?,?,?,?,?,?)')
            ->execute([$uid, $id, $score, $total, $pct, $pct >= $exam['pass_mark'] ? 1 : 0]);
    } catch (PDOException $ex) { /* duplicate attempt: ignore */ }
    unset($_SESSION['exam_start'][$id]);
    set_flash($late ? 'error' : 'success', $late ? 'Time was over: submission not accepted (score 0).' : "Submitted! You scored $score / $total ($pct%).");
    redirect('results.php');
}

if (!isset($_SESSION['exam_start'][$id])) { $_SESSION['exam_start'][$id] = time(); }
$remaining = max(0, $exam['duration_minutes'] * 60 - (time() - $_SESSION['exam_start'][$id]));

$pageTitle = $exam['title'];
require __DIR__ . '/layout_top.php';
?>
<div class="exam-timer">Time left: <span id="examLeft"></span></div>
<form method="post" id="examForm">
  <?= csrf_field() ?><input type="hidden" name="exam_id" value="<?= $id ?>">
  <?php foreach ($questions as $i => $q): ?>
  <div class="q-block">
    <b><?= $i + 1 ?>. <?= e($q['question_text']) ?></b>
    <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $col): ?>
      <label><input type="radio" name="q[<?= (int)$q['id'] ?>]" value="<?= $letter ?>"> <?= $letter ?>) <?= e($q[$col]) ?></label>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <button type="submit" onclick="return confirm('Submit your answers?')">Submit exam</button>
</form>
<script>
var left = <?= (int)$remaining ?>, form = document.getElementById('examForm');
function fmt() { var m = Math.floor(left / 60), s = left % 60; document.getElementById('examLeft').textContent = m + ':' + (s < 10 ? '0' : '') + s; }
fmt();
setInterval(function () { left--; if (left <= 0) { form.submit(); } else { fmt(); } }, 1000);
/* keep the 5-minute login session alive while the exam is running */
setInterval(function () {
  fetch('keepalive.php', {credentials: 'same-origin'}).then(function (r) { if (r.ok) { sessionLeft = <?= (int)SESSION_TIMEOUT ?>; } });
}, 60000);
</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
