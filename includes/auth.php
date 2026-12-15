<?php
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;

    $user = null;
    if (!empty($_SESSION['uid'])) {
        $user = q(
            'SELECT u.user_id, u.full_name, u.email, u.is_active, r.role_code, r.role_name
               FROM users u JOIN roles r ON r.role_id = u.role_id
              WHERE u.user_id = ?',
            [$_SESSION['uid']]
        )->fetch() ?: null;

        // Deleted or deactivated while logged in → force logout
        if (!$user || !$user['is_active']) {
            $_SESSION = [];
            session_regenerate_id(true);
            $user = null;
        }
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role_code'] === 'admin';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) redirect('login.php');
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role_code'] !== 'admin') {
        flash('error', 'Only an administrator can do that.');
        redirect('index.php');
    }
    return $u;
}

function attempt_login(string $email, string $password): bool
{
    $row = q('SELECT user_id, password_hash, is_active FROM users WHERE email = ?', [$email])->fetch();
    if (!$row || !$row['is_active'] || !password_verify($password, $row['password_hash'])) {
        return false;
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE user_id = ?',
          [password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$row['user_id'];
    return true;
}

/** Can this user post updates on the task? Admin: any task. Employee: only assigned tasks. */
function can_update_task(array $user, int $taskId): bool
{
    if ($user['role_code'] === 'admin') return true;
    return (bool)q('SELECT 1 FROM task_assignments WHERE task_id = ? AND user_id = ?',
                   [$taskId, $user['user_id']])->fetchColumn();
}
