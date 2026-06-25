<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php'); exit;
}

// -------------------------------------------------------
//  HARDCODED ADMIN CREDENTIALS
//  Change these to whatever you want
// -------------------------------------------------------
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'Admin@1234');
define('ADMIN_FULLNAME', 'Administrator');
// -------------------------------------------------------

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
            $_SESSION['admin_id']   = 1;
            $_SESSION['role']       = 'admin';
            $_SESSION['admin_name'] = ADMIN_FULLNAME;
            header('Location: dashboard.php'); exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--gold-light:#e8c97e;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.25);--input-bg:rgba(255,255,255,.06);--slate:#1a2f45;}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);min-height:100vh;display:flex;align-items:center;justify-content:center;}
    .card{background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:18px;padding:2.8rem 2.4rem;width:100%;max-width:400px;margin:1.5rem;}
    .admin-badge{display:flex;align-items:center;justify-content:center;gap:.5rem;background:rgba(201,168,76,.1);border:1px solid rgba(201,168,76,.3);border-radius:8px;padding:.5rem 1rem;font-size:.8rem;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);margin-bottom:1.8rem;}
    h1{font-family:'Playfair Display',serif;font-size:1.8rem;text-align:center;margin-bottom:.3rem;}
    .subtitle{color:var(--text-muted);text-align:center;font-size:.88rem;margin-bottom:2rem;}
    .alert{background:rgba(224,82,82,.12);border:1px solid rgba(224,82,82,.4);color:#f5a0a0;padding:.8rem 1rem;border-radius:8px;font-size:.88rem;margin-bottom:1.4rem;}
    .form-group{display:flex;flex-direction:column;gap:.4rem;margin-bottom:1.1rem;}
    label{font-size:.78rem;color:var(--text-muted);letter-spacing:.05em;text-transform:uppercase;}
    input{background:var(--input-bg);border:1px solid var(--border);color:var(--white);padding:.72rem 1rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.95rem;transition:border-color .2s;width:100%;}
    input:focus{outline:none;border-color:var(--gold);}
    .btn{display:block;width:100%;padding:.8rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.97rem;font-weight:500;cursor:pointer;transition:all .22s;border:none;text-align:center;margin-top:.5rem;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-primary:hover{background:var(--gold-light);}
    .back{display:block;text-align:center;margin-top:1.5rem;color:var(--text-muted);font-size:.85rem;text-decoration:none;}
    .back:hover{color:var(--gold);}
    .hint{margin-top:1.5rem;padding:.8rem;background:rgba(255,255,255,.03);border-radius:8px;font-size:.78rem;color:var(--text-muted);text-align:center;}
  </style>
</head>
<body>
<div class="card">
  <div class="admin-badge">🔐 Administrator Portal</div>
  <h1>Admin Sign In</h1>
  <p class="subtitle">Restricted access — authorized personnel only</p>

  <?php if ($error): ?>
  <div class="alert"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label>Username</label>
      <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus/>
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" required/>
    </div>
    <button type="submit" class="btn btn-primary">Sign In as Admin</button>
  </form>

  <a href="../index.php" class="back">← Back to Student Portal</a>
</div>
</body>
</html>