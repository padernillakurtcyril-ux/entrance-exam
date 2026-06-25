<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();

$filter_subject = (int)($_GET['subject_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $sub_id  = (int)$_POST['subject_id'];
    $qtext   = trim($_POST['question_text']);
    $a = trim($_POST['option_a']); $b = trim($_POST['option_b']);
    $c = trim($_POST['option_c']); $d = trim($_POST['option_d']);
    $correct = strtoupper($_POST['correct_answer']);
    $points  = (int)($_POST['points'] ?? 1);

    if ($sub_id && $qtext && $a && $b && $c && $d && in_array($correct,['A','B','C','D'])) {
        $stmt = $db->prepare("INSERT INTO questions (subject_id,question_text,option_a,option_b,option_c,option_d,correct_answer,points) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param('issssssi',$sub_id,$qtext,$a,$b,$c,$d,$correct,$points);
        $stmt->execute();
    }
    header('Location: questions.php'.($filter_subject?"?subject_id=$filter_subject":'')); exit;
}
if (isset($_GET['delete'])) {
    $db->query("DELETE FROM questions WHERE id=".(int)$_GET['delete']);
    header('Location: questions.php'.($filter_subject?"?subject_id=$filter_subject":'')); exit;
}

$where = $filter_subject ? "WHERE q.subject_id=$filter_subject" : '';
$questions = $db->query("SELECT q.*,s.subject_name FROM questions q JOIN subjects s ON q.subject_id=s.id $where ORDER BY q.id DESC")->fetch_all(MYSQLI_ASSOC);
$subjects  = $db->query("SELECT * FROM subjects ORDER BY subject_name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Questions — Admin</title>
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
    .main{flex:1;padding:2rem;overflow-y:auto;}
    h1{font-family:'Playfair Display',serif;font-size:1.7rem;margin-bottom:1.5rem;}
    .add-form{background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:1.8rem;margin-bottom:2rem;}
    .add-form h2{font-family:'Playfair Display',serif;font-size:1.1rem;margin-bottom:1.2rem;}
    .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
    .form-group{display:flex;flex-direction:column;gap:.35rem;}
    .form-group.full{grid-column:1/-1;}
    label{font-size:.76rem;color:var(--text-muted);letter-spacing:.06em;text-transform:uppercase;}
    input,select,textarea{background:rgba(255,255,255,.06);border:1px solid var(--border);color:var(--white);padding:.65rem .9rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.9rem;width:100%;}
    input:focus,select:focus,textarea:focus{outline:none;border-color:var(--gold);}
    textarea{min-height:80px;resize:vertical;}
    select option{background:var(--navy);}
    .btn{display:inline-block;padding:.5rem 1.1rem;border-radius:7px;font-size:.82rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;font-family:'DM Sans',sans-serif;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-red{background:rgba(224,82,82,.12);color:#f5a0a0;border:1px solid rgba(224,82,82,.3);}
    .filter-bar{display:flex;gap:.7rem;margin-bottom:1.2rem;align-items:center;flex-wrap:wrap;}
    .filter-bar select{width:auto;}
    table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
    th{text-align:left;font-size:.72rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.6rem 1rem;border-bottom:1px solid var(--border);background:rgba(0,0,0,.15);}
    td{padding:.72rem 1rem;font-size:.85rem;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:top;}
    tr:last-child td{border-bottom:none;}
    .correct-ans{display:inline-block;background:rgba(201,168,76,.15);color:var(--gold);padding:.1rem .5rem;border-radius:4px;font-size:.78rem;font-weight:600;}
    .q-text{max-width:320px;}
    @media(max-width:580px){.form-grid{grid-template-columns:1fr;}.form-group.full{grid-column:1;}}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span><small>Admin Panel</small></div>
  <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
  <a href="students.php" class="nav-item">👥 Students</a>
  <a href="subjects.php" class="nav-item">📚 Subjects</a>
  <a href="questions.php" class="nav-item active">❓ Questions</a>
  <a href="exams.php" class="nav-item">📝 Examinations</a>
  <a href="results.php" class="nav-item">📈 Results</a>
  <a href="academic_years.php" class="nav-item">🗓 Academic Years</a>
  <div class="sidebar-footer"><a href="../logout.php" class="logout-btn">Sign out →</a></div>
</aside>
<main class="main">
  <h1>Manage Questions</h1>
  <div class="add-form">
    <h2>Add New Question</h2>
    <form method="POST">
      <div class="form-grid">
        <div class="form-group full">
          <label>Subject *</label>
          <select name="subject_id" required>
            <option value="">Select subject</option>
            <?php foreach($subjects as $sub): ?>
            <option value="<?=$sub['id']?>" <?=$filter_subject==$sub['id']?'selected':''?>><?=htmlspecialchars($sub['subject_name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group full">
          <label>Question Text *</label>
          <textarea name="question_text" required placeholder="Enter the question here..."></textarea>
        </div>
        <div class="form-group"><label>Option A *</label><input type="text" name="option_a" required/></div>
        <div class="form-group"><label>Option B *</label><input type="text" name="option_b" required/></div>
        <div class="form-group"><label>Option C *</label><input type="text" name="option_c" required/></div>
        <div class="form-group"><label>Option D *</label><input type="text" name="option_d" required/></div>
        <div class="form-group">
          <label>Correct Answer *</label>
          <select name="correct_answer" required>
            <option value="A">A</option><option value="B">B</option>
            <option value="C">C</option><option value="D">D</option>
          </select>
        </div>
        <div class="form-group">
          <label>Points</label>
          <input type="number" name="points" value="1" min="1"/>
        </div>
        <div class="form-group full">
          <button type="submit" name="add_question" class="btn btn-primary" style="width:auto;">Add Question</button>
        </div>
      </div>
    </form>
  </div>

  <div class="filter-bar">
    <span style="color:var(--text-muted);font-size:.88rem;">Filter by subject:</span>
    <select onchange="window.location='?subject_id='+this.value">
      <option value="0">All subjects</option>
      <?php foreach($subjects as $sub): ?>
      <option value="<?=$sub['id']?>" <?=$filter_subject==$sub['id']?'selected':''?>><?=htmlspecialchars($sub['subject_name'])?></option>
      <?php endforeach; ?>
    </select>
    <span style="color:var(--text-muted);font-size:.82rem;"><?=count($questions)?> questions</span>
  </div>

  <table>
    <thead><tr><th>#</th><th>Question</th><th>Subject</th><th>Options</th><th>Answer</th><th>Pts</th><th></th></tr></thead>
    <tbody>
    <?php if(empty($questions)): ?>
    <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:2rem;">No questions found.</td></tr>
    <?php else: foreach($questions as $i=>$q): ?>
    <tr>
      <td style="color:var(--text-muted)"><?=$i+1?></td>
      <td class="q-text"><?=htmlspecialchars(substr($q['question_text'],0,100).(strlen($q['question_text'])>100?'...':''))?></td>
      <td><?=htmlspecialchars($q['subject_name'])?></td>
      <td style="font-size:.78rem;color:var(--text-muted);">
        A: <?=htmlspecialchars(substr($q['option_a'],0,30))?><br>
        B: <?=htmlspecialchars(substr($q['option_b'],0,30))?><br>
        C: <?=htmlspecialchars(substr($q['option_c'],0,30))?><br>
        D: <?=htmlspecialchars(substr($q['option_d'],0,30))?>
      </td>
      <td><span class="correct-ans"><?=$q['correct_answer']?></span></td>
      <td><?=$q['points']?></td>
      <td><a href="?delete=<?=$q['id']?><?=$filter_subject?"&subject_id=$filter_subject":''?>" class="btn btn-red" onclick="return confirm('Delete this question?')">Del</a></td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</main>
</body>
</html>
