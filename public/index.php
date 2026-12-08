<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
if (Auth::check()) redirect('dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LibraryMS – Online Library Management</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="landing">
  <nav class="landing-nav">
    <div class="brand"><div class="brand-mark">L</div> LibraryMS</div>
    <div class="flex gap-1">
      <a href="<?= url('login.php') ?>" class="btn btn-ghost btn-sm">Sign in</a>
      <a href="<?= url('register.php') ?>" class="btn btn-primary btn-sm">Get started</a>
    </div>
  </nav>

  <section class="landing-hero">
    <div>
      <h1>Modern library system for <span>borrowing, holds & fines</span></h1>
      <p>Search the catalog, borrow books, place reservations when copies are out, track fines, and manage memberships — all in one place.</p>
      <div class="hero-actions">
        <a href="<?= url('register.php') ?>" class="btn btn-primary">Create free account</a>
        <a href="<?= url('login.php') ?>" class="btn btn-ghost">Sign in</a>
      </div>
    </div>
    <div class="hero-card">
      <h3>What you get</h3>
      <ul>
        <li>Book catalog with genre filters</li>
        <li>Borrow & return with due dates</li>
        <li>Reservation queue when unavailable</li>
        <li>Automatic overdue fines</li>
        <li>Wishlist & member dashboard</li>
        <li>Admin analytics & loan control</li>
      </ul>
    </div>
  </section>

  <!-- Library Hours & Contact -->
  <section style="max-width:1200px;margin:0 auto;padding:0 5% 4rem;display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
    <div class="hero-card" style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1)">
      <h3 style="color:var(--gold);margin-bottom:.75rem">Library Hours</h3>
      <ul style="list-style:none;color:#e2e8f0;font-size:.95rem;line-height:1.8">
        <li><strong>Saturday – Thursday</strong> &nbsp; 08:00 AM – 08:00 PM</li>
        <li><strong>Friday</strong> &nbsp; Closed</li>
        <li><strong>Public Holidays</strong> &nbsp; Closed</li>
      </ul>
    </div>
    <div class="hero-card" style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1)">
      <h3 style="color:var(--gold);margin-bottom:.75rem">Contact</h3>
      <ul style="list-style:none;color:#e2e8f0;font-size:.95rem;line-height:1.8">
        <li>Circulation Desk &nbsp; Ext. 65267</li>
        <li>Email &nbsp; library@example.com</li>
        <li>For fines & membership issues, visit the circulation desk or use the online portal.</li>
      </ul>
    </div>
  </section>

  <script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
