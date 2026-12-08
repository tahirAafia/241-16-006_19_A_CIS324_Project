<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
if (Auth::check()) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = Auth::attempt($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($r['ok']) redirect('dashboard.php');
    $error = $r['msg'];
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign in · LibraryMS</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="brand"><div class="brand-mark">L</div> LibraryMS</div>
    <h1>Welcome back</h1>
    <p class="sub">Sign in to your library account</p>
    <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('login.php') ?>">
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-primary w-full" type="submit">Sign in</button>
    </form>
    <p class="text-muted mt-2" style="text-align:center;font-size:.9rem">
      No account? <a href="<?= url('register.php') ?>">Register</a>
    </p>
    <p class="text-muted mt-2" style="text-align:center;font-size:.78rem;border-top:1px solid var(--border);padding-top:1rem">
      Demo (password: <code>password</code>)<br>
      admin@library.com · librarian@library.com · member@library.com
    </p>
  </div>
</div>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
