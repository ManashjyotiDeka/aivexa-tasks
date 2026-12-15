<?php
// Employee (or admin) posts a progress step and/or a status change.
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_login();
require_post_csrf();

$taskId   = (int)($_POST['task_id'] ?? 0);
$note     = trim($_POST['note'] ?? '');
$statusId = (int)($_POST['status_id'] ?? 0);

$task = q('SELECT task_id, title FROM tasks WHERE task_id = ?', [$taskId])->fetch();
if (!$task) {
    flash('error', 'That task no longer exists.');
    redirect('index.php');
}
if (!can_update_task($me, $taskId)) {
    flash('error', 'You can only update tasks assigned to you.');
    redirect('index.php#task-' . $taskId);
}

$validStatus = in_array($statusId, array_map('intval', array_column(statuses(), 'status_id')), true);
$current     = current_status_id($taskId);
$changed     = $validStatus && $statusId !== $current;

if ($note === '' && !$changed) {
    flash('error', 'Write what you did, or change the status.');
    redirect('index.php?open=' . $taskId . '#task-' . $taskId);
}
if (mb_strlen($note) > 2000) $note = mb_substr($note, 0, 2000);

if ($note === '') {
    $label = array_column(statuses(), 'status_label', 'status_id')[$statusId];
    $note  = 'Status changed to ' . $label . '.';
}

add_task_update($taskId, (int)$me['user_id'], $note, $changed ? $statusId : null);
flash('success', 'Update posted.');
redirect('index.php?open=' . $taskId . '#task-' . $taskId);
