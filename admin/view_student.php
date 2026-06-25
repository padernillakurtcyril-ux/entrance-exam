<?php
require_once '../includes/auth.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$s = $db->query("SELECT * FROM users WHERE id=$id")->fetch_assoc();
if (!$s) { header('Location: students.php'); exit; }

$results = $db->query("
    SELECT es.*, e.exam_title, sub.subject_name
    FROM exam_sessions es
    JOIN examinations e ON es.examination_id=e.id
    JOIN subjects sub ON e.subject_id=sub.id
    WHERE es.user_id=$id AND es.status='completed'
    ORDER BY es.submitted_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>View Student — Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.2);--card-bg:rgba(255,255,255,.04);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);padding:2.5rem;}
    .back{color:var(--text-muted);text-decoration:none;font-size:.88rem;display:inline-flex;align-items:center;gap:.4rem;margin-bottom:1.5rem;}
    .back:hover{color:var(--gold);}
    h1{font-family:'Playfair Display',serif;font-size:1.6rem;margin-bottom:.2rem;}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-top:1.5rem;}
    .field{background:var(--card-bg);border:1px solid var(--border);border-radius:10px;padding:1rem 1.2rem;}
    .field label{font-size:.72rem;color:var(--text-muted);letter-spacing:.07em;text-transform:uppercase;}
    .field p{margin-top:.2rem;font-size:.95rem;}
    .pill{display:inline-block;padding:.22rem .7rem;border-radius:100px;font-size:.78rem;font-weight:500;}
    .pill-approved{background:rgba(63,186,116,.15);color:#7de3a9;}
    .pill-pending{background:rgba(201,168,76,.15);color:var(--gold);}
    .pill-rejected{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .pill-Passed{background:rgba(63,186,116,.15);color:#7de3a9;}
    .pill-Failed{background:rgba(224,82,82,.15);color:#f5a0a0;}
    .actions{display:flex;gap:.7rem;margin-top:1.3rem;flex-wrap:wrap;}
    .btn{display:inline-block;padding:.6rem 1.3rem;border-radius:8px;font-size:.88rem;font-weight:500;cursor:pointer;transition:all .2s;text-decoration:none;border:none;}
    .btn-green{background:rgba(63,186,116,.15);color:#7de3a9;border:1px solid rgba(63,186,116,.3);}
    .btn-red{background:rgba(224,82,82,.12);color:#f5a0a0;border:1px solid rgba(224,82,82,.3);}
    h2{font-family:'Playfair Display',serif;font-size:1.2rem;margin:2rem 0 1rem;}
    table{width:100%;border-collapse:collapse;background:var(--card-bg);border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    th{text-align:left;font-size:.72rem;letter-spacing:.07em;text-transform:uppercase;color:var(--text-muted);padding:.6rem 1rem;border-bottom:1px solid var(--border);}
    td{padding:.7rem 1rem;font-size:.86rem;border-bottom:1px solid rgba(255,255,255,.04);}
    tr:last-child td{border-bottom:none;}
    @media(max-width:580px){.grid{grid-template-columns:1fr;}}
  </style>
</head>
<body>
<a href="students.php" class="back">← Back to Students</a>
<h1><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></h1>
<p style="color:var(--text-muted);font-size:.88rem;"><?= htmlspecialchars($s['student_id']) ?> &nbsp;·&nbsp; <span class="pill pill-<?=$s['status']?>"><?=ucfirst($s['status'])?></span></p>

<div class="actions">
  <?php if($s['status']!=='approved'): ?>
  <a href="action_student.php?action=approve&id=<?=$s['id']?>&ref=students" class="btn btn-green">✓ Approve Student</a>
  <?php endif; ?>
  <?php if($s['status']!=='rejected'): ?>
  <a href="action_student.php?action=reject&id=<?=$s['id']?>&ref=students" class="btn btn-red">✗ Reject Application</a>
  <?php endif; ?>
</div>

<div class="grid">
  <div class="field"><label>Email</label><p><?=htmlspecialchars($s['email'])?></p></div>
  <div class="field"><label>Contact</label><p><?=htmlspecialchars($s['contact_number']??'—')?></p></div>
  <div class="field"><label>Birthdate</label><p><?=$s['birthdate']?date('F j, Y',strtotime($s['birthdate'])):'—'?></p></div>
  <div class="field"><label>Gender</label><p><?=htmlspecialchars($s['gender']??'—')?></p></div>
  <div class="field"><label>Strand</label><p><?=htmlspecialchars($s['strand']??'—')?></p></div>
  <div class="field"><label>School</label><p><?=htmlspecialchars($s['school']??'—')?></p></div>
  <div class="field" style="grid-column:1/-1"><label>Address</label><p><?=htmlspecialchars($s['address']??'—')?></p></div>
  <div class="field"><label>Registered</label><p><?=date('F j, Y g:i A',strtotime($s['created_at']))?></p></div>
</div>

<h2>Examination History</h2>
<?php if(empty($results)): ?>
<p style="color:var(--text-muted);">No exams taken yet.</p>
<?php else: ?>
<table>
  <thead><tr><th>Exam</th><th>Subject</th><th>Score</th><th>%</th><th>Remarks</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach($results as $r): ?>
  <tr>
    <td><?=htmlspecialchars($r['exam_title'])?></td>
    <td><?=htmlspecialchars($r['subject_name'])?></td>
    <td><?=$r['score']?>/<?=$r['total_items']?></td>
    <td><?=$r['percentage']?>%</td>
    <td><span class="pill pill-<?=$r['remarks']?>"><?=$r['remarks']?></span></td>
    <td><?=date('M d, Y',strtotime($r['submitted_at']))?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</body>
</html>
