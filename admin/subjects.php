<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subject'])) {
    $name  = trim($_POST['subject_name']);
    $desc  = trim($_POST['description'] ?? '');
    $limit = (int)($_POST['time_limit_minutes'] ?? 30);
    $ay    = (int)$_POST['academic_year_id'] ?: null;
    if ($name) {
        $stmt = $db->prepare("INSERT INTO subjects (subject_name,description,time_limit_minutes,academic_year_id) VALUES (?,?,?,?)");
        $stmt->bind_param('ssii',$name,$desc,$limit,$ay);
        $stmt->execute();
    }
    header('Location: subjects.php'); exit;
}
if (isset($_GET['delete'])) {
    $db->query("DELETE FROM subjects WHERE id=".(int)$_GET['delete']);
    header('Location: subjects.php'); exit;
}

$subjects = $db->query("SELECT s.*,ay.year_label,(SELECT COUNT(*) FROM questions WHERE subject_id=s.id) as q_count FROM subjects s LEFT JOIN academic_years ay ON s.academic_year_id=ay.id ORDER BY s.subject_name")->fetch_all(MYSQLI_ASSOC);
$years    = $db->query("SELECT * FROM academic_years ORDER BY year_label DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Subjects — Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--gold-light:#e8c97e;--sidebar:#08131e;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.18);--card-bg:rgba(255,255,255,.04);}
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
    .add-form{background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:1.8rem;margin-bottom:2rem;}
    .add-form h2{font-family:'Playfair Display',serif;font-size:1.1rem;margin-bottom:1.2rem;}
    .form-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1rem;}
    .form-group{display:flex;flex-direction:column;gap:.35rem;}
    label{font-size:.76rem;color:var(--text-muted);letter-spacing:.06em;text-transform:uppercase;}
    input,select,textarea{background:rgba(255,255,255,.06);border:1px solid var(--border);color:var(--white);padding:.65rem .9rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.9rem;width:100%;}
    input:focus,select:focus,textarea:focus{outline:none;border-color:var(--gold);}
    select option{background:var(--navy);}
    .btn{display:inline-block;padding:.55rem 1.2rem;border-radius:7px;font-size:.85rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;font-family:'DM Sans',sans-serif;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-primary:hover{background:var(--gold-light);}
    .btn-red{background:rgba(224,82,82,.12);color:#f5a0a0;border:1px solid rgba(224,82,82,.3);}
    .btn-blue{background:rgba(100,160,230,.12);color:#9ac5f5;border:1px solid rgba(100,160,230,.3);}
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
  <a href="subjects.php" class="nav-item active">📚 Subjects</a>
  <a href="questions.php" class="nav-item">❓ Questions</a>
  <a href="exams.php" class="nav-item">📝 Examinations</a>
  <a href="results.php" class="nav-item">📈 Results</a>
  <a href="academic_years.php" class="nav-item">🗓 Academic Years</a>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-btn">Sign out →</a></div>
</aside>
<main class="main">
  <h1>Manage Subjects</h1>
  <div class="add-form">
    <h2>Add New Subject</h2>
    <form method="POST">
      <div class="form-row">
        <div class="form-group" style="grid-column:1/-1">
          <label>Subject Name *</label>
          <input type="text" name="subject_name" placeholder="e.g. Mathematics" required/>
        </div>
        <div class="form-group">
          <label>Time Limit (minutes)</label>
          <input type="number" name="time_limit_minutes" value="30" min="5"/>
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
        <div class="form-group" style="grid-column:1/-1">
          <label>Description</label>
          <input type="text" name="description" placeholder="Optional description"/>
        </div>
      </div>
      <button type="submit" name="add_subject" class="btn btn-primary">Add Subject</button>
    </form>
  </div>

  <table>
    <thead><tr><th>Subject</th><th>Description</th><th>Time Limit</th><th>Questions</th><th>Year</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if(empty($subjects)): ?>
    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:2rem;">No subjects yet.</td></tr>
    <?php else: foreach($subjects as $sub): ?>
    <tr>
      <td><?=htmlspecialchars($sub['subject_name'])?></td>
      <td><?=htmlspecialchars($sub['description']??'—')?></td>
      <td><?=$sub['time_limit_minutes']?> min</td>
      <td><?=$sub['q_count']?> questions</td>
      <td><?=htmlspecialchars($sub['year_label']??'—')?></td>
      <td>
        <div class="actions">
          <a href="questions.php?subject_id=<?=$sub['id']?>" class="btn btn-blue">Questions</a>
          <a href="?delete=<?=$sub['id']?>" class="btn btn-red" onclick="return confirm('Delete subject and all its questions?')">Delete</a>
        </div>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</main>
</body>
</html>
