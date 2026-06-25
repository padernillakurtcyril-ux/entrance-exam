<?php
require_once '../includes/auth.php';
requireAdmin();

$db = getDB();

$total_users    = $db->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$pending_users  = $db->query("SELECT COUNT(*) FROM users WHERE status='pending'")->fetch_row()[0];
$approved_users = $db->query("SELECT COUNT(*) FROM users WHERE status='approved'")->fetch_row()[0];
$total_exams    = $db->query("SELECT COUNT(*) FROM examinations")->fetch_row()[0];
$total_sessions = $db->query("SELECT COUNT(*) FROM exam_sessions WHERE status='completed'")->fetch_row()[0];
$pass_count     = $db->query("SELECT COUNT(*) FROM exam_sessions WHERE remarks='Passed'")->fetch_row()[0];

// Recent registrations
$recent = $db->query("SELECT id,student_id,first_name,last_name,email,status,created_at FROM users ORDER BY created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--gold-light:#e8c97e;--sidebar:#08131e;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);display:flex;min-height:100vh;}
    .sidebar{width:240px;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:1.5rem 0;flex-shrink:0;}
    .logo{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold);padding:0 1.5rem 1.2rem;border-bottom:1px solid var(--border);}
    .logo span{color:var(--white);}
    .logo small{display:block;font-family:'DM Sans',sans-serif;font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);margin-top:.1rem;}
    .nav-section{padding:1rem 1.5rem .3rem;font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);}
    .nav-item{display:flex;align-items:center;gap:.7rem;padding:.7rem 1.5rem;color:var(--text-muted);text-decoration:none;font-size:.9rem;transition:all .18s;border-left:3px solid transparent;}
    .nav-item:hover,.nav-item.active{color:var(--white);background:rgba(201,168,76,.08);border-left-color:var(--gold);}
    .nav-item .badge-red{background:#e05252;color:#fff;font-size:.65rem;padding:.1rem .4rem;border-radius:100px;margin-left:auto;}
    .sidebar-footer{margin-top:auto;padding:1.5rem;border-top:1px solid var(--border);}
    .user-chip strong{display:block;color:var(--white);font-size:.9rem;}
    .user-chip span{font-size:.78rem;color:var(--text-muted);}
    .logout-btn{display:inline-block;margin-top:.8rem;color:var(--text-muted);font-size:.82rem;text-decoration:none;}
    .logout-btn:hover{color:#f5a0a0;}
    .main{flex:1;padding:2.5rem;overflow-y:auto;}
    .page-header{margin-bottom:2rem;}
    .page-header h1{font-family:'Playfair Display',serif;font-size:1.8rem;}
    .page-header p{color:var(--text-muted);font-size:.9rem;}
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:2.5rem;}
    .stat-card{background:var(--card-bg);border:1px solid var(--border);border-radius:12px;padding:1.3rem 1.5rem;position:relative;overflow:hidden;}
    .stat-card::before{content:'';position:absolute;top:-30px;right:-20px;width:80px;height:80px;background:rgba(201,168,76,.06);border-radius:50%;}
    .stat-num{font-family:'Playfair Display',serif;font-size:2.2rem;color:var(--gold);}
    .stat-label{color:var(--text-muted);font-size:.8rem;margin-top:.2rem;}
    .stat-card.alert-card{border-color:rgba(224,82,82,.4);background:rgba(224,82,82,.05);}
    .stat-card.alert-card .stat-num{color:#f5a0a0;}
    .section-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;}
    .section-title{font-size:1rem;font-weight:600;}
    .btn{display:inline-block;padding:.48rem 1.1rem;border-radius:7px;font-family:'DM Sans',sans-serif;font-size:.82rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-sm-green{background:rgba(63,186,116,.15);color:#7de3a9;border:1px solid rgba(63,186,116,.3);}
    .btn-sm-green:hover{background:rgba(63,186,116,.3);}
    .btn-sm-red{background:rgba(224,82,82,.12);color:#f5a0a0;border:1px solid rgba(224,82,82,.3);}
    .btn-sm-red:hover{background:rgba(224,82,82,.25);}
    .btn-sm-blue{background:rgba(100,160,230,.12);color:#9ac5f5;border:1px solid rgba(100,160,230,.3);}
    table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
    th{text-align:left;font-size:.74rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.7rem 1rem;border-bottom:1px solid var(--border);background:rgba(0,0,0,.15);}
    td{padding:.75rem 1rem;font-size:.87rem;border-bottom:1px solid rgba(255,255,255,.04);}
    tr:last-child td{border-bottom:none;}
    .pill{display:inline-block;padding:.18rem .6rem;border-radius:100px;font-size:.74rem;font-weight:500;}
    .pill-approved{background:rgba(63,186,116,.15);color:#7de3a9;}
    .pill-pending{background:rgba(201,168,76,.15);color:var(--gold);}
    .pill-rejected{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .actions{display:flex;gap:.4rem;flex-wrap:wrap;}
    @media(max-width:700px){body{flex-direction:column;}.sidebar{width:100%;}..main{padding:1.2rem;}}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span><small>Admin Panel</small></div>
  <p class="nav-section">Main</p>
  <a href="dashboard.php" class="nav-item active">📊 Dashboard</a>
  <a href="students.php" class="nav-item">👥 Students <?php if($pending_users>0): ?><span class="badge-red"><?=$pending_users?></span><?php endif; ?></a>
  <a href="subjects.php" class="nav-item">📚 Subjects</a>
  <a href="questions.php" class="nav-item">❓ Questions</a>
  <a href="exams.php" class="nav-item">📝 Examinations</a>
  <a href="results.php" class="nav-item">📈 Results</a>
  <a href="academic_years.php" class="nav-item">🗓 Academic Years</a>
  <div class="sidebar-footer">
    <div class="user-chip">
      <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong>
      <span>Administrator</span>
    </div>
    <a href="../logout.php" class="logout-btn">Sign out →</a>
  </div>
</aside>

<main class="main">
  <div class="page-header">
    <h1>Dashboard Overview</h1>
    <p><?= date('l, F j, Y') ?></p>
  </div>

  <div class="stats">
    <div class="stat-card">
      <div class="stat-num"><?= $total_users ?></div>
      <div class="stat-label">Total Registrants</div>
    </div>
    <div class="stat-card <?= $pending_users>0?'alert-card':'' ?>">
      <div class="stat-num"><?= $pending_users ?></div>
      <div class="stat-label">Pending Approval</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $approved_users ?></div>
      <div class="stat-label">Approved Students</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $total_exams ?></div>
      <div class="stat-label">Examinations</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $total_sessions ?></div>
      <div class="stat-label">Exams Completed</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $total_sessions>0?round($pass_count/$total_sessions*100).'%':'0%' ?></div>
      <div class="stat-label">Pass Rate</div>
    </div>
  </div>

  <div class="section-header">
    <p class="section-title">Recent Registrations</p>
    <a href="students.php" class="btn btn-primary">Manage All →</a>
  </div>
  <table>
    <thead><tr><th>Student ID</th><th>Name</th><th>Email</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($recent as $s): ?>
    <tr>
      <td><?= htmlspecialchars($s['student_id']) ?></td>
      <td><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td>
      <td><?= htmlspecialchars($s['email']) ?></td>
      <td><span class="pill pill-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
      <td><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
      <td>
        <div class="actions">
          <?php if($s['status']==='pending'): ?>
          <a href="action_student.php?action=approve&id=<?=$s['id']?>" class="btn btn-sm-green">Approve</a>
          <a href="action_student.php?action=reject&id=<?=$s['id']?>" class="btn btn-sm-red">Reject</a>
          <?php endif; ?>
          <a href="view_student.php?id=<?=$s['id']?>" class="btn btn-sm-blue">View</a>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</main>
</body>
</html>
