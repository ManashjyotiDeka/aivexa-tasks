<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_admin();
require_post_csrf();

$id = (int)($_POST['id'] ?? 0);

if ($id === (int)$me['user_id']) {
    flash('error', 'You can’t delete your own account.');
    redirect('users.php');
}

$target = q('SELECT u.user_id, u.full_name, r.role_code FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?', [$id])->fetch();
if (!$target) {
    flash('error', 'User not found.');
    redirect('users.php');
}

if ($target['role_code'] === 'admin') {
    $admins = (int)q("SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id = u.role_id WHERE r.role_code = 'admin' AND u.is_active = 1")->fetchColumn();
    if ($admins <= 1) {
        flash('error', 'At least one active admin must remain.');
        redirect('users.php');
    }
}

// Assignments are removed (CASCADE); their past updates stay, shown as "Former employee" (SET NULL)
q('DELETE FROM users WHERE user_id = ?', [$id]);
flash('success', $target['full_name'] . ' was deleted.');
redirect('users.php');
