<?php
require_once 'includes/db.php';
session_start();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name   = trim($_POST['first_name'] ?? '');
    $last_name    = trim($_POST['last_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    $birthdate    = $_POST['birthdate'] ?? '';
    $gender       = $_POST['gender'] ?? '';
    $contact      = trim($_POST['contact_number'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $strand       = trim($_POST['strand'] ?? '');
    $school       = trim($_POST['school'] ?? '');

    if (!$first_name)  $errors[] = 'First name is required.';
    if (!$last_name)   $errors[] = 'Last name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm_pass) $errors[] = 'Passwords do not match.';
    if (!$birthdate)   $errors[] = 'Birthdate is required.';
    if (!$gender)      $errors[] = 'Gender is required.';

    if (empty($errors)) {
        $db = getDB();
        // Check duplicate email
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Email already registered.';
        } else {
            $student_id = 'STU-' . date('Y') . '-' . str_pad(rand(1,99999),5,'0',STR_PAD_LEFT);
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO users (student_id,first_name,last_name,email,password,birthdate,gender,address,contact_number,strand,school) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('sssssssssss', $student_id,$first_name,$last_name,$email,$hash,$birthdate,$gender,$address,$contact,$strand,$school);
            if ($stmt->execute()) {
                $success = true;
                $_SESSION['reg_student_id'] = $student_id;
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register — UniExam</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --navy:#0d1b2a; --gold:#c9a84c; --gold-light:#e8c97e;
      --cream:#f5f0e8; --slate:#3d5a80; --white:#fff;
      --text-muted:#8a9ab5; --danger:#e05252; --success:#3fba74;
      --input-bg:rgba(255,255,255,.06); --border:rgba(201,168,76,.25);
    }
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'DM Sans',sans-serif;background:var(--navy);color:var(--white);min-height:100vh;}
    nav{display:flex;align-items:center;justify-content:space-between;padding:1.2rem 2.5rem;border-bottom:1px solid var(--border);}
    .logo{font-family:'Playfair Display',serif;font-size:1.4rem;color:var(--gold);text-decoration:none;}
    .logo span{color:var(--white);}
    .back-link{color:var(--text-muted);font-size:.88rem;text-decoration:none;}
    .back-link:hover{color:var(--gold);}

    .page-wrap{max-width:760px;margin:2.5rem auto;padding:0 1.5rem 4rem;}
    .page-title{font-family:'Playfair Display',serif;font-size:2rem;margin-bottom:.4rem;}
    .page-sub{color:var(--text-muted);font-size:.92rem;margin-bottom:2rem;}

    .alert{padding:.9rem 1.2rem;border-radius:8px;margin-bottom:1.5rem;font-size:.9rem;}
    .alert-error{background:rgba(224,82,82,.12);border:1px solid rgba(224,82,82,.4);color:#f5a0a0;}
    .alert-success{background:rgba(63,186,116,.12);border:1px solid rgba(63,186,116,.4);color:#7de3a9;}

    .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;}
    .form-group{display:flex;flex-direction:column;gap:.4rem;}
    .form-group.full{grid-column:1/-1;}
    label{font-size:.82rem;color:var(--text-muted);letter-spacing:.04em;text-transform:uppercase;}
    input,select,textarea{
      background:var(--input-bg);border:1px solid var(--border);
      color:var(--white);padding:.7rem 1rem;border-radius:8px;
      font-family:'DM Sans',sans-serif;font-size:.95rem;
      transition:border-color .2s;width:100%;
    }
    input:focus,select:focus,textarea:focus{outline:none;border-color:var(--gold);}
    select option{background:var(--navy);}
    textarea{resize:vertical;min-height:80px;}

    .section-divider{
      grid-column:1/-1;
      border:none;border-top:1px solid var(--border);
      margin:.5rem 0;
    }
    .section-heading{
      grid-column:1/-1;
      font-size:.78rem;letter-spacing:.1em;text-transform:uppercase;
      color:var(--gold);font-weight:500;
    }

    .btn{display:inline-block;padding:.75rem 2rem;border-radius:8px;font-family:'DM Sans',sans-serif;font-size:.95rem;font-weight:500;cursor:pointer;transition:all .22s;border:none;text-decoration:none;}
    .btn-primary{background:var(--gold);color:var(--navy);}
    .btn-primary:hover{background:var(--gold-light);transform:translateY(-1px);}
    .btn-block{width:100%;text-align:center;margin-top:1.5rem;}

    .login-prompt{text-align:center;margin-top:1.5rem;color:var(--text-muted);font-size:.9rem;}
    .login-prompt a{color:var(--gold);text-decoration:none;}

    .success-card{
      background:rgba(63,186,116,.08);border:1px solid rgba(63,186,116,.35);
      border-radius:14px;padding:2.5rem;text-align:center;
    }
    .success-icon{font-size:3.5rem;margin-bottom:1rem;}
    .success-card h2{font-family:'Playfair Display',serif;font-size:1.8rem;margin-bottom:.5rem;}
    .success-card p{color:var(--text-muted);line-height:1.7;margin-bottom:.4rem;}
    .student-id-box{
      display:inline-block;
      background:rgba(201,168,76,.15);border:1px solid var(--gold);
      color:var(--gold);font-size:1.4rem;font-weight:700;
      padding:.6rem 1.5rem;border-radius:8px;margin:1rem 0;
      letter-spacing:.08em;
    }

    @media(max-width:580px){
      .form-grid{grid-template-columns:1fr;}
      .form-group.full{grid-column:1;}
    }
  </style>
</head>
<body>
<nav>
  <a href="index.php" class="logo">Uni<span>Exam</span></a>
  <a href="login.php" class="back-link">← Sign In</a>
</nav>

<div class="page-wrap">
  <?php if ($success): ?>
  <div class="success-card">
    <div class="success-icon">🎉</div>
    <h2>Registration Successful!</h2>
    <p>Your application has been submitted. Your Student ID is:</p>
    <div class="student-id-box"><?= htmlspecialchars($_SESSION['reg_student_id']) ?></div>
    <p>Please save your Student ID. Your account is <strong>pending admin approval</strong>.<br>You will be notified once your account is activated.</p>
    <br>
    <a href="login.php" class="btn btn-primary">Go to Login</a>
  </div>
  <?php else: ?>

  <h1 class="page-title">Create Account</h1>
  <p class="page-sub">Fill in the form below to register as an examinee.</p>

  <?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <strong>Please fix the following:</strong><br>
    <?php foreach($errors as $e): ?>• <?= htmlspecialchars($e) ?><br><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-grid">
      <p class="section-heading">Personal Information</p>

      <div class="form-group">
        <label>First Name *</label>
        <input type="text" name="first_name" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label>Last Name *</label>
        <input type="text" name="last_name" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label>Birthdate *</label>
        <input type="date" name="birthdate" value="<?= htmlspecialchars($_POST['birthdate'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label>Gender *</label>
        <select name="gender" required>
          <option value="">Select gender</option>
          <option value="Male"   <?= ($_POST['gender']??'')==='Male'?'selected':'' ?>>Male</option>
          <option value="Female" <?= ($_POST['gender']??'')==='Female'?'selected':'' ?>>Female</option>
          <option value="Other"  <?= ($_POST['gender']??'')==='Other'?'selected':'' ?>>Other</option>
        </select>
      </div>
      <div class="form-group">
        <label>Contact Number</label>
        <input type="text" name="contact_number" placeholder="+63 9XX XXX XXXX" value="<?= htmlspecialchars($_POST['contact_number'] ?? '') ?>"/>
      </div>
      <div class="form-group">
        <label>Email Address *</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required/>
      </div>
      <div class="form-group full">
        <label>Home Address</label>
        <textarea name="address"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
      </div>

      <hr class="section-divider">
      <p class="section-heading">Academic Background</p>

      <div class="form-group">
        <label>Senior High School Strand</label>
        <select name="strand">
          <option value="">Select strand</option>
          <option value="STEM">STEM</option>
          <option value="ABM">ABM</option>
          <option value="HUMSS">HUMSS</option>
          <option value="GAS">GAS</option>
          <option value="TVL">TVL</option>
          <option value="Arts and Design">Arts and Design</option>
          <option value="Sports">Sports</option>
        </select>
      </div>
      <div class="form-group">
        <label>School Last Attended</label>
        <input type="text" name="school" value="<?= htmlspecialchars($_POST['school'] ?? '') ?>"/>
      </div>

      <hr class="section-divider">
      <p class="section-heading">Account Security</p>

      <div class="form-group">
        <label>Password * (min 8 chars)</label>
        <input type="password" name="password" required/>
      </div>
      <div class="form-group">
        <label>Confirm Password *</label>
        <input type="password" name="confirm_password" required/>
      </div>

      <div class="form-group full">
        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
      </div>
    </div>
  </form>

  <p class="login-prompt">Already registered? <a href="login.php">Sign in here</a></p>
  <?php endif; ?>
</div>
</body>
</html>
