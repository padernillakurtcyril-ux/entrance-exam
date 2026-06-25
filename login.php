<?php
require_once 'includes/db.php';
session_start();

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'student') {
    header('Location: student/dashboard.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, password, first_name, last_name, status, student_id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row && password_verify($password, $row['password'])) {
            if ($row['status'] === 'pending') {
                $error = 'Your account is pending admin approval.';
            } elseif ($row['status'] === 'rejected') {
                $error = 'Your application has been rejected. Contact the office.';
            } else {
                $_SESSION['user_id']    = $row['id'];
                $_SESSION['role']       = 'student';
                $_SESSION['full_name']  = $row['first_name'] . ' ' . $row['last_name'];
                $_SESSION['student_id'] = $row['student_id'];
                header('Location: student/dashboard.php'); exit;
            }
        } else {
            $error = 'Invalid email or password.';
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
  <title>Sign In — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root{--navy:#0d1b2a;--gold:#c9a84c;--gold-light:#e8c97e;--white:#fff;--text-muted:#8a9ab5;--border:rgba(201,168,76,.25);--input-bg:rgba(255,255,255,.06);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);min-height:100vh;display:flex;flex-direction:column;}
    nav{display:flex;align-items:center;justify-content:space-between;padding:1.2rem 2.5rem;border-bottom:1px solid var(--border);}
    .logo{font-family:'Playfair Display',serif;font-size:1.4rem;color:var(--gold);text-decoration:none;}
    .logo span{color:var(--white);}
    .center{flex:1;display:flex;align-items:center;justify-content:center;padding:2rem;}
    .card{background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:18px;padding:2.8rem 2.4rem;width:100%;max-width:420px;}
    .card-icon{font-size:2.5rem;text-align:center;margin-bottom:1rem;}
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
    .links{display:flex;justify-content:space-between;margin-top:1.6rem;font-size:.85rem;}
    .links a{color:var(--text-muted);text-decoration:none;transition:color .2s;}
    .links a:hover{color:var(--gold);}
    .register-link{text-align:center;margin-top:1.4rem;font-size:.88rem;color:var(--text-muted);}
    .register-link a{color:var(--gold);text-decoration:none;}
  </style>
</head>
<body>
<nav>
  <a href="index.php" class="logo">Uni<span>Exam</span></a>
</nav>
<div class="center">
  <div class="card">
    <div class="card-icon">🎓</div>
    <h1>Student Sign In</h1>
    <p class="subtitle">Enter your credentials to access the portal</p>

    <?php if ($error): ?>
    <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus/>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required/>
      </div>
      <button type="submit" class="btn btn-primary">Sign In</button>
    </form>

    <div class="links">
      <a href="index.php">← Back to Home</a>
      <a href="admin/login.php">Admin Login →</a>
    </div>
    <p class="register-link">No account yet? <a href="register.php">Register here</a></p>
  </div>
</div>
</body>
</html>
