# Aivexa Tasks — Task Management System
**AIVEXA INNOVATIONS PVT. LTD.** · Core PHP 8 + MySQL (5NF) · Mobile-first, app-style UI

## Features
- **Login** for each employee (email + password, bcrypt hashing, CSRF protection, login throttling).
- **Common task board** (`index.php`): every task shown as a card with its status, deadline, assignees and a **collapsible history** timeline.
- **Status**: Yet to start → In process → Complete, plus automatic *Due today / Due in N days / Overdue* badges.
- **Filters**: All tasks / Assigned to me, status chips with counts, Overdue chip, search.
- **Employees** post updates (the steps they took) and change status **only on tasks assigned to them**.
- **Admin**: create, edit and delete tasks, assign several employees per task, and **add, edit, delete and deactivate users**.
  Edits (deadline changes, assigning or removing people) are logged into the task's history automatically.
- Deleting a user keeps their past updates in history (shown as "Former employee").
- Safety rails: an admin can't delete or demote themselves, and the last active admin can't be deleted.
- Installable like an app ("Add to Home screen") through the web manifest, with bottom navigation and safe-area support.

## Install (XAMPP / WAMP / any LAMP host)
1. Copy the `aivexa-tasks` folder into `htdocs/` (or your web root).
2. Create a database (locally: `aivexa_tasks`, collation `utf8mb4_unicode_ci`), select it in phpMyAdmin
   and import `database/schema.sql`.
3. Edit `config.php` with your DB host, user and password. Set `APP_DEBUG` to `false` on the live server.
4. Open `http://localhost/aivexa-tasks/` and sign in:
   - **Email:** `admin@aivexa.in`
   - **Password:** `Admin@123`  → change it right away under **Me → Change password**.

Requires PHP 7.4+ (tested on 8.3) with `pdo_mysql`, and MySQL 5.7+ or MariaDB 10.3+.
On shared hosting (InfinityFree etc.), set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` to the values in your hosting panel.
The schema uses no views or CREATE DATABASE, so it imports on free hosts that block those.

## Database design (5NF)
| Table | Key | Holds |
|---|---|---|
| `roles` | role_id | Admin / Employee |
| `users` | user_id | name, email, password hash, active flag, role |
| `task_statuses` | status_id | Yet to start / In process / Complete |
| `tasks` | task_id | title, description, deadline, creator |
| `task_assignments` | (task_id, user_id) | who works on which task |
| `task_updates` | update_id | each step logged by a person on a task |
| `task_update_status` | update_id | the status set by that update (only when it changed) |
| *(derived in PHP)* `CURRENT_STATUS_SQL` | task_id | current status = latest status change (no VIEW, so it works on shared hosting) |

Why it is 5NF:
- Every non-key column depends on the key, the whole key, and nothing else (BCNF). Lookups (roles, statuses) are separate.
- Multi-valued facts are separated (4NF). Task↔employee assignments and task progress notes are independent tables.
- No table can be split further without losing information (5NF). The only composite-key table is a plain binary relation.
- The **current status is not stored on `tasks`**. It is derived from history, so it can never disagree with the log.
- A status change is an optional fact, so it gets its own table rather than a nullable column.

## Files
```
config.php            DB + app settings
index.php             task board (common index with collapsible history)
task_form.php         admin: create / edit task + assign people
task_update.php       post a step / change status
task_delete.php       admin: delete task
users.php             admin: team list
user_form.php         admin: add / edit user
user_delete.php       admin: delete user
profile.php           my stats, change password, sign out
login.php, logout.php
includes/             bootstrap, db, auth, helpers, header/footer layout
assets/               app.css, app.js, manifest.json, icon.svg
database/schema.sql   schema + seed data
```
