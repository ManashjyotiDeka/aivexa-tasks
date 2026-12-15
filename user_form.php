<?php
// Admin: add or edit a user.
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_admin();

$id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$isSelf = $isEdit && $id === (int)$me['user_id'];
$errors = [];
$roles  = roles();
$roleIds = array_map('intval', array_column($roles, 'role_id'));

$user = ['full_name' => '', 'email' => '', 'role_id' => 2, 'is_active' => 1];
if ($isEdit) {
    $user = q('SELECT user_id, full_name, email, role_id, is_active FROM users WHERE user_id = ?', [$id])->fetch();
    if (!$user) {
        flash('error', 'User not found.');
        redirect('users.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $user['full_name'] = trim($_POST['full_name'] ?? '');
    $user['email']     = strtolower(trim($_POST['email'] ?? ''));
    $user['role_id']   = (int)($_POST['role_id'] ?? 2);
    $user['is_active'] = !empty($_POST['is_active']) ? 1 : 0;
    $password          = $_POST['password'] ?? '';

    // You can't lock yourself out
    if ($isSelf) {
        $user['role_id']   = 1;
        $user['is_active'] = 1;
    }

    if ($user['full_name'] === '')                              $errors[] = 'Name is required.';
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL))     $errors[] = 'Enter a valid email.';
    if (!in_array($user['role_id'], $roleIds, true))            $errors[] = 'Pick a role.';
    if (!$isEdit && $password === '')                           $errors[] = 'Set a password for the new user.';
    if ($password !== '' && strlen($password) < 8)              $errors[] = 'Password must be at least 8 characters.';

    $dupe = q('SELECT 1 FROM users WHERE email = ? AND user_id <> ?', [$user['email'], $id])->fetchColumn();
    if ($dupe) $errors[] = 'Another user already has that email.';

    if (!$errors) {
        if ($isEdit) {
            q('UPDATE users SET full_name = ?, email = ?, role_id = ?, is_active = ? WHERE user_id = ?',
              [$user['full_name'], $user['email'], $user['role_id'], $user['is_active'], $id]);
            if ($password !== '') {
                q('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'User updated.');
        } else {
            q('INSERT INTO users (full_name, email, role_id, is_active, password_hash) VALUES (?, ?, ?, ?, ?)',
              [$user['full_name'], $user['email'], $user['role_id'], $user['is_active'], password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'User added. Share the email and password with them.');
        }
        redirect('users.php');
    }
}

$pageTitle = $isEdit ? 'Edit user' : 'Add user';
$activeTab = 'users';
$backUrl   = 'users.php';
require __DIR__ . '/includes/header.php';
?>

<form method="post" class="card form-card" autocomplete="off">
  <?= csrf_field() ?>
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

  <label class="field">
    <span>Full name</span>
    <input type="text" name="full_name" value="<?= e($user['full_name']) ?>" maxlength="100" required autocomplete="off">
  </label>

  <label class="field">
    <span>Email (used to sign in)</span>
    <input type="email" name="email" value="<?= e($user['email']) ?>" maxlength="150" required inputmode="email" autocomplete="off">
  </label>

  <label class="field">
    <span><?= $isEdit ? 'New password <em>(leave blank to keep current)</em>' : 'Password' ?></span>
    <div class="pw-wrap">
      <input type="password" name="password" minlength="8" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password" placeholder="At least 8 characters">
      <button type="button" class="pw-toggle" data-pw-toggle aria-label="Show password">Show</button>
    </div>
  </label>

  <div class="field">
    <span>Role</span>
    <div class="radio-cards">
      <?php foreach ($roles as $r): ?>
        <label class="radio-card">
          <input type="radio" name="role_id" value="<?= $r['role_id'] ?>"
                 <?= (int)$user['role_id'] === (int)$r['role_id'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
          <span><b><?= e($r['role_name']) ?></b>
            <small><?= $r['role_code'] === 'admin' ? 'Manages tasks and team' : 'Updates assigned tasks' ?></small></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <label class="switch-row">
    <span><b>Active</b><small>Inactive users can’t sign in</small></span>
    <input type="checkbox" name="is_active" value="1" class="switch" <?= $user['is_active'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
  </label>
  <?php if ($isSelf): ?><p class="muted small">You can’t change your own role or deactivate yourself.</p><?php endif; ?>

  <div class="form-actions">
    <a class="btn btn-ghost" href="users.php">Cancel</a>
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Add user' ?></button>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
