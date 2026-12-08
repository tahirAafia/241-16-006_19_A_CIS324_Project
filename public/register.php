<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
if (Auth::check()) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = Auth::register($_POST['full_name'] ?? '', $_POST['email'] ?? '', $_POST['password'] ?? '', $_POST['confirm'] ?? '');
    if ($r['ok']) redirect('login.php');
    $error = $r['msg'];
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register · LibraryMS</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="brand"><div class="brand-mark">L</div> LibraryMS</div>
    <h1>Create account</h1>
    <p class="sub">Join as a library member</p>
    <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('register.php') ?>">
      <div class="form-group">
        <label>Full name</label>
        <input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" class="form-control" required minlength="8">
      </div>
      <div class="form-group">
        <label>Confirm password</label>
        <input type="password" name="confirm" class="form-control" required>
      </div>
      <button class="btn btn-primary w-full" type="submit">Register</button>
    </form>
    <p class="text-muted mt-2" style="text-align:center;font-size:.9rem">
      Already have an account? <a href="<?= url('login.php') ?>">Sign in</a>
    </p>
  </div>
</div>
</body>
</html>
