<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

$results = $db->query("
    SELECT es.*, u.first_name, u.last_name, u.student_id as sid,
           e.exam_title, s.subject_name
    FROM exam_sessions es
    JOIN users u ON es.user_id=u.id
    JOIN examinations e ON es.examination_id=e.id
    JOIN subjects s ON e.subject_id=s.id
    WHERE es.status='completed'
    ORDER BY es.submitted_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Results — Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--sidebar:#08131e;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);display:flex;min-height:100vh;}
    .sidebar{width:240px;background:var(--sidebar);border-right:1px solid var(--border);padding:1.5rem 0;flex-shrink:0;display:flex;flex-direction:column;}
    .logo{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold);padding:0 1.5rem 1.2rem;border-bottom:1px solid var(--border);}
    .logo span{color:var(--white);}
    .logo small{display:block;font-family:'DM Sans',sans-serif;font-size:.68rem;text-transform:uppercase;color:var(--text-muted);}
    .nav-item{display:flex;align-items:center;gap:.7rem;padding:.7rem 1.5rem;color:var(--text-muted);text-decoration:none;font-size:.9rem;border-left:3px solid transparent;transition:all .18s;}
    .nav-item:hover,.nav-item.active{color:var(--white);background:rgba(201,168,76,.08);border-left-color:var(--gold);}
    .sidebar-footer{margin-top:auto;padding:1.5rem;border-top:1px solid var(--border);}
    .logout-btn{color:var(--text-muted);font-size:.82rem;text-decoration:none;}
    .main{flex:1;padding:2.5rem;overflow-y:auto;}
    h1{font-family:'Playfair Display',serif;font-size:1.7rem;margin-bottom:1.5rem;}
    table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
    th{text-align:left;font-size:.73rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.65rem 1rem;border-bottom:1px solid var(--border);background:rgba(0,0,0,.15);}
    td{padding:.75rem 1rem;font-size:.86rem;border-bottom:1px solid rgba(255,255,255,.04);}
    tr:last-child td{border-bottom:none;}
    .pill{display:inline-block;padding:.18rem .6rem;border-radius:100px;font-size:.74rem;font-weight:500;}
    .pill-Passed{background:rgba(63,186,116,.15);color:#7de3a9;}
    .pill-Failed{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .pill-Pending{background:rgba(201,168,76,.15);color:var(--gold);}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span><small>Admin Panel</small></div>
  <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
  <a href="students.php" class="nav-item">👥 Students</a>
  <a href="subjects.php" class="nav-item">📚 Subjects</a>
  <a href="questions.php" class="nav-item">❓ Questions</a>
  <a href="exams.php" class="nav-item">📝 Examinations</a>
  <a href="results.php" class="nav-item active">📈 Results</a>
  <a href="academic_years.php" class="nav-item">🗓 Academic Years</a>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-btn">Sign out →</a></div>
</aside>
<main class="main">
  <h1>Examination Results</h1>
  <table>
    <thead><tr><th>Student ID</th><th>Student</th><th>Exam</th><th>Subject</th><th>Score</th><th>%</th><th>Remarks</th><th>Date</th></tr></thead>
    <tbody>
    <?php if(empty($results)): ?>
    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:2rem;">No results yet.</td></tr>
    <?php else: foreach($results as $r): ?>
    <tr>
      <td><?=htmlspecialchars($r['sid'])?></td>
      <td><?=htmlspecialchars($r['first_name'].' '.$r['last_name'])?></td>
      <td><?=htmlspecialchars($r['exam_title'])?></td>
      <td><?=htmlspecialchars($r['subject_name'])?></td>
      <td><?=$r['score']?>/<?=$r['total_items']?></td>
      <td><?=$r['percentage']?>%</td>
      <td><span class="pill pill-<?=$r['remarks']?>"><?=$r['remarks']?></span></td>
      <td><?=date('M d, Y',strtotime($r['submitted_at']))?></td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</main>
</body>
</html>
