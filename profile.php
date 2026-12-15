<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $current = $_POST['current'] ?? '';
    $new     = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    $hash = q('SELECT password_hash FROM users WHERE user_id = ?', [$me['user_id']])->fetchColumn();
    if (!password_verify($current, $hash)) $errors[] = 'Current password is wrong.';
    if (strlen($new) < 8)                  $errors[] = 'New password must be at least 8 characters.';
    if ($new !== $confirm)                 $errors[] = 'New passwords don’t match.';

    if (!$errors) {
        q('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['user_id']]);
        flash('success', 'Password changed.');
        redirect('profile.php');
    }
}

$stats = q("SELECT s.status_code, COUNT(*) n
              FROM task_assignments a
              LEFT JOIN " . CURRENT_STATUS_SQL . " cs ON cs.task_id = a.task_id
              JOIN task_statuses s ON s.status_id = COALESCE(cs.status_id, 1)
             WHERE a.user_id = ?
             GROUP BY s.status_code", [$me['user_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
$updates = (int)q('SELECT COUNT(*) FROM task_updates WHERE user_id = ?', [$me['user_id']])->fetchColumn();

$pageTitle = 'Me';
$activeTab = 'me';
require __DIR__ . '/includes/header.php';
?>

<section class="card profile-card">
  <span class="avatar avatar-lg" style="--h:<?= avatar_hue($me['full_name']) ?>"><?= e(initials($me['full_name'])) ?></span>
  <h2><?= e($me['full_name']) ?></h2>
  <p class="muted"><?= e($me['email']) ?> · <?= e($me['role_name']) ?></p>
  <div class="stat-row">
    <a href="index.php?mine=1&status=yet_to_start"><b><?= (int)($stats['yet_to_start'] ?? 0) ?></b><span>Yet to start</span></a>
    <a href="index.php?mine=1&status=in_process"><b><?= (int)($stats['in_process'] ?? 0) ?></b><span>In process</span></a>
    <a href="index.php?mine=1&status=complete"><b><?= (int)($stats['complete'] ?? 0) ?></b><span>Complete</span></a>
    <div><b><?= $updates ?></b><span>Updates</span></div>
  </div>
</section>

<details class="card collapse" <?= $errors ? 'open' : '' ?>>
  <summary><span>Change password</span><svg class="chev" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg></summary>
  <form method="post" class="form-card-inner">
    <?= csrf_field() ?>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <label class="field"><span>Current password</span>
      <input type="password" name="current" required autocomplete="current-password"></label>
    <label class="field"><span>New password</span>
      <input type="password" name="new" minlength="8" required autocomplete="new-password"></label>
    <label class="field"><span>Confirm new password</span>
      <input type="password" name="confirm" minlength="8" required autocomplete="new-password"></label>
    <button class="btn btn-primary btn-block" type="submit">Update password</button>
  </form>
</details>

<form method="post" action="logout.php">
  <?= csrf_field() ?>
  <button class="btn btn-outline-danger btn-block" type="submit">Sign out</button>
</form>

<p class="footnote"><?= e(COMPANY) ?></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
