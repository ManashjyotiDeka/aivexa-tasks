<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_login();

/* ---------- Filters ---------- */
$statusFilter = $_GET['status'] ?? 'all';
$mine         = !empty($_GET['mine']);
$search       = trim($_GET['q'] ?? '');
$validCodes   = array_column(statuses(), 'status_code');
if ($statusFilter !== 'overdue' && !in_array($statusFilter, $validCodes, true)) $statusFilter = 'all';

function filter_url(array $override): string
{
    global $statusFilter, $mine, $search;
    $p = array_merge(['status' => $statusFilter, 'mine' => $mine ? 1 : null, 'q' => $search ?: null], $override);
    $p = array_filter($p, fn($v) => $v !== null && $v !== '' && $v !== 'all');
    return 'index.php' . ($p ? '?' . http_build_query($p) : '');
}

/* ---------- Base query (current status derived from history) ---------- */
$from = "
  FROM tasks t
  LEFT JOIN " . CURRENT_STATUS_SQL . " cs ON cs.task_id = t.task_id
  JOIN task_statuses s ON s.status_id = COALESCE(cs.status_id, 1)
  LEFT JOIN users cu ON cu.user_id = t.created_by
";
$where  = [];
$params = [];
if ($mine) {
    $where[]  = 'EXISTS (SELECT 1 FROM task_assignments a WHERE a.task_id = t.task_id AND a.user_id = ?)';
    $params[] = $me['user_id'];
}
if ($search !== '') {
    $where[]  = '(t.title LIKE ? OR t.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

/* Counts for the summary chips (before the status filter is applied) */
$countSql = "SELECT s.status_code, COUNT(*) n,
                    SUM(s.status_code <> 'complete' AND t.deadline < CURDATE()) overdue
             $from " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY s.status_code';
$counts = ['all' => 0, 'overdue' => 0];
foreach (q($countSql, $params)->fetchAll() as $r) {
    $counts[$r['status_code']] = (int)$r['n'];
    $counts['all']     += (int)$r['n'];
    $counts['overdue'] += (int)$r['overdue'];
}

if ($statusFilter === 'overdue') {
    $where[] = "s.status_code <> 'complete' AND t.deadline < CURDATE()";
} elseif ($statusFilter !== 'all') {
    $where[]  = 's.status_code = ?';
    $params[] = $statusFilter;
}

$tasks = q("SELECT t.task_id, t.title, t.description, t.deadline, t.created_at,
                   s.status_id, s.status_code, s.status_label, cu.full_name AS creator
            $from " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
            ORDER BY s.sort_order, t.deadline, t.task_id DESC", $params)->fetchAll();

/* ---------- Assignees + history for the listed tasks (2 queries total) ---------- */
$assignees = $history = [];
if ($tasks) {
    $ids = array_column($tasks, 'task_id');
    $in  = implode(',', array_fill(0, count($ids), '?'));

    foreach (q("SELECT a.task_id, u.user_id, u.full_name
                  FROM task_assignments a JOIN users u ON u.user_id = a.user_id
                 WHERE a.task_id IN ($in) ORDER BY u.full_name", $ids) as $r) {
        $assignees[$r['task_id']][] = $r;
    }

    foreach (q("SELECT tu.update_id, tu.task_id, tu.note, tu.created_at, u.full_name,
                       s.status_code, s.status_label
                  FROM task_updates tu
                  LEFT JOIN users u ON u.user_id = tu.user_id
                  LEFT JOIN task_update_status tus ON tus.update_id = tu.update_id
                  LEFT JOIN task_statuses s ON s.status_id = tus.status_id
                 WHERE tu.task_id IN ($in)
                 ORDER BY tu.update_id DESC", $ids) as $r) {
        $history[$r['task_id']][] = $r;
    }
}

$pageTitle = 'Tasks';
$activeTab = 'tasks';
require __DIR__ . '/includes/header.php';
?>

<form class="searchbar" method="get" action="index.php" role="search">
  <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
  <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search tasks…" aria-label="Search tasks">
  <?php if ($statusFilter !== 'all'): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
  <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
</form>

<div class="segmented" role="tablist">
  <a href="<?= e(filter_url(['mine' => null])) ?>" class="<?= !$mine ? 'on' : '' ?>">All tasks</a>
  <a href="<?= e(filter_url(['mine' => 1])) ?>" class="<?= $mine ? 'on' : '' ?>">Assigned to me</a>
</div>

<div class="chips" role="tablist">
  <a class="chip <?= $statusFilter === 'all' ? 'on' : '' ?>" href="<?= e(filter_url(['status' => 'all'])) ?>">
    All <b><?= $counts['all'] ?></b></a>
  <?php foreach (statuses() as $s): ?>
    <a class="chip chip-<?= e($s['status_code']) ?> <?= $statusFilter === $s['status_code'] ? 'on' : '' ?>"
       href="<?= e(filter_url(['status' => $s['status_code']])) ?>">
      <?= e($s['status_label']) ?> <b><?= $counts[$s['status_code']] ?? 0 ?></b></a>
  <?php endforeach; ?>
  <?php if ($counts['overdue']): ?>
    <a class="chip chip-overdue <?= $statusFilter === 'overdue' ? 'on' : '' ?>"
       href="<?= e(filter_url(['status' => 'overdue'])) ?>">Overdue <b><?= $counts['overdue'] ?></b></a>
  <?php endif; ?>
</div>

<?php if (!$tasks): ?>
  <div class="empty">
    <svg viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
    <h3>No tasks here</h3>
    <p><?= $search || $statusFilter !== 'all' || $mine ? 'Try a different filter.' :
        (is_admin() ? 'Tap + to create the first task.' : 'Your admin hasn’t added any tasks yet.') ?></p>
  </div>
<?php endif; ?>

<div class="task-list">
<?php foreach ($tasks as $t):
    $tid      = (int)$t['task_id'];
    $people   = $assignees[$tid] ?? [];
    $log      = $history[$tid] ?? [];
    $canPost  = is_admin() || in_array((int)$me['user_id'], array_map('intval', array_column($people, 'user_id')), true);
?>
  <article class="task-card status-<?= e($t['status_code']) ?>" id="task-<?= $tid ?>">
    <div class="task-top">
      <span class="pill pill-<?= e($t['status_code']) ?>"><?= e($t['status_label']) ?></span>
      <?= deadline_badge($t['deadline'], $t['status_code']) ?>
      <?php if (is_admin()): ?>
        <div class="menu">
          <button type="button" class="icon-btn icon-btn-sm" data-menu aria-label="Task actions">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.3"/><circle cx="12" cy="12" r="1.3"/><circle cx="12" cy="19" r="1.3"/></svg>
          </button>
          <div class="menu-pop" hidden>
            <a href="task_form.php?id=<?= $tid ?>">Edit task</a>
            <form method="post" action="task_delete.php" data-confirm="Delete “<?= e($t['title']) ?>” and its whole history?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $tid ?>">
              <button type="submit" class="danger">Delete task</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <h3 class="task-title"><?= e($t['title']) ?></h3>
    <?php if ($t['description']): ?>
      <p class="task-desc"><?= nl2br(e($t['description'])) ?></p>
    <?php endif; ?>

    <div class="task-meta">
      <div class="avatars">
        <?php foreach (array_slice($people, 0, 4) as $p): ?>
          <span class="avatar avatar-xs" style="--h:<?= avatar_hue($p['full_name']) ?>" title="<?= e($p['full_name']) ?>"><?= e(initials($p['full_name'])) ?></span>
        <?php endforeach; ?>
        <?php if (count($people) > 4): ?><span class="avatar avatar-xs avatar-more">+<?= count($people) - 4 ?></span><?php endif; ?>
      </div>
      <span class="assignee-names">
        <?= $people ? e(implode(', ', array_column($people, 'full_name'))) : '<i>Unassigned</i>' ?>
      </span>
    </div>

    <details class="history" <?= isset($_GET['open']) && (int)$_GET['open'] === $tid ? 'open' : '' ?>>
      <summary>
        <span>History · <?= count($log) ?> update<?= count($log) === 1 ? '' : 's' ?></span>
        <svg class="chev" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
      </summary>

      <?php if ($canPost): ?>
      <form method="post" action="task_update.php" class="update-form">
        <?= csrf_field() ?>
        <input type="hidden" name="task_id" value="<?= $tid ?>">
        <textarea name="note" rows="2" placeholder="What did you do on this task?" maxlength="2000"></textarea>
        <div class="update-row">
          <select name="status_id" aria-label="Status">
            <?php foreach (statuses() as $s): ?>
              <option value="<?= $s['status_id'] ?>" <?= (int)$s['status_id'] === (int)$t['status_id'] ? 'selected' : '' ?>>
                <?= e($s['status_label']) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-primary btn-sm" type="submit">Post update</button>
        </div>
      </form>
      <?php endif; ?>

      <ol class="timeline">
        <?php foreach ($log as $h): ?>
          <li>
            <span class="avatar avatar-xs" style="--h:<?= avatar_hue($h['full_name'] ?? '') ?>"><?= e(initials($h['full_name'] ?? '?')) ?></span>
            <div class="tl-body">
              <div class="tl-head">
                <b><?= e($h['full_name'] ?? 'Former employee') ?></b>
                <time datetime="<?= e($h['created_at']) ?>"><?= e(fmt_datetime($h['created_at'])) ?></time>
              </div>
              <?php if ($h['status_code']): ?>
                <span class="pill pill-xs pill-<?= e($h['status_code']) ?>">→ <?= e($h['status_label']) ?></span>
              <?php endif; ?>
              <p><?= nl2br(e($h['note'])) ?></p>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
      <p class="created-by">Created <?= e(fmt_datetime($t['created_at'])) ?><?= $t['creator'] ? ' by ' . e($t['creator']) : '' ?></p>
    </details>
  </article>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
