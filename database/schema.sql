-- =====================================================================
--  AIVEXA INNOVATIONS PVT. LTD. — Task Management System
--  MySQL 5.7+ / MariaDB 10.3+   |   Normalised to 5NF
-- ---------------------------------------------------------------------
--  Design notes (why this is 5NF):
--  * Every table has a single candidate key and every non-key column
--    depends on the whole key and nothing else (BCNF).
--  * No multi-valued facts are mixed in one table (4NF): who is assigned
--    to a task (task_assignments) is stored separately from what each
--    person wrote (task_updates).
--  * No table can be split further without loss (5NF): the only
--    composite-key table, task_assignments, is a plain binary relation.
--  * A task's CURRENT status is NOT stored on `tasks` — it is derived
--    from the latest status change at query time (CURRENT_STATUS_SQL in
--    includes/helpers.php), so
--    there is no redundant copy that can go out of sync.
--  * A status change is an optional fact about an update, so it lives
--    in its own table keyed by update_id (no NULL status columns).
-- =====================================================================

-- Import this INTO an existing database (select it in phpMyAdmin first).
-- Local XAMPP: create a database named aivexa_tasks (utf8mb4_unicode_ci) first.
-- Works on shared hosting (InfinityFree etc.): no CREATE DATABASE / VIEW needed.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS task_update_status;
DROP TABLE IF EXISTS task_updates;
DROP TABLE IF EXISTS task_assignments;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS task_statuses;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- Lookup: roles --------------------------------------------------------
CREATE TABLE roles (
  role_id    TINYINT UNSIGNED NOT NULL,
  role_code  VARCHAR(20)      NOT NULL,
  role_name  VARCHAR(50)      NOT NULL,
  PRIMARY KEY (role_id),
  UNIQUE KEY uq_role_code (role_code)
) ENGINE=InnoDB;

-- Users ----------------------------------------------------------------
CREATE TABLE users (
  user_id        INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  role_id        TINYINT UNSIGNED NOT NULL,
  full_name      VARCHAR(100)     NOT NULL,
  email          VARCHAR(150)     NOT NULL,
  password_hash  VARCHAR(255)     NOT NULL,
  is_active      TINYINT(1)       NOT NULL DEFAULT 1,
  created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_user_email (email),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (role_id)
) ENGINE=InnoDB;

-- Lookup: task statuses ------------------------------------------------
CREATE TABLE task_statuses (
  status_id     TINYINT UNSIGNED NOT NULL,
  status_code   VARCHAR(20)      NOT NULL,
  status_label  VARCHAR(30)      NOT NULL,
  sort_order    TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (status_id),
  UNIQUE KEY uq_status_code (status_code)
) ENGINE=InnoDB;

-- Tasks ----------------------------------------------------------------
CREATE TABLE tasks (
  task_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title        VARCHAR(200) NOT NULL,
  description  TEXT         NULL,
  deadline     DATE         NOT NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (task_id),
  KEY ix_tasks_deadline (deadline),
  CONSTRAINT fk_tasks_creator FOREIGN KEY (created_by)
    REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Task ↔ Employee (many-to-many) -------------------------------------
CREATE TABLE task_assignments (
  task_id      INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  assigned_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (task_id, user_id),
  KEY ix_assign_user (user_id),
  CONSTRAINT fk_assign_task FOREIGN KEY (task_id)
    REFERENCES tasks (task_id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Progress log: the steps an employee took -----------------------------
CREATE TABLE task_updates (
  update_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  task_id     INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NULL,          -- NULL once a user is deleted (history kept)
  note        TEXT         NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (update_id),
  KEY ix_updates_task (task_id, update_id),
  CONSTRAINT fk_updates_task FOREIGN KEY (task_id)
    REFERENCES tasks (task_id) ON DELETE CASCADE,
  CONSTRAINT fk_updates_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Status change attached to an update (optional, 0..1 per update) ----
CREATE TABLE task_update_status (
  update_id  INT UNSIGNED     NOT NULL,
  status_id  TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (update_id),
  CONSTRAINT fk_tus_update FOREIGN KEY (update_id)
    REFERENCES task_updates (update_id) ON DELETE CASCADE,
  CONSTRAINT fk_tus_status FOREIGN KEY (status_id)
    REFERENCES task_statuses (status_id)
) ENGINE=InnoDB;

-- Seed data ------------------------------------------------------------
INSERT INTO roles (role_id, role_code, role_name) VALUES
  (1, 'admin',    'Administrator'),
  (2, 'employee', 'Employee');

INSERT INTO task_statuses (status_id, status_code, status_label, sort_order) VALUES
  (1, 'yet_to_start', 'Yet to start', 1),
  (2, 'in_process',   'In process',   2),
  (3, 'complete',     'Complete',     3);

-- Default admin  →  email: admin@aivexa.in   password: Admin@123
-- CHANGE THIS PASSWORD right after the first login (Profile tab).
INSERT INTO users (role_id, full_name, email, password_hash) VALUES
  (1, 'Administrator', 'admin@aivexa.in',
   '$2y$10$2PFlj3J9QMSvANXeiPA2Wu00D/vFCsYuedClWRXnwJjKrgoEU2Qna');
