<?php
/** HTML-escape */
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST'
        || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid or expired request. Please go back and try again.');
    }
}

/* ---------- Formatting ---------- */
function fmt_date(?string $d): string
{
    return $d ? date('d M Y', strtotime($d)) : '—';
}

function fmt_datetime(?string $d): string
{
    return $d ? date('d M Y, h:i A', strtotime($d)) : '—';
}

function initials(?string $name): string
{
    $name = trim((string)$name);
    if ($name === '') return '?';
    $parts = preg_split('/\s+/', $name);
    $s = mb_substr($parts[0], 0, 1);
    if (count($parts) > 1) $s .= mb_substr(end($parts), 0, 1);
    return mb_strtoupper($s);
}

/** A stable soft colour for an avatar, based on the name */
function avatar_hue(?string $name): int
{
    return crc32((string)$name) % 360;
}

/** Days left until the deadline (negative = overdue) */
function days_left(string $deadline): int
{
    $today = new DateTime('today');
    $d     = new DateTime($deadline);
    return (int)$today->diff($d)->format('%r%a');
}

function deadline_badge(string $deadline, string $statusCode): string
{
    if ($statusCode === 'complete') {
        return '<span class="due">' . e(fmt_date($deadline)) . '</span>';
    }
    $n = days_left($deadline);
    if ($n < 0)  return '<span class="due due-over">Overdue · ' . e(fmt_date($deadline)) . '</span>';
    if ($n === 0) return '<span class="due due-soon">Due today</span>';
    if ($n <= 2) return '<span class="due due-soon">Due in ' . $n . ' day' . ($n > 1 ? 's' : '') . '</span>';
    return '<span class="due">' . e(fmt_date($deadline)) . '</span>';
}

/* ---------- Lookups ---------- */
function statuses(): array
{
    static $rows = null;
    if ($rows === null) {
        $rows = q('SELECT status_id, status_code, status_label FROM task_statuses ORDER BY sort_order')->fetchAll();
    }
    return $rows;
}

function roles(): array
{
    return q('SELECT role_id, role_code, role_name FROM roles ORDER BY role_id')->fetchAll();
}

/** Write one entry in a task's history, optionally with a status change. */
function add_task_update(int $taskId, ?int $userId, string $note, ?int $statusId = null): int
{
    q('INSERT INTO task_updates (task_id, user_id, note) VALUES (?, ?, ?)', [$taskId, $userId, $note]);
    $updateId = (int)db()->lastInsertId();
    if ($statusId !== null) {
        q('INSERT INTO task_update_status (update_id, status_id) VALUES (?, ?)', [$updateId, $statusId]);
    }
    return $updateId;
}

/**
 * Derived table: each task's CURRENT status = its latest status change.
 * Used instead of a database VIEW, because shared hosts (e.g. InfinityFree)
 * don't allow CREATE VIEW. Columns: task_id, status_id.
 */
const CURRENT_STATUS_SQL = "(
    SELECT tu.task_id, tus.status_id
      FROM task_update_status tus
      JOIN task_updates tu ON tu.update_id = tus.update_id
      JOIN (SELECT tu2.task_id, MAX(tus2.update_id) AS last_id
              FROM task_update_status tus2
              JOIN task_updates tu2 ON tu2.update_id = tus2.update_id
             GROUP BY tu2.task_id) latest ON latest.last_id = tus.update_id
)";

function current_status_id(int $taskId): int
{
    $r = q('SELECT status_id FROM ' . CURRENT_STATUS_SQL . ' cs WHERE task_id = ?', [$taskId])->fetchColumn();
    return $r ? (int)$r : 1;
}
