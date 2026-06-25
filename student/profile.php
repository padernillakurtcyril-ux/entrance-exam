<?php
require_once '../includes/auth.php';
requireLogin();
$db  = getDB();
$uid = $_SESSION['user_id'];

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contact = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $school  = trim($_POST['school'] ?? '');
    $strand  = trim($_POST['strand'] ?? '');

    // Password change
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($new_pass) {
        if (strlen($new_pass) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($new_pass !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET contact_number=?,address=?,school=?,strand=?,password=? WHERE id=?")->bind_param('sssssi',$contact,$address,$school,$strand,$hash,$uid) && true;
            $success = 'Profile and password updated.';
        }
    }

    if (!$error) {
        $stmt = $db->prepare("UPDATE users SET contact_number=?,address=?,school=?,strand=? WHERE id=?");
        $stmt->bind_param('ssssi',$contact,$address,$school,$strand,$uid);
        $stmt->execute();
        if (!$success) $success = 'Profile updated successfully.';
    }
}

$user = $db->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>My Profile — UniExam</title>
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
    .alert{padding:.8rem 1.1rem;border-radius:8px;font-size:.88rem;margin-bottom:1.4rem;}
    .alert-success{background:rgba(63,186,116,.12);border:1px solid rgba(63,186,116,.3);color:#7de3a9;}
    .alert-error{background:rgba(224,82,82,.12);border:1px solid rgba(224,82,82,.3);color:#f5a0a0;}
    .profile-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;max-width:700px;}
    .form-group{display:flex;flex-direction:column;gap:.38rem;}
    .form-group.full{grid-column:1/-1;}
    label{font-size:.76rem;color:var(--text-muted);letter-spacing:.06em;text-transform:uppercase;}
    input,select,textarea{background:rgba(255,255,255,.06);border:1px solid var(--border);color:var(--white);padding:.68rem 1rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.9rem;width:100%;transition:border-color .2s;}
    input:focus,select:focus,textarea:focus{outline:none;border-color:var(--gold);}
    input[readonly]{opacity:.55;cursor:not-allowed;}
    textarea{min-height:70px;resize:vertical;}
    select option{background:var(--navy);}
    .section-label{grid-column:1/-1;font-size:.72rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);padding-top:.5rem;border-top:1px solid var(--border);margin-top:.5rem;}
    .btn{display:inline-block;padding:.7rem 1.8rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.9rem;font-weight:500;cursor:pointer;transition:all .2s;border:none;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-primary:hover{background:var(--gold-light);}
    .id-badge{display:inline-block;background:rgba(201,168,76,.1);border:1px solid var(--gold);color:var(--gold);padding:.25rem .7rem;border-radius:6px;font-size:.8rem;letter-spacing:.06em;font-weight:600;margin-bottom:1.2rem;}
    .status-pill{display:inline-block;padding:.22rem .7rem;border-radius:100px;font-size:.78rem;font-weight:600;}
    .status-approved{background:rgba(63,186,116,.15);color:#7de3a9;}
    .status-pending{background:rgba(201,168,76,.15);color:var(--gold);}
    @media(max-width:580px){.profile-grid{grid-template-columns:1fr;}.form-group.full{grid-column:1;}}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="logo">Uni<span>Exam</span></div>
  <a href="dashboard.php" class="nav-item">🏠 Dashboard</a>
  <a href="exams.php" class="nav-item">📝 Examinations</a>
  <a href="results.php" class="nav-item">📊 My Results</a>
  <a href="profile.php" class="nav-item active">👤 My Profile</a>
  <div class="sidebar-footer">
    <div class="user-chip">
      <strong><?=htmlspecialchars($_SESSION['full_name'])?></strong>
      <span><?=htmlspecialchars($_SESSION['student_id'])?></span>
    </div>
    <a href="../logout.php" class="logout-btn">Sign out →</a>
  </div>
</aside>

<main class="main">
  <h1>My Profile</h1>
  <div class="id-badge"><?=htmlspecialchars($user['student_id'])?></div>
  &nbsp; <span class="status-pill status-<?=$user['status']?>"><?=ucfirst($user['status'])?></span>

  <?php if($success): ?><div class="alert alert-success"><?=htmlspecialchars($success)?></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif; ?>

  <form method="POST">
    <div class="profile-grid">
      <p class="section-label">Personal Information</p>

      <div class="form-group">
        <label>First Name</label>
        <input type="text" value="<?=htmlspecialchars($user['first_name'])?>" readonly/>
      </div>
      <div class="form-group">
        <label>Last Name</label>
        <input type="text" value="<?=htmlspecialchars($user['last_name'])?>" readonly/>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" value="<?=htmlspecialchars($user['email'])?>" readonly/>
      </div>
      <div class="form-group">
        <label>Contact Number</label>
        <input type="text" name="contact_number" value="<?=htmlspecialchars($user['contact_number']??'')?>"/>
      </div>
      <div class="form-group">
        <label>Birthdate</label>
        <input type="text" value="<?=$user['birthdate']?date('F j, Y',strtotime($user['birthdate'])):'—'?>" readonly/>
      </div>
      <div class="form-group">
        <label>Gender</label>
        <input type="text" value="<?=htmlspecialchars($user['gender']??'—')?>" readonly/>
      </div>
      <div class="form-group full">
        <label>Address</label>
        <textarea name="address"><?=htmlspecialchars($user['address']??'')?></textarea>
      </div>

      <p class="section-label">Academic Background</p>

      <div class="form-group">
        <label>SHS Strand</label>
        <select name="strand">
          <option value="">Select strand</option>
          <?php foreach(['STEM','ABM','HUMSS','GAS','TVL','Arts and Design','Sports'] as $st): ?>
          <option value="<?=$st?>" <?=($user['strand']??'')===$st?'selected':''?>><?=$st?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>School Last Attended</label>
        <input type="text" name="school" value="<?=htmlspecialchars($user['school']??'')?>"/>
      </div>

      <p class="section-label">Change Password (leave blank to keep current)</p>

      <div class="form-group">
        <label>New Password</label>
        <input type="password" name="new_password" placeholder="Min. 8 characters"/>
      </div>
      <div class="form-group">
        <label>Confirm New Password</label>
        <input type="password" name="confirm_password"/>
      </div>

      <div class="form-group full">
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </div>
  </form>
</main>
</body>
</html>
