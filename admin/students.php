<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$where = "1=1";
if ($filter !== 'all') $where .= " AND status='$filter'";
if ($search) $where .= " AND (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR email LIKE '%$search%' OR student_id LIKE '%$search%')";

$students = $db->query("SELECT * FROM users WHERE $where ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Students — Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--sidebar:#08131e;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);display:flex;min-height:100vh;}
    .sidebar{width:240px;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:1.5rem 0;flex-shrink:0;}
    .logo{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold);padding:0 1.5rem 1.2rem;border-bottom:1px solid var(--border);}
    .logo span{color:var(--white);}
    .logo small{display:block;font-family:'DM Sans',sans-serif;font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);}
    .nav-item{display:flex;align-items:center;gap:.7rem;padding:.7rem 1.5rem;color:var(--text-muted);text-decoration:none;font-size:.9rem;transition:all .18s;border-left:3px solid transparent;}
    .nav-item:hover,.nav-item.active{color:var(--white);background:rgba(201,168,76,.08);border-left-color:var(--gold);}
    .sidebar-footer{margin-top:auto;padding:1.5rem;border-top:1px solid var(--border);}
    .logout-btn{color:var(--text-muted);font-size:.82rem;text-decoration:none;}
    .logout-btn:hover{color:#f5a0a0;}
    .main{flex:1;padding:2.5rem;overflow-y:auto;}
    h1{font-family:'Playfair Display',serif;font-size:1.7rem;margin-bottom:.3rem;}
    /* filters */
    .toolbar{display:flex;gap:1rem;align-items:center;flex-wrap:wrap;margin:1.5rem 0;}
    .search-input{background:rgba(255,255,255,.06);border:1px solid var(--border);color:var(--white);padding:.6rem 1rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.9rem;width:260px;}
    .search-input:focus{outline:none;border-color:var(--gold);}
    .filter-tabs{display:flex;gap:.4rem;}
    .filter-tab{padding:.45rem .9rem;border-radius:7px;font-size:.82rem;text-decoration:none;color:var(--text-muted);border:1px solid var(--border);transition:all .18s;}
    .filter-tab.active,.filter-tab:hover{background:var(--gold);color:var(--navy);border-color:var(--gold);}
    /* table */
    table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
    th{text-align:left;font-size:.74rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.7rem 1rem;border-bottom:1px solid var(--border);background:rgba(0,0,0,.15);}
    td{padding:.75rem 1rem;font-size:.87rem;border-bottom:1px solid rgba(255,255,255,.04);}
    tr:last-child td{border-bottom:none;}
    .pill{display:inline-block;padding:.18rem .6rem;border-radius:100px;font-size:.74rem;font-weight:500;}
    .pill-approved{background:rgba(63,186,116,.15);color:#7de3a9;}
    .pill-pending{background:rgba(201,168,76,.15);color:var(--gold);}
    .pill-rejected{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .actions{display:flex;gap:.4rem;}
    .btn{display:inline-block;padding:.38rem .9rem;border-radius:6px;font-size:.8rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;}
    .btn-green{background:rgba(63,186,116,.15);color:#7de3a9;border:1px solid rgba(63,186,116,.3);}
    .btn-green:hover{background:rgba(63,186,116,.3);}
    .btn-red{background:rgba(224,82,82,.12);color:#f5a0a0;border:1px solid rgba(224,82,82,.3);}
    .btn-red:hover{background:rgba(224,82,82,.25);}
    .btn-blue{background:rgba(100,160,230,.12);color:#9ac5f5;border:1px solid rgba(100,160,230,.3);}
    .empty{text-align:center;padding:3rem;color:var(--text-muted);}
    .count-badge{background:rgba(255,255,255,.08);border:1px solid var(--border);color:var(--text-muted);padding:.15rem .55rem;border-radius:100px;font-size:.75rem;margin-left:.5rem;}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span><small>Admin Panel</small></div>
  <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
  <a href="students.php" class="nav-item active">👥 Students</a>
  <a href="subjects.php" class="nav-item">📚 Subjects</a>
  <a href="questions.php" class="nav-item">❓ Questions</a>
  <a href="exams.php" class="nav-item">📝 Examinations</a>
  <a href="results.php" class="nav-item">📈 Results</a>
  <a href="academic_years.php" class="nav-item">🗓 Academic Years</a>
  <div class="sidebar-footer">
    <a href="../logout.php" class="logout-btn">Sign out →</a>
  </div>
</aside>
<main class="main">
  <h1>Student Management</h1>
  <p style="color:var(--text-muted);font-size:.9rem;">Approve, reject, or view registered examinees.</p>

  <div class="toolbar">
    <form method="GET" style="display:flex;gap:.5rem;align-items:center;">
      <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>"/>
      <input class="search-input" type="text" name="search" placeholder="Search name, email, ID..." value="<?= htmlspecialchars($search) ?>"/>
      <button type="submit" class="btn btn-blue" style="padding:.52rem 1rem;">Search</button>
    </form>
    <div class="filter-tabs">
      <a href="?filter=all" class="filter-tab <?= $filter==='all'?'active':'' ?>">All</a>
      <a href="?filter=pending" class="filter-tab <?= $filter==='pending'?'active':'' ?>">Pending</a>
      <a href="?filter=approved" class="filter-tab <?= $filter==='approved'?'active':'' ?>">Approved</a>
      <a href="?filter=rejected" class="filter-tab <?= $filter==='rejected'?'active':'' ?>">Rejected</a>
    </div>
    <span class="count-badge"><?= count($students) ?> records</span>
  </div>

  <table>
    <thead>
      <tr><th>Student ID</th><th>Name</th><th>Email</th><th>Strand</th><th>Status</th><th>Registered</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if(empty($students)): ?>
    <tr><td colspan="7" class="empty">No students found.</td></tr>
    <?php else: foreach($students as $s): ?>
    <tr>
      <td><?= htmlspecialchars($s['student_id']) ?></td>
      <td><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td>
      <td><?= htmlspecialchars($s['email']) ?></td>
      <td><?= htmlspecialchars($s['strand'] ?: '—') ?></td>
      <td><span class="pill pill-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
      <td><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
      <td>
        <div class="actions">
          <?php if($s['status']!=='approved'): ?>
          <a href="action_student.php?action=approve&id=<?=$s['id']?>&ref=students" class="btn btn-green">Approve</a>
          <?php endif; ?>
          <?php if($s['status']!=='rejected'): ?>
          <a href="action_student.php?action=reject&id=<?=$s['id']?>&ref=students" class="btn btn-red">Reject</a>
          <?php endif; ?>
          <a href="view_student.php?id=<?=$s['id']?>" class="btn btn-blue">View</a>
        </div>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</main>
</body>
</html>
