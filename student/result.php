<?php
require_once '../includes/auth.php';
requireLogin();
$db  = getDB();
$uid = $_SESSION['user_id'];
$sid = (int)($_GET['sid'] ?? 0);

$session = $db->query("
    SELECT es.*, e.exam_title, e.passing_score, s.subject_name
    FROM exam_sessions es
    JOIN examinations e ON es.examination_id=e.id
    JOIN subjects s ON e.subject_id=s.id
    WHERE es.id=$sid AND es.user_id=$uid
")->fetch_assoc();

if (!$session) { header('Location: dashboard.php'); exit; }

// Get answers with correct answers
$answers = $db->query("
    SELECT sa.*, q.question_text, q.correct_answer, q.option_a, q.option_b, q.option_c, q.option_d
    FROM student_answers sa
    JOIN questions q ON sa.question_id=q.id
    WHERE sa.session_id=$sid
")->fetch_all(MYSQLI_ASSOC);

$passed = $session['remarks'] === 'Passed';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Exam Result — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.2);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);padding:2rem;}
    .result-card{max-width:700px;margin:0 auto;}
    .result-hero{text-align:center;padding:3rem 2rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:18px;margin-bottom:2rem;}
    .result-icon{font-size:4rem;margin-bottom:1rem;}
    .result-hero h1{font-family:'Playfair Display',serif;font-size:2rem;margin-bottom:.3rem;}
    .subject{color:var(--text-muted);margin-bottom:1.5rem;}
    .score-display{font-family:'Playfair Display',serif;font-size:4.5rem;color:var(--gold);line-height:1;}
    .score-label{color:var(--text-muted);font-size:.85rem;margin-top:.3rem;}
    .remarks-badge{display:inline-block;padding:.4rem 1.2rem;border-radius:100px;font-size:1rem;font-weight:600;margin-top:1rem;}
    .pass-badge{background:rgba(63,186,116,.15);color:#7de3a9;border:1px solid rgba(63,186,116,.3);}
    .fail-badge{background:rgba(224,82,82,.12);color:#f5a0a0;border:1px solid rgba(224,82,82,.3);}
    .stats-row{display:flex;justify-content:center;gap:2.5rem;margin-top:1.5rem;flex-wrap:wrap;}
    .stat{text-align:center;}
    .stat strong{display:block;font-size:1.3rem;}
    .stat span{font-size:.78rem;color:var(--text-muted);}
    .review-section{margin-top:2rem;}
    .review-section h2{font-family:'Playfair Display',serif;font-size:1.3rem;margin-bottom:1rem;}
    .answer-block{background:rgba(255,255,255,.03);border:1px solid var(--border);border-radius:12px;padding:1.2rem;margin-bottom:.8rem;}
    .answer-block.correct{border-color:rgba(63,186,116,.3);}
    .answer-block.wrong{border-color:rgba(224,82,82,.3);}
    .q-num{font-size:.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;}
    .q-text{font-size:.92rem;margin:.3rem 0 .8rem;line-height:1.5;}
    .ans-row{font-size:.85rem;display:flex;gap:.5rem;align-items:flex-start;}
    .ans-row+.ans-row{margin-top:.3rem;}
    .tag{padding:.15rem .6rem;border-radius:4px;font-size:.72rem;font-weight:600;}
    .tag-your{background:rgba(255,255,255,.1);}
    .tag-correct{background:rgba(63,186,116,.2);color:#7de3a9;}
    .tag-wrong{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .btn{display:inline-block;padding:.7rem 1.6rem;border-radius:8px;font-size:.9rem;font-weight:500;text-decoration:none;transition:all .2s;}
    .btn-gold{background:var(--gold);color:var(--navy);}
    .btn-gold:hover{background:#e8c97e;}
    .actions{display:flex;gap:1rem;justify-content:center;margin-top:2rem;flex-wrap:wrap;}
    @media(max-width:480px){.score-display{font-size:3rem;}}
  </style>
</head>
<body>
<div class="result-card">
  <div class="result-hero">
    <div class="result-icon"><?= $passed?'🎉':'📋' ?></div>
    <h1><?= htmlspecialchars($session['exam_title']) ?></h1>
    <p class="subject"><?= htmlspecialchars($session['subject_name']) ?></p>
    <div class="score-display"><?= $session['percentage'] ?>%</div>
    <p class="score-label"><?= $session['score'] ?> out of <?= $session['total_items'] ?> items</p>
    <div class="remarks-badge <?= $passed?'pass-badge':'fail-badge' ?>"><?= $session['remarks'] ?></div>
    <div class="stats-row">
      <div class="stat"><strong><?= $session['passing_score'] ?>%</strong><span>Passing Score</span></div>
      <div class="stat"><strong><?= $session['score'] ?></strong><span>Correct</span></div>
      <div class="stat"><strong><?= $session['total_items'] - $session['score'] ?></strong><span>Wrong</span></div>
    </div>
  </div>

  <div class="review-section">
    <h2>Answer Review</h2>
    <?php foreach($answers as $i => $a):
      $optMap = ['A'=>$a['option_a'],'B'=>$a['option_b'],'C'=>$a['option_c'],'D'=>$a['option_d']];
    ?>
    <div class="answer-block <?= $a['is_correct']?'correct':'wrong' ?>">
      <p class="q-num">Question <?= $i+1 ?></p>
      <p class="q-text"><?= htmlspecialchars($a['question_text']) ?></p>
      <div class="ans-row">
        <span class="tag <?= $a['is_correct']?'tag-correct':'tag-wrong' ?>">Your Answer</span>
        <?php if($a['selected_answer']): ?>
        <span><?= $a['selected_answer'] ?>. <?= htmlspecialchars($optMap[$a['selected_answer']] ?? '') ?></span>
        <?php else: ?><span style="color:var(--text-muted)">Not answered</span><?php endif; ?>
      </div>
      <?php if(!$a['is_correct']): ?>
      <div class="ans-row" style="margin-top:.4rem;">
        <span class="tag tag-correct">Correct</span>
        <span><?= $a['correct_answer'] ?>. <?= htmlspecialchars($optMap[$a['correct_answer']]) ?></span>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="actions">
    <a href="dashboard.php" class="btn btn-gold">Back to Dashboard</a>
  </div>
</div>
</body>
</html>
