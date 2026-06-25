<?php
require_once '../includes/auth.php';
requireLogin();
$db  = getDB();
$uid = $_SESSION['user_id'];
$eid = (int)($_GET['id'] ?? 0);

// Load exam
$exam = $db->query("SELECT e.*,s.subject_name,s.time_limit_minutes FROM examinations e JOIN subjects s ON e.subject_id=s.id WHERE e.id=$eid AND e.is_active=1")->fetch_assoc();
if (!$exam) { header('Location: dashboard.php'); exit; }

// Check already taken
$taken = $db->query("SELECT id FROM exam_sessions WHERE user_id=$uid AND examination_id=$eid AND status='completed'")->fetch_row();
if ($taken) { header('Location: dashboard.php'); exit; }

// Load questions
$questions = $db->query("SELECT * FROM questions WHERE subject_id={$exam['subject_id']} ORDER BY RAND()")->fetch_all(MYSQLI_ASSOC);
if (empty($questions)) { header('Location: dashboard.php'); exit; }

// Handle submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answers = $_POST['answers'] ?? [];
    $score = 0;
    $total = count($questions);

    // Create session
    $sess_stmt = $db->prepare("INSERT INTO exam_sessions (user_id,examination_id,total_items) VALUES (?,?,?)");
    $sess_stmt->bind_param('iii', $uid, $eid, $total);
    $sess_stmt->execute();
    $session_id = $db->insert_id;

    // Score answers
    foreach ($questions as $q) {
        $selected = strtoupper($answers[$q['id']] ?? '');
        $correct  = $selected === $q['correct_answer'] ? 1 : 0;
        if ($correct) $score += $q['points'];
        $ans_stmt = $db->prepare("INSERT INTO student_answers (session_id,question_id,selected_answer,is_correct) VALUES (?,?,?,?)");
        $sel = $selected ?: null;
        $ans_stmt->bind_param('iisi', $session_id, $q['id'], $sel, $correct);
        $ans_stmt->execute();
    }

    $pct     = round($score / $total * 100, 2);
    $remarks = $pct >= $exam['passing_score'] ? 'Passed' : 'Failed';

    $update = $db->prepare("UPDATE exam_sessions SET score=?,percentage=?,remarks=?,status='completed',submitted_at=NOW() WHERE id=?");
    $update->bind_param('idsi', $score, $pct, $remarks, $session_id);
    $update->execute();

    header("Location: result.php?sid=$session_id");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title><?= htmlspecialchars($exam['exam_title']) ?> — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.2);--card-bg:rgba(255,255,255,.05);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);}
    .exam-header{position:sticky;top:0;z-index:50;background:rgba(13,27,42,.95);backdrop-filter:blur(10px);border-bottom:1px solid var(--border);padding:1rem 2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.8rem;}
    .exam-title{font-family:'Playfair Display',serif;font-size:1.1rem;}
    .timer{font-size:1.3rem;font-weight:700;color:var(--gold);letter-spacing:.04em;}
    .timer.danger{color:#f5a0a0;}
    .progress-bar{height:3px;background:rgba(255,255,255,.08);margin-bottom:0;}
    .progress-fill{height:100%;background:var(--gold);transition:width .3s;}
    .wrap{max-width:760px;margin:0 auto;padding:2rem 1.5rem 5rem;}
    .q-block{background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:1.5rem;margin-bottom:1.2rem;}
    .q-number{font-size:.72rem;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);margin-bottom:.5rem;}
    .q-text{font-size:.97rem;line-height:1.6;margin-bottom:1.2rem;}
    .options{display:flex;flex-direction:column;gap:.55rem;}
    .option-label{display:flex;align-items:flex-start;gap:.8rem;cursor:pointer;padding:.7rem .9rem;border-radius:9px;border:1px solid var(--border);transition:all .18s;}
    .option-label:hover{border-color:var(--gold);background:rgba(201,168,76,.06);}
    .option-label input[type=radio]{display:none;}
    .option-label input:checked + .opt-key{background:var(--gold);color:var(--navy);}
    .option-label:has(input:checked){border-color:var(--gold);background:rgba(201,168,76,.08);}
    .opt-key{min-width:26px;height:26px;border-radius:50%;background:rgba(255,255,255,.08);display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:700;flex-shrink:0;margin-top:.1rem;transition:all .18s;}
    .opt-text{font-size:.9rem;line-height:1.5;}
    .submit-bar{position:fixed;bottom:0;left:0;right:0;background:rgba(13,27,42,.97);border-top:1px solid var(--border);padding:1rem 2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.8rem;}
    .answered-count{color:var(--text-muted);font-size:.88rem;}
    .answered-count strong{color:var(--white);}
    .btn-submit{background:var(--gold);color:var(--navy);border:none;padding:.75rem 2rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.97rem;font-weight:600;cursor:pointer;transition:all .2s;}
    .btn-submit:hover{background:#e8c97e;}
  </style>
</head>
<body>
<div class="exam-header">
  <div class="exam-title"><?= htmlspecialchars($exam['exam_title']) ?></div>
  <div class="timer" id="timer">--:--</div>
</div>
<div class="progress-bar"><div class="progress-fill" id="progress" style="width:0%"></div></div>

<div class="wrap">
  <form method="POST" id="examForm">
  <?php foreach($questions as $i => $q): ?>
  <div class="q-block">
    <p class="q-number">Question <?= $i+1 ?> of <?= count($questions) ?></p>
    <p class="q-text"><?= nl2br(htmlspecialchars($q['question_text'])) ?></p>
    <div class="options">
      <?php foreach(['A','B','C','D'] as $opt): ?>
      <label class="option-label">
        <input type="radio" name="answers[<?=$q['id']?>]" value="<?=$opt?>" onchange="updateProgress()"/>
        <span class="opt-key"><?=$opt?></span>
        <span class="opt-text"><?=htmlspecialchars($q['option_'.strtolower($opt)])?></span>
      </label>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
  </form>
</div>

<div class="submit-bar">
  <p class="answered-count">Answered: <strong id="answeredNum">0</strong> / <?=count($questions)?></p>
  <button class="btn-submit" onclick="submitExam()">Submit Exam</button>
</div>

<script>
const totalQuestions = <?= count($questions) ?>;
const timeLimitSec   = <?= $exam['time_limit_minutes'] * 60 ?>;
let remaining = timeLimitSec;

function updateTimer() {
  const m = String(Math.floor(remaining/60)).padStart(2,'0');
  const s = String(remaining%60).padStart(2,'0');
  const el = document.getElementById('timer');
  el.textContent = m+':'+s;
  if (remaining <= 60) el.classList.add('danger');
  if (remaining <= 0) { submitExam(); return; }
  remaining--;
}
setInterval(updateTimer, 1000);
updateTimer();

function updateProgress() {
  const answered = document.querySelectorAll('input[type=radio]:checked').length;
  document.getElementById('answeredNum').textContent = answered;
  document.getElementById('progress').style.width = (answered/totalQuestions*100)+'%';
}

function submitExam() {
  if (!confirm('Are you sure you want to submit? You cannot change your answers after submission.')) return;
  document.getElementById('examForm').submit();
}
</script>
</body>
</html>
