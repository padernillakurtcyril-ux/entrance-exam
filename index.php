<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>UniExam — University Entrance Examination System</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --navy: #0d1b2a;
      --gold: #c9a84c;
      --gold-light: #e8c97e;
      --cream: #f5f0e8;
      --slate: #3d5a80;
      --white: #ffffff;
      --text-muted: #8a9ab5;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--navy);
      color: var(--white);
      min-height: 100vh;
    }

    /* ── NAV ── */
    nav {
      display: flex; align-items: center; justify-content: space-between;
      padding: 1.4rem 3rem;
      border-bottom: 1px solid rgba(201,168,76,.2);
      position: sticky; top: 0; z-index: 100;
      background: rgba(13,27,42,.92);
      backdrop-filter: blur(12px);
    }
    .logo {
      font-family: 'Playfair Display', serif;
      font-size: 1.5rem;
      color: var(--gold);
      letter-spacing: .04em;
    }
    .logo span { color: var(--white); }
    .nav-links { display: flex; gap: 1.5rem; align-items: center; }
    .nav-links a {
      color: var(--text-muted); text-decoration: none;
      font-size: .92rem; letter-spacing: .04em;
      transition: color .2s;
    }
    .nav-links a:hover { color: var(--gold); }
    .btn { display: inline-block; padding: .6rem 1.4rem; border-radius: 6px; font-family: 'DM Sans', sans-serif; font-size: .9rem; font-weight: 500; cursor: pointer; transition: all .22s; text-decoration: none; }
    .btn-outline { border: 1.5px solid var(--gold); color: var(--gold); background: transparent; }
    .btn-outline:hover { background: var(--gold); color: var(--navy); }
    .btn-primary { background: var(--gold); color: var(--navy); border: none; }
    .btn-primary:hover { background: var(--gold-light); transform: translateY(-1px); }

    /* ── HERO ── */
    .hero {
      min-height: 88vh;
      display: flex; flex-direction: column;
      align-items: center; justify-content: center;
      text-align: center;
      padding: 4rem 2rem;
      position: relative;
      overflow: hidden;
    }
    .hero::before {
      content: '';
      position: absolute; inset: 0;
      background: radial-gradient(ellipse 70% 60% at 50% 40%, rgba(201,168,76,.10) 0%, transparent 70%);
      pointer-events: none;
    }
    .hero-badge {
      display: inline-block;
      border: 1px solid rgba(201,168,76,.45);
      color: var(--gold);
      font-size: .78rem;
      letter-spacing: .12em;
      text-transform: uppercase;
      padding: .4rem 1.1rem;
      border-radius: 100px;
      margin-bottom: 2rem;
      animation: fadeUp .7s ease both;
    }
    .hero h1 {
      font-family: 'Playfair Display', serif;
      font-size: clamp(2.6rem, 6vw, 5rem);
      line-height: 1.12;
      max-width: 820px;
      margin-bottom: 1.5rem;
      animation: fadeUp .75s .1s ease both;
    }
    .hero h1 em { color: var(--gold); font-style: normal; }
    .hero p {
      color: var(--text-muted); font-size: 1.1rem;
      max-width: 540px; line-height: 1.7;
      margin-bottom: 2.8rem;
      animation: fadeUp .75s .2s ease both;
    }
    .hero-cta {
      display: flex; gap: 1rem; flex-wrap: wrap;
      justify-content: center;
      animation: fadeUp .75s .3s ease both;
    }
    .btn-lg { padding: .85rem 2.2rem; font-size: 1rem; border-radius: 8px; }

    /* ── FEATURES ── */
    .features {
      padding: 5rem 3rem;
      max-width: 1100px; margin: 0 auto;
    }
    .section-label {
      text-align: center;
      color: var(--gold); font-size: .8rem;
      letter-spacing: .14em; text-transform: uppercase;
      margin-bottom: .8rem;
    }
    .section-title {
      text-align: center;
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem; margin-bottom: 3.5rem;
    }
    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 1.5rem;
    }
    .card {
      background: rgba(255,255,255,.04);
      border: 1px solid rgba(201,168,76,.15);
      border-radius: 14px;
      padding: 2rem 1.6rem;
      transition: transform .22s, border-color .22s;
    }
    .card:hover { transform: translateY(-4px); border-color: rgba(201,168,76,.4); }
    .card-icon { font-size: 2rem; margin-bottom: 1rem; }
    .card h3 { font-size: 1rem; margin-bottom: .6rem; font-weight: 600; }
    .card p { color: var(--text-muted); font-size: .88rem; line-height: 1.6; }

    /* ── FOOTER ── */
    footer {
      border-top: 1px solid rgba(201,168,76,.15);
      text-align: center;
      padding: 2rem;
      color: var(--text-muted); font-size: .82rem;
    }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(22px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    @media(max-width:640px) {
      nav { padding: 1rem 1.2rem; }
      .features { padding: 3rem 1.2rem; }
    }
  </style>
</head>
<body>

<nav>
  <div class="logo">Uni<span>Exam</span></div>
  <div class="nav-links">
    <a href="login.php">Sign In</a>
    <a href="register.php" class="btn btn-outline">Register</a>
    <a href="admin/login.php" class="btn btn-primary">Admin</a>
  </div>
</nav>

<section class="hero">
  <div class="hero-badge">Academic Year 2025–2026</div>
  <h1>University <em>Entrance</em> Examination System</h1>
  <p>A secure, automated platform for managing university admission exams — from registration to results, all in one place.</p>
  <div class="hero-cta">
    <a href="register.php" class="btn btn-primary btn-lg">Apply Now</a>
    <a href="login.php" class="btn btn-outline btn-lg">Existing Applicant</a>
  </div>
</section>

<section class="features">
  <p class="section-label">Platform Features</p>
  <h2 class="section-title">Everything in One System</h2>
  <div class="cards">
    <div class="card">
      <div class="card-icon">📝</div>
      <h3>Online Registration</h3>
      <p>Students register securely and receive a unique Examinee ID upon approval.</p>
    </div>
    <div class="card">
      <div class="card-icon">🎯</div>
      <h3>Automated Examination</h3>
      <p>Timed, multiple-choice exams with randomized question delivery.</p>
    </div>
    <div class="card">
      <div class="card-icon">⚡</div>
      <h3>Instant Scoring</h3>
      <p>Scores are automatically computed and results displayed immediately after submission.</p>
    </div>
    <div class="card">
      <div class="card-icon">📊</div>
      <h3>Dashboard Analytics</h3>
      <p>Admins monitor performance trends, pass rates, and subject analytics.</p>
    </div>
    <div class="card">
      <div class="card-icon">🔒</div>
      <h3>Secure & Reliable</h3>
      <p>Encrypted credentials, session management, and role-based access control.</p>
    </div>
    <div class="card">
      <div class="card-icon">☁️</div>
      <h3>Cloud Hosted</h3>
      <p>Deployed on InfinityFree — accessible anywhere, anytime.</p>
    </div>
  </div>
</section>

<footer>
  &copy; <?= date('Y') ?> UniExam &mdash; Web-Based Automated University Entrance Examination System
</footer>

</body>
</html>
