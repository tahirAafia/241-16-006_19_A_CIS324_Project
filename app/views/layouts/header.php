<?php
Auth::start();
$user = Auth::user();
$page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Library') ?> · LibraryMS</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<?php if ($user): ?>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="brand-mark">L</div>
      <span>Library<span style="color:var(--gold)">MS</span></span>
    </div>
    <nav class="nav">
      <a href="<?= url('dashboard.php') ?>" class="<?= $page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="<?= url('books.php') ?>" class="<?= $page === 'books' ? 'active' : '' ?>">Browse Books</a>
      <?php if (Auth::isStaff()): ?>
        <div class="section">Management</div>
        <a href="<?= url('admin/loans.php') ?>" class="<?= $page === 'loans' ? 'active' : '' ?>">All Loans</a>
        <a href="<?= url('admin/fines.php') ?>" class="<?= $page === 'fines' ? 'active' : '' ?>">Fines</a>
        <a href="<?= url('admin/books.php') ?>" class="<?= $page === 'books' && str_contains($_SERVER['PHP_SELF'], '/admin/') ? 'active' : '' ?>">Manage Books</a>
        <?php if ($user['role'] === 'admin'): ?>
        <a href="<?= url('admin/users.php') ?>" class="<?= $page === 'users' ? 'active' : '' ?>">Users</a>
        <?php endif; ?>
      <?php else: ?>
        <div class="section">My Library</div>
        <a href="<?= url('my-loans.php') ?>" class="<?= $page === 'my-loans' ? 'active' : '' ?>">My Loans</a>
        <a href="<?= url('my-reservations.php') ?>" class="<?= $page === 'my-reservations' ? 'active' : '' ?>">Reservations</a>
        <a href="<?= url('my-fines.php') ?>" class="<?= $page === 'my-fines' ? 'active' : '' ?>">My Fines</a>
        <a href="<?= url('wishlist.php') ?>" class="<?= $page === 'wishlist' ? 'active' : '' ?>">Wishlist</a>
      <?php endif; ?>
    </nav>
    <div class="side-foot">
      <div style="font-weight:600;color:#f1f5f9"><?= e($user['name']) ?></div>
      <span class="badge b-gold" style="margin:.4rem 0"><?= e(ucfirst($user['role'])) ?></span>
      <a href="<?= url('logout.php') ?>" class="btn btn-ghost btn-sm w-full" style="margin-top:.5rem">Logout</a>
    </div>
  </aside>
  <main class="main">
    <div class="topbar">
      <div class="flex items-center gap-1">
        <button class="menu-btn" id="menu-toggle" aria-label="Menu">☰</button>
        <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
      </div>
      <button class="theme-btn" id="theme-toggle" aria-label="Theme">◐</button>
    </div>
<?php endif; ?>
