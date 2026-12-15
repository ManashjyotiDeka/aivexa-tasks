<?php
// Admin: create or edit a task and choose who works on it.
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_admin();

$id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];

$task = ['title' => '', 'description' => '', 'deadline' => date('Y-m-d', strtotime('+7 days'))];
$assigned = [];
$statusId = 1;

if ($isEdit) {
    $task = q('SELECT task_id, title, description, deadline FROM tasks WHERE task_id = ?', [$id])->fetch();
    if (!$task) {
        flash('error', 'Task not found.');
        redirect('index.php');
    }
    $assigned = array_map('intval', q('SELECT user_id FROM task_assignments WHERE task_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN));
    $statusId = current_status_id($id);
}

$people = q("SELECT u.user_id, u.full_name, u.email, r.role_code
               FROM users u JOIN roles r ON r.role_id = u.role_id
              WHERE u.is_active = 1 OR u.user_id IN (SELECT user_id FROM task_assignments WHERE task_id = ?)
              ORDER BY r.role_code = 'admin', u.full_name", [$id])->fetchAll();
$validIds = array_map('intval', array_column($people, 'user_id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $old = $task;
    $oldAssigned = $assigned;

    $task['title']       = trim($_POST['title'] ?? '');
    $task['description'] = trim($_POST['description'] ?? '');
    $task['deadline']    = trim($_POST['deadline'] ?? '');
    $assigned            = array_values(array_intersect(array_map('intval', (array)($_POST['assignees'] ?? [])), $validIds));
    $newStatus           = (int)($_POST['status_id'] ?? 1);

    if ($task['title'] === '')                 $errors[] = 'Title is required.';
    if (mb_strlen($task['title']) > 200)       $errors[] = 'Title must be 200 characters or fewer.';
    $d = DateTime::createFromFormat('Y-m-d', $task['deadline']);
    if (!$d || $d->format('Y-m-d') !== $task['deadline']) $errors[] = 'Pick a valid deadline date.';
    if (!in_array($newStatus, array_map('intval', array_column(statuses(), 'status_id')), true)) $newStatus = 1;

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $names = array_column($people, 'full_name', 'user_id');

            if ($isEdit) {
                q('UPDATE tasks SET title = ?, description = ?, deadline = ? WHERE task_id = ?',
                  [$task['title'], $task['description'] ?: null, $task['deadline'], $id]);

                // Describe what changed so it shows up in the history
                $changes = [];
                if ($old['title'] !== $task['title'])              $changes[] = 'title updated';
                if ((string)$old['description'] !== $task['description']) $changes[] = 'description updated';
                if ($old['deadline'] !== $task['deadline'])        $changes[] = 'deadline ' . fmt_date($old['deadline']) . ' → ' . fmt_date($task['deadline']);

                $added   = array_diff($assigned, $oldAssigned);
                $removed = array_diff($oldAssigned, $assigned);
                if ($removed) {
                    $in = implode(',', array_fill(0, count($removed), '?'));
                    q("DELETE FROM task_assignments WHERE task_id = ? AND user_id IN ($in)", array_merge([$id], array_values($removed)));
                    $changes[] = 'removed ' . implode(', ', array_map(fn($u) => $names[$u] ?? '#' . $u, $removed));
                }
                foreach ($added as $uid) {
                    q('INSERT INTO task_assignments (task_id, user_id) VALUES (?, ?)', [$id, $uid]);
                }
                if ($added) $changes[] = 'assigned ' . implode(', ', array_map(fn($u) => $names[$u] ?? '#' . $u, $added));

                $statusChanged = $newStatus !== $statusId;
                if ($changes || $statusChanged) {
                    $note = $changes ? 'Task edited: ' . implode('; ', $changes) . '.' : 'Status changed by admin.';
                    add_task_update($id, (int)$me['user_id'], $note, $statusChanged ? $newStatus : null);
                }
                $taskId = $id;
                flash('success', 'Task saved.');
            } else {
                q('INSERT INTO tasks (title, description, deadline, created_by) VALUES (?, ?, ?, ?)',
                  [$task['title'], $task['description'] ?: null, $task['deadline'], $me['user_id']]);
                $taskId = (int)$pdo->lastInsertId();
                foreach ($assigned as $uid) {
                    q('INSERT INTO task_assignments (task_id, user_id) VALUES (?, ?)', [$taskId, $uid]);
                }
                $note = 'Task created' . ($assigned ? ' and assigned to ' . implode(', ', array_map(fn($u) => $names[$u], $assigned)) : '') . '.';
                add_task_update($taskId, (int)$me['user_id'], $note, $newStatus);
                flash('success', 'Task created.');
            }
            $pdo->commit();
            redirect('index.php#task-' . $taskId);
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $errors[] = APP_DEBUG ? $ex->getMessage() : 'Could not save the task. Please try again.';
        }
    }
    $statusId = $newStatus;
}

$pageTitle = $isEdit ? 'Edit task' : 'New task';
$activeTab = $isEdit ? 'tasks' : 'new';
$backUrl   = 'index.php' . ($isEdit ? '#task-' . $id : '');
require __DIR__ . '/includes/header.php';
?>

<form method="post" class="card form-card">
  <?= csrf_field() ?>
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

  <label class="field">
    <span>Title</span>
    <input type="text" name="title" value="<?= e($task['title']) ?>" maxlength="200" required placeholder="e.g. Build GetMedEasy product page">
  </label>

  <label class="field">
    <span>Details <em>(optional)</em></span>
    <textarea name="description" rows="4" placeholder="What needs to be done, links, notes…"><?= e($task['description']) ?></textarea>
  </label>

  <div class="field-row">
    <label class="field">
      <span>Deadline</span>
      <input type="date" name="deadline" value="<?= e($task['deadline']) ?>" required>
    </label>
    <label class="field">
      <span>Status</span>
      <select name="status_id">
        <?php foreach (statuses() as $s): ?>
          <option value="<?= $s['status_id'] ?>" <?= (int)$s['status_id'] === $statusId ? 'selected' : '' ?>><?= e($s['status_label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>

  <fieldset class="field">
    <span>Assign to</span>
    <?php if (!$people): ?>
      <p class="muted">No users yet. <a href="user_form.php">Add a team member</a> first.</p>
    <?php endif; ?>
    <div class="pick-list">
      <?php foreach ($people as $p): ?>
        <label class="pick">
          <input type="checkbox" name="assignees[]" value="<?= $p['user_id'] ?>" <?= in_array((int)$p['user_id'], $assigned, true) ? 'checked' : '' ?>>
          <span class="avatar avatar-sm" style="--h:<?= avatar_hue($p['full_name']) ?>"><?= e(initials($p['full_name'])) ?></span>
          <span class="pick-text">
            <b><?= e($p['full_name']) ?></b>
            <small><?= e($p['email']) ?><?= $p['role_code'] === 'admin' ? ' · Admin' : '' ?></small>
          </span>
          <span class="tick"><svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></span>
        </label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <div class="form-actions">
    <a class="btn btn-ghost" href="<?= e($backUrl) ?>">Cancel</a>
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create task' ?></button>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
