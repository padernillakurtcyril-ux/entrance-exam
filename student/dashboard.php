<?php
require_once '../includes/auth.php';
requireLogin();

$db = getDB();
$uid = $_SESSION['user_id'];

// Student info
$user = $db->query("SELECT * FROM users WHERE id = $uid")->fetch_assoc();

// Available exams (approved user can take)
$exams = $db->query("
    SELECT e.*, s.subject_name, ay.year_label,
           (SELECT id FROM exam_sessions WHERE user_id=$uid AND examination_id=e.id AND status='completed') as taken
    FROM examinations e
    JOIN subjects s ON e.subject_id = s.id
    LEFT JOIN academic_years ay ON e.academic_year_id = ay.id
    WHERE e.is_active = 1
    ORDER BY e.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Past results
$results = $db->query("
    SELECT es.*, e.exam_title, s.subject_name
    FROM exam_sessions es
    JOIN examinations e ON es.examination_id = e.id
    JOIN subjects s ON e.subject_id = s.id
    WHERE es.user_id = $uid AND es.status = 'completed'
    ORDER BY es.submitted_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--gold-light:#e8c97e;--sidebar:#0a1520;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);display:flex;min-height:100vh;}
    /* Sidebar */
    .sidebar{width:230px;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:1.5rem 0;flex-shrink:0;}
    .logo{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold);padding:0 1.5rem 1.5rem;border-bottom:1px solid var(--border);}
    .logo span{color:var(--white);}
    .nav-section{padding:1rem 1.5rem .3rem;font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);}
    .nav-item{display:flex;align-items:center;gap:.7rem;padding:.7rem 1.5rem;color:var(--text-muted);text-decoration:none;font-size:.9rem;transition:all .18s;border-left:3px solid transparent;}
    .nav-item:hover,.nav-item.active{color:var(--white);background:rgba(201,168,76,.08);border-left-color:var(--gold);}
    .nav-item .icon{font-size:1.1rem;}
    .sidebar-footer{margin-top:auto;padding:1.5rem;border-top:1px solid var(--border);}
    .user-chip{font-size:.82rem;color:var(--text-muted);}
    .user-chip strong{display:block;color:var(--white);font-size:.9rem;}
    .logout-btn{display:inline-block;margin-top:.8rem;color:var(--text-muted);font-size:.82rem;text-decoration:none;}
    .logout-btn:hover{color:#f5a0a0;}
    /* Main */
    .main{flex:1;padding:2.5rem;overflow-y:auto;}
    .page-header{margin-bottom:2rem;}
    .page-header h1{font-family:'Playfair Display',serif;font-size:1.8rem;}
    .page-header p{color:var(--text-muted);font-size:.9rem;margin-top:.3rem;}
    /* Stats row */
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:2.5rem;}
    .stat-card{background:var(--card-bg);border:1px solid var(--border);border-radius:12px;padding:1.3rem 1.5rem;}
    .stat-num{font-family:'Playfair Display',serif;font-size:2rem;color:var(--gold);}
    .stat-label{color:var(--text-muted);font-size:.82rem;margin-top:.2rem;}
    /* Section */
    .section-title{font-size:1rem;font-weight:600;margin-bottom:1rem;display:flex;align-items:center;gap:.5rem;}
    .section-title .badge{background:rgba(201,168,76,.18);color:var(--gold);font-size:.72rem;padding:.2rem .5rem;border-radius:100px;font-weight:400;}
    /* Exam cards */
    .exam-list{display:grid;gap:1rem;margin-bottom:2.5rem;}
    .exam-card{background:var(--card-bg);border:1px solid var(--border);border-radius:12px;padding:1.3rem 1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;}
    .exam-info h3{font-size:.97rem;font-weight:600;}
    .exam-info p{color:var(--text-muted);font-size:.82rem;margin-top:.2rem;}
    .btn{display:inline-block;padding:.5rem 1.2rem;border-radius:7px;font-family:'DM Sans',sans-serif;font-size:.85rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-primary:hover{background:var(--gold-light);}
    .btn-muted{background:rgba(255,255,255,.08);color:var(--text-muted);cursor:default;}
    /* Results table */
    .results-table{width:100%;border-collapse:collapse;}
    .results-table th{text-align:left;font-size:.75rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.6rem 1rem;border-bottom:1px solid var(--border);}
    .results-table td{padding:.8rem 1rem;font-size:.88rem;border-bottom:1px solid rgba(255,255,255,.05);}
    .pill{display:inline-block;padding:.2rem .65rem;border-radius:100px;font-size:.77rem;font-weight:500;}
    .pill-pass{background:rgba(63,186,116,.15);color:#7de3a9;}
    .pill-fail{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .pill-pending{background:rgba(201,168,76,.15);color:var(--gold);}
    .empty-state{color:var(--text-muted);font-size:.9rem;text-align:center;padding:2rem;background:var(--card-bg);border-radius:12px;border:1px solid var(--border);}
    /* ID badge */
    .id-badge{display:inline-block;background:rgba(201,168,76,.1);border:1px solid var(--gold);color:var(--gold);padding:.25rem .7rem;border-radius:6px;font-size:.8rem;letter-spacing:.06em;font-weight:600;}

    @media(max-width:700px){
      body{flex-direction:column;}
      .sidebar{width:100%;flex-direction:row;flex-wrap:wrap;padding:.8rem;}
      .sidebar-footer,.nav-section{display:none;}
      .logo{padding:.5rem 1rem;border:none;}
      .nav-item{padding:.5rem .8rem;font-size:.8rem;}
      .main{padding:1.2rem;}
    }
  </style>
</head>
<body>

<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span></div>
  <p class="nav-section">Menu</p>
  <a href="dashboard.php" class="nav-item active"><span class="icon">🏠</span> Dashboard</a>
  <a href="exams.php" class="nav-item"><span class="icon">📝</span> Examinations</a>
  <a href="results.php" class="nav-item"><span class="icon">📊</span> My Results</a>
  <a href="profile.php" class="nav-item"><span class="icon">👤</span> My Profile</a>
  <div class="sidebar-footer">
    <div class="user-chip">
      <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>
      <?= htmlspecialchars($_SESSION['student_id']) ?>
    </div>
    <a href="../logout.php" class="logout-btn">Sign out →</a>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <h1>Welcome, <?= htmlspecialchars(explode(' ', $_SESSION['full_name'])[0]) ?>!</h1>
    <p>Student ID: <span class="id-badge"><?= htmlspecialchars($_SESSION['student_id']) ?></span></p>
  </div>

  <div class="stats">
    <div class="stat-card">
      <div class="stat-num"><?= count($exams) ?></div>
      <div class="stat-label">Available Exams</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= count($results) ?></div>
      <div class="stat-label">Exams Taken</div>
    </div>
    <div class="stat-card">
      <?php
        $passed = array_filter($results, fn($r) => $r['remarks'] === 'Passed');
        echo '<div class="stat-num">' . count($passed) . '</div>';
      ?>
      <div class="stat-label">Passed</div>
    </div>
    <div class="stat-card">
      <?php
        $avg = count($results) ? round(array_sum(array_column($results,'percentage'))/count($results),1) : 0;
        echo '<div class="stat-num">' . $avg . '%</div>';
      ?>
      <div class="stat-label">Avg Score</div>
    </div>
  </div>

  <div class="section-title">Available Examinations <span class="badge"><?= count(array_filter($exams, fn($e) => !$e['taken'])) ?> new</span></div>
  <div class="exam-list">
    <?php if (empty($exams)): ?>
    <div class="empty-state">No examinations available at this time.</div>
    <?php else: foreach($exams as $exam): ?>
    <div class="exam-card">
      <div class="exam-info">
        <h3><?= htmlspecialchars($exam['exam_title']) ?></h3>
        <p><?= htmlspecialchars($exam['subject_name']) ?> &nbsp;·&nbsp; <?= htmlspecialchars($exam['year_label'] ?? 'N/A') ?> &nbsp;·&nbsp; Passing: <?= $exam['passing_score'] ?>%</p>
      </div>
      <?php if ($exam['taken']): ?>
      <span class="btn btn-muted">✓ Completed</span>
      <?php else: ?>
      <a href="take_exam.php?id=<?= $exam['id'] ?>" class="btn btn-primary">Start Exam →</a>
      <?php endif; ?>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="section-title">Recent Results</div>
  <?php if (empty($results)): ?>
  <div class="empty-state">You haven't taken any exams yet.</div>
  <?php else: ?>
  <table class="results-table">
    <thead><tr><th>Exam</th><th>Subject</th><th>Score</th><th>Percentage</th><th>Remarks</th><th>Date</th></tr></thead>
    <tbody>
    <?php foreach(array_slice($results,0,5) as $r): ?>
    <tr>
      <td><?= htmlspecialchars($r['exam_title']) ?></td>
      <td><?= htmlspecialchars($r['subject_name']) ?></td>
      <td><?= $r['score'] ?>/<?= $r['total_items'] ?></td>
      <td><?= $r['percentage'] ?>%</td>
      <td><span class="pill pill-<?= strtolower($r['remarks']) ?>"><?= $r['remarks'] ?></span></td>
      <td><?= date('M d, Y', strtotime($r['submitted_at'])) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</main>
</body>
</html>
