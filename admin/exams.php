<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_exam'])) {
    $title   = trim($_POST['exam_title'] ?? '');
    $sub_id  = (int)$_POST['subject_id'];
    $ay_id   = (int)$_POST['academic_year_id'] ?: null;
    $passing = (int)($_POST['passing_score'] ?? 50);
    $start   = $_POST['start_datetime'] ?: null;
    $end     = $_POST['end_datetime'] ?: null;
    $active  = isset($_POST['is_active']) ? 1 : 0;

    if ($title && $sub_id) {
        $stmt = $db->prepare("INSERT INTO examinations (exam_title,subject_id,academic_year_id,passing_score,start_datetime,end_datetime,is_active) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('siiissi',$title,$sub_id,$ay_id,$passing,$start,$end,$active);
        $stmt->execute();
    }
    header('Location: exams.php'); exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $db->query("DELETE FROM examinations WHERE id=".(int)$_GET['delete']);
    header('Location: exams.php'); exit;
}
// Toggle active
if (isset($_GET['toggle'])) {
    $eid = (int)$_GET['toggle'];
    $cur = $db->query("SELECT is_active FROM examinations WHERE id=$eid")->fetch_row()[0];
    $new = $cur ? 0 : 1;
    $db->query("UPDATE examinations SET is_active=$new WHERE id=$eid");
    header('Location: exams.php'); exit;
}

$exams    = $db->query("SELECT e.*,s.subject_name,ay.year_label FROM examinations e JOIN subjects s ON e.subject_id=s.id LEFT JOIN academic_years ay ON e.academic_year_id=ay.id ORDER BY e.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$subjects = $db->query("SELECT * FROM subjects ORDER BY subject_name")->fetch_all(MYSQLI_ASSOC);
$years    = $db->query("SELECT * FROM academic_years ORDER BY year_label DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Examinations — Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--gold-light:#e8c97e;--sidebar:#08131e;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);display:flex;min-height:100vh;}
    .sidebar{width:240px;background:var(--sidebar);border-right:1px solid var(--border);padding:1.5rem 0;flex-shrink:0;display:flex;flex-direction:column;}
    .logo{font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--gold);padding:0 1.5rem 1.2rem;border-bottom:1px solid var(--border);}
    .logo span{color:var(--white);}
    .logo small{display:block;font-family:'DM Sans',sans-serif;font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);}
    .nav-item{display:flex;align-items:center;gap:.7rem;padding:.7rem 1.5rem;color:var(--text-muted);text-decoration:none;font-size:.9rem;border-left:3px solid transparent;transition:all .18s;}
    .nav-item:hover,.nav-item.active{color:var(--white);background:rgba(201,168,76,.08);border-left-color:var(--gold);}
    .sidebar-footer{margin-top:auto;padding:1.5rem;border-top:1px solid var(--border);}
    .logout-btn{color:var(--text-muted);font-size:.82rem;text-decoration:none;}
    .main{flex:1;padding:2.5rem;overflow-y:auto;}
    h1{font-family:'Playfair Display',serif;font-size:1.7rem;margin-bottom:1.5rem;}
    .add-form{background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:1.8rem;margin-bottom:2rem;}
    .add-form h2{font-family:'Playfair Display',serif;font-size:1.1rem;margin-bottom:1.2rem;}
    .form-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem;}
    .form-group{display:flex;flex-direction:column;gap:.35rem;}
    label{font-size:.76rem;color:var(--text-muted);letter-spacing:.06em;text-transform:uppercase;}
    input,select{background:rgba(255,255,255,.06);border:1px solid var(--border);color:var(--white);padding:.65rem .9rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.9rem;width:100%;}
    input:focus,select:focus{outline:none;border-color:var(--gold);}
    select option{background:var(--navy);}
    .checkbox-row{display:flex;align-items:center;gap:.5rem;font-size:.88rem;color:var(--text-muted);}
    .checkbox-row input{width:auto;}
    .btn{display:inline-block;padding:.55rem 1.2rem;border-radius:7px;font-size:.85rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;font-family:'DM Sans',sans-serif;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-primary:hover{background:var(--gold-light);}
    .btn-red{background:rgba(224,82,82,.12);color:#f5a0a0;border:1px solid rgba(224,82,82,.3);}
    .btn-toggle-on{background:rgba(63,186,116,.12);color:#7de3a9;border:1px solid rgba(63,186,116,.3);}
    .btn-toggle-off{background:rgba(255,255,255,.06);color:var(--text-muted);border:1px solid var(--border);}
    table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
    th{text-align:left;font-size:.73rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.65rem 1rem;border-bottom:1px solid var(--border);background:rgba(0,0,0,.15);}
    td{padding:.75rem 1rem;font-size:.86rem;border-bottom:1px solid rgba(255,255,255,.04);}
    tr:last-child td{border-bottom:none;}
    .actions{display:flex;gap:.4rem;}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span><small>Admin Panel</small></div>
  <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
  <a href="students.php" class="nav-item">👥 Students</a>
  <a href="subjects.php" class="nav-item">📚 Subjects</a>
  <a href="questions.php" class="nav-item">❓ Questions</a>
  <a href="exams.php" class="nav-item active">📝 Examinations</a>
  <a href="results.php" class="nav-item">📈 Results</a>
  <a href="academic_years.php" class="nav-item">🗓 Academic Years</a>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-btn">Sign out →</a></div>
</aside>
<main class="main">
  <h1>Manage Examinations</h1>
  <div class="add-form">
    <h2>Add New Examination</h2>
    <form method="POST">
      <div class="form-row">
        <div class="form-group">
          <label>Exam Title *</label>
          <input type="text" name="exam_title" placeholder="e.g. STEM Entrance Exam 2025" required/>
        </div>
        <div class="form-group">
          <label>Subject *</label>
          <select name="subject_id" required>
            <option value="">Select subject</option>
            <?php foreach($subjects as $sub): ?>
            <option value="<?=$sub['id']?>"><?=htmlspecialchars($sub['subject_name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Academic Year</label>
          <select name="academic_year_id">
            <option value="">None</option>
            <?php foreach($years as $y): ?>
            <option value="<?=$y['id']?>"><?=htmlspecialchars($y['year_label'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Passing Score (%)</label>
          <input type="number" name="passing_score" value="50" min="1" max="100"/>
        </div>
        <div class="form-group">
          <label>Start Date/Time</label>
          <input type="datetime-local" name="start_datetime"/>
        </div>
        <div class="form-group">
          <label>End Date/Time</label>
          <input type="datetime-local" name="end_datetime"/>
        </div>
      </div>
      <label class="checkbox-row"><input type="checkbox" name="is_active" checked/> Active (visible to students)</label>
      <br><br>
      <button type="submit" name="add_exam" class="btn btn-primary">Add Examination</button>
    </form>
  </div>

  <table>
    <thead><tr><th>Title</th><th>Subject</th><th>Year</th><th>Passing</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if(empty($exams)): ?>
    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:2rem;">No examinations yet.</td></tr>
    <?php else: foreach($exams as $e): ?>
    <tr>
      <td><?=htmlspecialchars($e['exam_title'])?></td>
      <td><?=htmlspecialchars($e['subject_name'])?></td>
      <td><?=htmlspecialchars($e['year_label']??'—')?></td>
      <td><?=$e['passing_score']?>%</td>
      <td><a href="?toggle=<?=$e['id']?>" class="btn <?=$e['is_active']?'btn-toggle-on':'btn-toggle-off'?>"><?=$e['is_active']?'Active':'Inactive'?></a></td>
      <td><div class="actions"><a href="?delete=<?=$e['id']?>" class="btn btn-red" onclick="return confirm('Delete this exam?')">Delete</a></div></td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</main>
</body>
</html>
