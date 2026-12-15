<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
require_post_csrf();

$id = (int)($_POST['id'] ?? 0);
// Assignments, updates and status changes go with it (ON DELETE CASCADE)
$n = q('DELETE FROM tasks WHERE task_id = ?', [$id])->rowCount();
flash($n ? 'success' : 'error', $n ? 'Task deleted.' : 'Task not found.');
redirect('index.php');
