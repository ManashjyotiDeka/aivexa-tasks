<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_admin();

$users = q("SELECT u.user_id, u.full_name, u.email, u.is_active, r.role_code, r.role_name,
                   (SELECT COUNT(*) FROM task_assignments a
                      LEFT JOIN " . CURRENT_STATUS_SQL . " cs ON cs.task_id = a.task_id
                     WHERE a.user_id = u.user_id AND COALESCE(cs.status_id, 1) <> 3) AS open_tasks
              FROM users u JOIN roles r ON r.role_id = u.role_id
             ORDER BY u.is_active DESC, r.role_id, u.full_name")->fetchAll();

$pageTitle = 'Team';
$activeTab = 'users';
require __DIR__ . '/includes/header.php';
?>

<div class="section-head">
  <h2><?= count($users) ?> member<?= count($users) === 1 ? '' : 's' ?></h2>
  <a class="btn btn-primary btn-sm" href="user_form.php">
    <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg> Add user</a>
</div>

<ul class="list card">
  <?php foreach ($users as $u): ?>
    <li class="list-item <?= $u['is_active'] ? '' : 'inactive' ?>">
      <span class="avatar" style="--h:<?= avatar_hue($u['full_name']) ?>"><?= e(initials($u['full_name'])) ?></span>
      <a class="list-text" href="user_form.php?id=<?= $u['user_id'] ?>">
        <b><?= e($u['full_name']) ?><?= (int)$u['user_id'] === (int)$me['user_id'] ? ' <em>(you)</em>' : '' ?></b>
        <small><?= e($u['email']) ?></small>
        <span class="tags">
          <span class="tag <?= $u['role_code'] === 'admin' ? 'tag-admin' : '' ?>"><?= e($u['role_name']) ?></span>
          <?php if (!$u['is_active']): ?><span class="tag tag-off">Inactive</span><?php endif; ?>
          <span class="tag tag-soft"><?= (int)$u['open_tasks'] ?> open task<?= (int)$u['open_tasks'] === 1 ? '' : 's' ?></span>
        </span>
      </a>
      <div class="list-actions">
        <a class="icon-btn icon-btn-sm" href="user_form.php?id=<?= $u['user_id'] ?>" aria-label="Edit <?= e($u['full_name']) ?>">
          <svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M14 6l4 4"/></svg></a>
        <?php if ((int)$u['user_id'] !== (int)$me['user_id']): ?>
          <form method="post" action="user_delete.php" data-confirm="Delete <?= e($u['full_name']) ?>? Their past updates stay in task history.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['user_id'] ?>">
            <button class="icon-btn icon-btn-sm icon-danger" type="submit" aria-label="Delete <?= e($u['full_name']) ?>">
              <svg viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg></button>
          </form>
        <?php endif; ?>
      </div>
    </li>
  <?php endforeach; ?>
</ul>

<?php require __DIR__ . '/includes/footer.php'; ?>
