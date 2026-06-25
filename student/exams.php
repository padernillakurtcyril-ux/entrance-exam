<?php
require_once '../includes/auth.php';
requireLogin();
$db  = getDB();
$uid = $_SESSION['user_id'];

$exams = $db->query("
    SELECT e.*, s.subject_name, s.time_limit_minutes, ay.year_label,
           (SELECT id FROM exam_sessions WHERE user_id=$uid AND examination_id=e.id AND status='completed') as session_id,
           (SELECT COUNT(*) FROM questions WHERE subject_id=e.subject_id) as question_count
    FROM examinations e
    JOIN subjects s ON e.subject_id = s.id
    LEFT JOIN academic_years ay ON e.academic_year_id = ay.id
    WHERE e.is_active = 1
    ORDER BY e.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Examinations — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--gold-light:#e8c97e;--sidebar:#0a1520;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);display:flex;min-height:100vh;}
    .sidebar{width:230px;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:1.5rem 0;flex-shrink:0;}
    .logo{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold);padding:0 1.5rem 1.5rem;border-bottom:1px solid var(--border);}
    .logo span{color:var(--white);}
    .nav-item{display:flex;align-items:center;gap:.7rem;padding:.7rem 1.5rem;color:var(--text-muted);text-decoration:none;font-size:.9rem;border-left:3px solid transparent;transition:all .18s;}
    .nav-item:hover,.nav-item.active{color:var(--white);background:rgba(201,168,76,.08);border-left-color:var(--gold);}
    .sidebar-footer{margin-top:auto;padding:1.5rem;border-top:1px solid var(--border);}
    .user-chip strong{display:block;color:var(--white);font-size:.9rem;}
    .user-chip span{font-size:.78rem;color:var(--text-muted);}
    .logout-btn{display:inline-block;margin-top:.8rem;color:var(--text-muted);font-size:.82rem;text-decoration:none;}
    .logout-btn:hover{color:#f5a0a0;}
    .main{flex:1;padding:2.5rem;overflow-y:auto;}
    h1{font-family:'Playfair Display',serif;font-size:1.7rem;margin-bottom:1.8rem;}
    .exam-grid{display:grid;gap:1.2rem;}
    .exam-card{background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:1.5rem 1.8rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;transition:border-color .2s;}
    .exam-card:hover{border-color:rgba(201,168,76,.35);}
    .exam-card.done{opacity:.7;}
    .exam-meta{display:flex;gap:1.2rem;margin-top:.5rem;flex-wrap:wrap;}
    .meta-chip{font-size:.78rem;color:var(--text-muted);display:flex;align-items:center;gap:.3rem;}
    .exam-info h3{font-size:1.02rem;font-weight:600;}
    .exam-info p{color:var(--text-muted);font-size:.85rem;margin-top:.15rem;}
    .btn{display:inline-block;padding:.6rem 1.4rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.88rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-primary:hover{background:var(--gold-light);}
    .btn-done{background:rgba(63,186,116,.12);color:#7de3a9;border:1px solid rgba(63,186,116,.3);cursor:default;}
    .empty{text-align:center;padding:3rem;color:var(--text-muted);background:var(--card-bg);border:1px solid var(--border);border-radius:14px;}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span></div>
  <a href="dashboard.php" class="nav-item">🏠 Dashboard</a>
  <a href="exams.php" class="nav-item active">📝 Examinations</a>
  <a href="results.php" class="nav-item">📊 My Results</a>
  <a href="profile.php" class="nav-item">👤 My Profile</a>
  <div class="sidebar-footer">
    <div class="user-chip">
      <strong><?=htmlspecialchars($_SESSION['full_name'])?></strong>
      <span><?=htmlspecialchars($_SESSION['student_id'])?></span>
    </div>
    <a href="../logout.php" class="logout-btn">Sign out →</a>
  </div>
</aside>
<main class="main">
  <h1>Available Examinations</h1>
  <?php if(empty($exams)): ?>
  <div class="empty">No examinations are available right now. Check back later.</div>
  <?php else: ?>
  <div class="exam-grid">
    <?php foreach($exams as $e): $done = !empty($e['session_id']); ?>
    <div class="exam-card <?=$done?'done':''?>">
      <div class="exam-info">
        <h3><?=htmlspecialchars($e['exam_title'])?></h3>
        <p><?=htmlspecialchars($e['subject_name'])?> &nbsp;·&nbsp; <?=htmlspecialchars($e['year_label']??'N/A')?></p>
        <div class="exam-meta">
          <span class="meta-chip">⏱ <?=$e['time_limit_minutes']?> min</span>
          <span class="meta-chip">❓ <?=$e['question_count']?> items</span>
          <span class="meta-chip">🎯 Passing: <?=$e['passing_score']?>%</span>
        </div>
      </div>
      <?php if($done): ?>
      <a href="result.php?sid=<?=$e['session_id']?>" class="btn btn-done">✓ View Result</a>
      <?php else: ?>
      <a href="take_exam.php?id=<?=$e['id']?>" class="btn btn-primary" onclick="return confirm('You are about to start the exam. Make sure you are ready. The timer will begin immediately.')">Start Exam →</a>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
</body>
</html>
