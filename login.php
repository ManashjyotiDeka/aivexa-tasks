<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) redirect('index.php');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Simple brute-force brake: 5 failures → wait 60 s
    $_SESSION['login_fail'] = $_SESSION['login_fail'] ?? ['n' => 0, 't' => 0];
    $lf = &$_SESSION['login_fail'];
    if ($lf['n'] >= 5 && time() - $lf['t'] < 60) {
        $error = 'Too many attempts. Please wait a minute and try again.';
    } elseif (attempt_login($email, $password)) {
        unset($_SESSION['login_fail']);
        redirect('index.php');
    } else {
        $lf['n']++;
        $lf['t'] = time();
        $error = 'Wrong email or password, or the account is inactive.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#4338ca">
<title>Sign in · <?= e(APP_NAME) ?></title>
<link rel="manifest" href="assets/manifest.json">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/app.css?v=1">
</head>
<body class="login-body">
  <div class="login-hero">
    <span class="brand-mark brand-mark-lg">A</span>
    <h1><?= e(APP_NAME) ?></h1>
    <p><?= e(COMPANY) ?></p>
  </div>

  <form method="post" class="login-card" autocomplete="on">
    <?= csrf_field() ?>
    <h2>Sign in</h2>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <label class="field">
      <span>Email</span>
      <input type="email" name="email" value="<?= e($email) ?>" required autofocus
             autocomplete="username" inputmode="email" placeholder="you@aivexa.in">
    </label>
    <label class="field">
      <span>Password</span>
      <div class="pw-wrap">
        <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Show password">Show</button>
      </div>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Sign in</button>
  </form>
  <script src="assets/app.js?v=1"></script>
</body>
</html>
