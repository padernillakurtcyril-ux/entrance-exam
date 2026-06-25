<?php
require_once '../includes/auth.php';
requireLogin();
$db  = getDB();
$uid = $_SESSION['user_id'];

$results = $db->query("
    SELECT es.*, e.exam_title, e.passing_score, s.subject_name
    FROM exam_sessions es
    JOIN examinations e ON es.examination_id=e.id
    JOIN subjects s ON e.subject_id=s.id
    WHERE es.user_id=$uid AND es.status='completed'
    ORDER BY es.submitted_at DESC
")->fetch_all(MYSQLI_ASSOC);

$passed = count(array_filter($results, fn($r) => $r['remarks'] === 'Passed'));
$avg    = count($results) ? round(array_sum(array_column($results,'percentage'))/count($results),1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>My Results — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--sidebar:#0a1520;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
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
    h1{font-family:'Playfair Display',serif;font-size:1.7rem;margin-bottom:1.5rem;}
    .stats{display:flex;gap:1.2rem;margin-bottom:2rem;flex-wrap:wrap;}
    .stat-card{background:var(--card-bg);border:1px solid var(--border);border-radius:12px;padding:1.2rem 1.5rem;flex:1;min-width:130px;}
    .stat-num{font-family:'Playfair Display',serif;font-size:2rem;color:var(--gold);}
    .stat-label{color:var(--text-muted);font-size:.78rem;margin-top:.15rem;}
    table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
    th{text-align:left;font-size:.73rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.65rem 1rem;border-bottom:1px solid var(--border);background:rgba(0,0,0,.15);}
    td{padding:.78rem 1rem;font-size:.87rem;border-bottom:1px solid rgba(255,255,255,.04);}
    tr:last-child td{border-bottom:none;}
    .pill{display:inline-block;padding:.18rem .6rem;border-radius:100px;font-size:.74rem;font-weight:500;}
    .pill-Passed{background:rgba(63,186,116,.15);color:#7de3a9;}
    .pill-Failed{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .btn-review{display:inline-block;padding:.3rem .8rem;border-radius:6px;font-size:.78rem;color:var(--text-muted);border:1px solid var(--border);text-decoration:none;transition:all .18s;}
    .btn-review:hover{color:var(--gold);border-color:var(--gold);}
    .empty{text-align:center;padding:3rem;color:var(--text-muted);}
    .score-bar{background:rgba(255,255,255,.08);border-radius:100px;height:6px;min-width:80px;overflow:hidden;}
    .score-fill{height:100%;border-radius:100px;background:var(--gold);}
    .score-fill.low{background:#e05252;}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span></div>
  <a href="dashboard.php" class="nav-item">🏠 Dashboard</a>
  <a href="exams.php" class="nav-item">📝 Examinations</a>
  <a href="results.php" class="nav-item active">📊 My Results</a>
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
  <h1>My Results</h1>
  <div class="stats">
    <div class="stat-card"><div class="stat-num"><?=count($results)?></div><div class="stat-label">Exams Taken</div></div>
    <div class="stat-card"><div class="stat-num"><?=$passed?></div><div class="stat-label">Passed</div></div>
    <div class="stat-card"><div class="stat-num"><?=count($results)-$passed?></div><div class="stat-label">Failed</div></div>
    <div class="stat-card"><div class="stat-num"><?=$avg?>%</div><div class="stat-label">Average Score</div></div>
  </div>

  <?php if(empty($results)): ?>
  <div class="empty">You haven't taken any exams yet. <a href="exams.php" style="color:var(--gold)">Browse available exams →</a></div>
  <?php else: ?>
  <table>
    <thead><tr><th>Exam</th><th>Subject</th><th>Score</th><th>Percentage</th><th>Remarks</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach($results as $r): $pct = (float)$r['percentage']; ?>
    <tr>
      <td><?=htmlspecialchars($r['exam_title'])?></td>
      <td><?=htmlspecialchars($r['subject_name'])?></td>
      <td><?=$r['score']?>/<?=$r['total_items']?></td>
      <td>
        <div style="display:flex;align-items:center;gap:.6rem;">
          <div class="score-bar"><div class="score-fill <?=$pct<$r['passing_score']?'low':''?>" style="width:<?=min($pct,100)?>%"></div></div>
          <?=$pct?>%
        </div>
      </td>
      <td><span class="pill pill-<?=$r['remarks']?>"><?=$r['remarks']?></span></td>
      <td><?=date('M d, Y',strtotime($r['submitted_at']))?></td>
      <td><a href="result.php?sid=<?=$r['id']?>" class="btn-review">Review →</a></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</main>
</body>
</html>
